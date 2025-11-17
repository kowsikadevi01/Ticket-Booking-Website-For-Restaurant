<?php
/**
 * SECURE SAAS SIGN-UP (Single file)
 * Tech: PHP 8+, MySQL, PHPMailer, HTML/CSS/JS (AJAX)
 * Features:
 *  - Username validation (Instagram-like): 1–30 chars, letters/numbers/._, no starting underscore, no trailing dot, no consecutive dots
 *  - Email + 6-digit OTP verification (via PHPMailer)
 *  - Strong password policy & server-side enforcement
 *  - Unique email (one email = one user) & unique username
 *  - CSRF protection, rate limiting OTP, session-backed state
 *  - Future-ready hook for SMS OTP (Twilio/MSG91) – currently placeholder
 *  - Argon2id hashing (fallback to bcrypt)
 *
 * -----------------------
 * 1) DB SCHEMA (Run once in MySQL)
 * -----------------------
 * CREATE TABLE IF NOT EXISTS users (
 *   id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
 *   username VARCHAR(30) NOT NULL UNIQUE,
 *   email VARCHAR(190) NOT NULL UNIQUE,
 *   password_hash VARCHAR(255) NOT NULL,
 *   phone VARCHAR(20) NULL UNIQUE,
 *   email_verified TINYINT(1) NOT NULL DEFAULT 0,
 *   phone_verified TINYINT(1) NOT NULL DEFAULT 0,
 *   created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 *   updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 *
 * (Optional) You can add a tenants table later and reference with tenant_id.
 */

//------------------------------------------------------------
// CONFIG
//------------------------------------------------------------
session_start();

// ====== DB CONFIG ======
const DB_HOST = 'localhost';
const DB_NAME = 'hotelpavieshpark_saas_app';
const DB_USER = 'hotelpavieshpark_admin';
const DB_PASS = 'Developer@2025';

// ====== MAILER (PHPMailer) CONFIG ======
// Provided by user
$gmail = 'noreplyvfran@hotelpavieshpark.in';
$app_password = 'Vfrandigital@2025';

const MAIL_FROM_NAME = 'Vfran – No Reply';
const OTP_EXPIRY_SECONDS = 10 * 60; // 10 minutes
const OTP_RESEND_COOLDOWN = 60;     // 60 seconds
const OTP_MAX_ATTEMPTS = 5;         // per session

//------------------------------------------------------------
// AUTOLOAD PHPMailer (adjust path if needed)
//------------------------------------------------------------
// If you use Composer: require __DIR__.'/vendor/autoload.php';
// Minimal direct include (if you vendored PHPMailer manually):
// require __DIR__.'/vendor/phpmailer/phpmailer/src/PHPMailer.php';
// require __DIR__.'/vendor/phpmailer/phpmailer/src/SMTP.php';
// require __DIR__.'/vendor/phpmailer/phpmailer/src/Exception.php';

// Try composer first, fall back to manual includes
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/SMTP.php';
    require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/Exception.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

//------------------------------------------------------------
// DB HELPER
//------------------------------------------------------------
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
    }
    return $pdo;
}

//------------------------------------------------------------
// CSRF
//------------------------------------------------------------
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function check_csrf($token): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $token ?? '')) {
        http_response_code(400);
        exit(json_encode(['ok' => false, 'error' => 'Invalid CSRF token']));
    }
}

//------------------------------------------------------------
// VALIDATION
//------------------------------------------------------------
function validate_username(string $u): array {
    // Instagram-like rules: 1–30 chars, letters, numbers, underscores, periods
    // Extra: cannot start with underscore; cannot end with period; no consecutive periods
    if ($u === '' || strlen($u) < 1 || strlen($u) > 30) {
        return [false, 'Username must be 1–30 characters.'];
    }
    if ($u[0] === '_') {
        return [false, "Username cannot start with an underscore (_)."];
    }
    if (!preg_match('/^[A-Za-z0-9._]+$/', $u)) {
        return [false, 'Only letters, numbers, dot (.) and underscore (_) allowed.'];
    }
    if ($u[strlen($u)-1] === '.') {
        return [false, 'Username cannot end with a dot (.).'];
    }
    if (strpos($u, '..') !== false) {
        return [false, 'Username cannot contain consecutive dots (..).'];
    }
    return [true, 'OK'];
}

function validate_password(string $p): array {
    // At least 8 chars, 1 upper, 1 lower, 1 digit, 1 special
    $len = strlen($p) >= 8;
    $upper = preg_match('/[A-Z]/', $p);
    $lower = preg_match('/[a-z]/', $p);
    $digit = preg_match('/[0-9]/', $p);
    $special = preg_match('/[^A-Za-z0-9]/', $p);
    if ($len && $upper && $lower && $digit && $special) return [true, 'OK'];
    return [false, 'Password must be 8+ chars with upper, lower, digit, and special character.'];
}

function validate_email(string $e): bool {
    return filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_phone(string $p): bool {
    // Basic international format (+ countrycode) or local 10–14 digits
    $clean = preg_replace('/\s+/', '', $p);
    return (bool)preg_match('/^(\+?[0-9]{10,14})$/', $clean);
}

//------------------------------------------------------------
// PASSWORD HASHER
//------------------------------------------------------------
function hash_password(string $p): string {
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($p, PASSWORD_ARGON2ID);
    }
    return password_hash($p, PASSWORD_BCRYPT);
}

//------------------------------------------------------------
// OTP HELPERS
//------------------------------------------------------------
function generate_otp(): string { return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); }
function now(): int { return time(); }

//------------------------------------------------------------
// SEND EMAIL (PHPMailer)
//------------------------------------------------------------
function send_email_code(string $toEmail, string $code): bool {
    global $gmail, $app_password;
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = false;
        $mail->Username = $gmail;
        $mail->Password = $app_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;

        $mail->setFrom($gmail, MAIL_FROM_NAME);
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->Subject = 'Your verification code';
        $mail->Body = '<p>Your verification code is:</p>' .
                      '<p style="font-size:20px;font-weight:bold;letter-spacing:3px;">' . htmlspecialchars($code) . '</p>' .
                      '<p>This code expires in 10 minutes.</p>';
        $mail->AltBody = "Your verification code is: $code (expires in 10 minutes)";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

//------------------------------------------------------------
// (FUTURE) SEND SMS – placeholder for Twilio/MSG91
//------------------------------------------------------------
function send_sms_code(string $phone, string $code): bool {
    // TODO: integrate Twilio/MSG91 here
    // return true on success. For now, always false to force email-only verification.
    return false;
}

//------------------------------------------------------------
// AJAX HANDLERS
//------------------------------------------------------------
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: default-src \"self\"; img-src \"self\" data:; style-src \"self\" \"unsafe-inline\"; script-src \"self\"');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $csrf = $_POST['csrf'] ?? '';
    check_csrf($csrf);

    if ($action === 'send_email_otp') {
        $email = trim($_POST['email'] ?? '');
        if (!validate_email($email)) {
            exit(json_encode(['ok' => false, 'error' => 'Enter a valid email.']));
        }
        // Unique email check
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            exit(json_encode(['ok' => false, 'error' => 'Email already in use.']));
        }
        // Rate limit resend
        $now = now();
        $nextAllowed = $_SESSION['email_otp_next'] ?? 0;
        if ($now < $nextAllowed) {
            $wait = $nextAllowed - $now;
            exit(json_encode(['ok' => false, 'error' => 'Please wait ' . $wait . 's before resending.']));
        }
        $code = generate_otp();
        $_SESSION['email_otp_hash'] = password_hash($code, PASSWORD_BCRYPT);
        $_SESSION['email_otp_expires'] = $now + OTP_EXPIRY_SECONDS;
        $_SESSION['email_otp_attempts'] = 0;
        $_SESSION['pending_email'] = $email; // lock to this session
        $_SESSION['email_otp_next'] = $now + OTP_RESEND_COOLDOWN;

        if (!send_email_code($email, $code)) {
            exit(json_encode(['ok' => false, 'error' => 'Failed to send verification email. Try again later.']));
        }
        exit(json_encode(['ok' => true, 'message' => 'Verification code sent to email.']));
    }

    if ($action === 'verify_email_otp') {
        $code = trim($_POST['code'] ?? '');
        if (!preg_match('/^[0-9]{6}$/', $code)) {
            exit(json_encode(['ok' => false, 'error' => 'Enter the 6-digit code.']));
        }
        if (empty($_SESSION['email_otp_hash']) || empty($_SESSION['email_otp_expires'])) {
            exit(json_encode(['ok' => false, 'error' => 'No code requested.']));
        }
        if (now() > ($_SESSION['email_otp_expires'] ?? 0)) {
            exit(json_encode(['ok' => false, 'error' => 'Code expired. Request a new one.']));
        }
        $attempts = $_SESSION['email_otp_attempts'] = (int)(($_SESSION['email_otp_attempts'] ?? 0) + 1);
        if ($attempts > OTP_MAX_ATTEMPTS) {
            exit(json_encode(['ok' => false, 'error' => 'Too many attempts. Request a new code.']));
        }
        if (!password_verify($code, $_SESSION['email_otp_hash'])) {
            exit(json_encode(['ok' => false, 'error' => 'Incorrect code.']));
        }
        $_SESSION['email_verified'] = true;
        exit(json_encode(['ok' => true, 'message' => 'Email verified.']));
    }

    if ($action === 'send_phone_otp') {
        $phone = trim($_POST['phone'] ?? '');
        if (!validate_phone($phone)) {
            exit(json_encode(['ok' => false, 'error' => 'Enter a valid phone number.']));
        }
        // Unique phone (optional)
        $stmt = db()->prepare('SELECT 1 FROM users WHERE phone = ? LIMIT 1');
        $stmt->execute([$phone]);
        if ($stmt->fetch()) {
            exit(json_encode(['ok' => false, 'error' => 'Phone already in use.']));
        }
        $now = now();
        $nextAllowed = $_SESSION['phone_otp_next'] ?? 0;
        if ($now < $nextAllowed) {
            $wait = $nextAllowed - $now;
            exit(json_encode(['ok' => false, 'error' => 'Please wait ' . $wait . 's before resending.']));
        }
        $code = generate_otp();
        $_SESSION['phone_otp_hash'] = password_hash($code, PASSWORD_BCRYPT);
        $_SESSION['phone_otp_expires'] = $now + OTP_EXPIRY_SECONDS;
        $_SESSION['phone_otp_attempts'] = 0;
        $_SESSION['pending_phone'] = $phone;
        $_SESSION['phone_otp_next'] = $now + OTP_RESEND_COOLDOWN;

        // Try to send via SMS provider; if not configured, return error
        if (!send_sms_code($phone, $code)) {
            exit(json_encode(['ok' => false, 'error' => 'SMS provider not configured. Contact admin.']));
        }
        exit(json_encode(['ok' => true, 'message' => 'OTP sent to phone.']));
    }

    if ($action === 'verify_phone_otp') {
        $code = trim($_POST['code'] ?? '');
        if (!preg_match('/^[0-9]{6}$/', $code)) {
            exit(json_encode(['ok' => false, 'error' => 'Enter the 6-digit code.']));
        }
        if (empty($_SESSION['phone_otp_hash']) || empty($_SESSION['phone_otp_expires'])) {
            exit(json_encode(['ok' => false, 'error' => 'No phone code requested.']));
        }
        if (now() > ($_SESSION['phone_otp_expires'] ?? 0)) {
            exit(json_encode(['ok' => false, 'error' => 'Code expired. Request a new one.']));
        }
        $attempts = $_SESSION['phone_otp_attempts'] = (int)(($_SESSION['phone_otp_attempts'] ?? 0) + 1);
        if ($attempts > OTP_MAX_ATTEMPTS) {
            exit(json_encode(['ok' => false, 'error' => 'Too many attempts. Request a new code.']));
        }
        if (!password_verify($code, $_SESSION['phone_otp_hash'])) {
            exit(json_encode(['ok' => false, 'error' => 'Incorrect code.']));
        }
        $_SESSION['phone_verified'] = true;
        exit(json_encode(['ok' => true, 'message' => 'Phone verified.']));
    }

    if ($action === 'register') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';

        // Basic checks
        [$okU, $msgU] = validate_username($username);
        if (!$okU) exit(json_encode(['ok' => false, 'error' => $msgU]));
        if (!validate_email($email)) exit(json_encode(['ok' => false, 'error' => 'Invalid email.']));
        if ($phone !== '' && !validate_phone($phone)) exit(json_encode(['ok' => false, 'error' => 'Invalid phone number.']));
        [$okP, $msgP] = validate_password($password);
        if (!$okP) exit(json_encode(['ok' => false, 'error' => $msgP]));
        if ($password !== $confirm) exit(json_encode(['ok' => false, 'error' => 'Passwords do not match.']));

        // Must have verified email; phone verification required if phone provided
        if (empty($_SESSION['email_verified']) || empty($_SESSION['pending_email']) || strcasecmp($email, $_SESSION['pending_email']) !== 0) {
            exit(json_encode(['ok' => false, 'error' => 'Verify your email first.']));
        }
        if ($phone !== '') {
            if (empty($_SESSION['phone_verified']) || empty($_SESSION['pending_phone']) || $phone !== $_SESSION['pending_phone']) {
                exit(json_encode(['ok' => false, 'error' => 'Verify your phone number first.']));
            }
        }

        // Uniqueness checks
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if ($stmt->fetch()) throw new Exception('Username already taken.');

            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) throw new Exception('Email already in use.');

            if ($phone !== '') {
                $stmt = $pdo->prepare('SELECT 1 FROM users WHERE phone = ? LIMIT 1');
                $stmt->execute([$phone]);
                if ($stmt->fetch()) throw new Exception('Phone already in use.');
            }

            $hash = hash_password($password);
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, phone, email_verified, phone_verified) VALUES (?,?,?,?,?,?)');
            $stmt->execute([
                $username,
                $email,
                $hash,
                $phone !== '' ? $phone : null,
                1,
                $phone !== '' ? 1 : 0
            ]);
            $pdo->commit();

            // Cleanup session flags
            unset($_SESSION['email_otp_hash'], $_SESSION['email_otp_expires'], $_SESSION['email_otp_attempts'], $_SESSION['email_verified'], $_SESSION['pending_email'], $_SESSION['email_otp_next']);
            unset($_SESSION['phone_otp_hash'], $_SESSION['phone_otp_expires'], $_SESSION['phone_otp_attempts'], $_SESSION['phone_verified'], $_SESSION['pending_phone'], $_SESSION['phone_otp_next']);

            exit(json_encode(['ok' => true, 'message' => 'Account created successfully. You can log in now.']));
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            exit(json_encode(['ok' => false, 'error' => $e->getMessage()]));
        }
    }

    exit(json_encode(['ok' => false, 'error' => 'Unknown action.']));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Sign Up – SaaS</title>
<style>
  :root { --bg:#0b1020; --card:#121832; --muted:#9aa4c7; --acc:#3b82f6; --ok:#16a34a; --err:#ef4444; }
  *{box-sizing:border-box} body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial;background:var(--bg);color:#fff;}
  .container{max-width:960px;margin:40px auto;padding:16px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:24px}
  .card{background:var(--card);border-radius:18px;padding:24px;box-shadow:0 10px 30px rgba(0,0,0,.25)}
  h1{margin:0 0 8px;font-size:28px} p.sub{margin:0 0 18px;color:var(--muted)}
  label{display:block;margin:14px 0 6px;color:#cfd6ee}
  input{width:100%;padding:12px 14px;border-radius:12px;border:1px solid #233059;background:#0c1330;color:#fff;outline:none}
  input:focus{border-color:var(--acc);box-shadow:0 0 0 3px rgba(59,130,246,.25)}
  .row{display:flex;gap:10px}
  button{border:0;border-radius:12px;padding:12px 14px;background:var(--acc);color:#fff;font-weight:600;cursor:pointer}
  button.secondary{background:#2b365f}
  button.ghost{background:transparent;border:1px solid #2b365f}
  .muted{color:var(--muted)}
  .hint{font-size:12px;color:#aeb9e3;margin-top:6px}
  .error{color:var(--err);margin-top:6px}
  .success{color:var(--ok);margin-top:6px}
  .inline{display:flex;align-items:center;gap:10px}
  .hidden{display:none!important}
</style>
</head>
<body>
  <div class="container">
    <div class="grid">
      <div class="card">
        <h1>Create your account</h1>
        <p class="sub">Secure sign-up with email & phone verification.</p>

        <form id="signupForm" autocomplete="off">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>" />

          <label>Username</label>
          <input id="username" name="username" maxlength="30" placeholder="your.name" required />
          <div class="hint">Allowed: letters, numbers, . and _ (no starting underscore, no ending dot, no double dots)</div>
          <div id="uErr" class="error hidden"></div>

          <label>Email</label>
          <div class="row">
            <input id="email" name="email" type="email" placeholder="you@example.com" required />
            <button id="sendEmailCode" type="button" class="secondary">Send code</button>
          </div>
          <div id="emailMsg" class="hint">We will send a 6‑digit code to verify your email.</div>

          <label class="inline">Enter email code</label>
          <div class="row">
            <input id="emailCode" name="emailCode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="123456" />
            <button id="verifyEmailBtn" type="button" class="ghost">Verify</button>
          </div>
          <div id="eErr" class="error hidden"></div>
          <div id="eOk" class="success hidden">Email verified.</div>

          <label>Phone (optional)</label>
          <div class="row">
            <input id="phone" name="phone" placeholder="+91XXXXXXXXXX" />
            <button id="sendPhoneCode" type="button" class="secondary">Send SMS</button>
          </div>
          <div class="hint">To verify ownership of this number, we send a 6‑digit SMS (requires SMS provider setup).</div>
          <div class="row">
            <input id="phoneCode" name="phoneCode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="123456" />
            <button id="verifyPhoneBtn" type="button" class="ghost">Verify</button>
          </div>
          <div id="pErr" class="error hidden"></div>
          <div id="pOk" class="success hidden">Phone verified.</div>

          <label>Password</label>
          <input id="password" name="password" type="password" placeholder="••••••••" required />
          <div class="hint">Min 8 chars, include upper, lower, number, special.</div>

          <label>Re-enter Password</label>
          <input id="confirm" name="confirm" type="password" placeholder="Re-enter password" required />
          <div id="pErr2" class="error hidden"></div>

          <!-- Honeypot anti-bot field -->
          <input type="text" id="website" name="website" class="hidden" tabindex="-1" autocomplete="off" />

          <div style="margin-top:18px" class="row">
            <button id="signupBtn" type="submit">Sign Up</button>
            <span id="formMsg" class="muted"></span>
          </div>
        </form>
      </div>

      <div class="card">
        <h1>Security Notes</h1>
        <ul>
          <li>We enforce strong passwords & unique email per account.</li>
          <li>Email OTP expires in 10 minutes with resend cooldown.</li>
          <li>Phone OTP requires SMS provider (Twilio/MSG91) integration.</li>
          <li>Server-side validation mirrors client-side checks.</li>
        </ul>
        <p class="sub">Ready for multi-tenant later by adding tenant_id to users and scoping data by tenant.</p>
      </div>
    </div>
  </div>

<script>
const $ = (s) => document.querySelector(s);
const show = (el) => el.classList.remove('hidden');
const hide = (el) => el.classList.add('hidden');

function validUsername(u){
  if (!u || u.length < 1 || u.length > 30) return 'Username must be 1–30 characters.';
  if (u[0] === '_') return 'Username cannot start with an underscore (_).';
  if (!/^[A-Za-z0-9._]+$/.test(u)) return 'Only letters, numbers, dot (.) and underscore (_) allowed.';
  if (u.endsWith('.')) return 'Username cannot end with a dot (.).';
  if (u.includes('..')) return 'Username cannot have consecutive dots (..).';
  return '';
}

function validPassword(p){
  if (!p || p.length < 8) return 'Password must be 8+ characters.';
  if (!/[A-Z]/.test(p) || !/[a-z]/.test(p) || !/[0-9]/.test(p) || !/[^A-Za-z0-9]/.test(p))
    return 'Include upper, lower, number, and special character.';
  return '';
}

async function post(action, data={}){
  const body = new URLSearchParams({ action, csrf: document.querySelector('input[name=csrf]').value, ...data });
  const res = await fetch(location.href, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body });
  return res.json();
}

// Username live validation
$('#username').addEventListener('input', () => {
  const msg = validUsername($('#username').value.trim());
  if (msg){ $('#uErr').textContent = msg; show($('#uErr')); } else { hide($('#uErr')); }
});

// Password match check
$('#confirm').addEventListener('input', () => {
  const p = $('#password').value, c = $('#confirm').value;
  if (p && c && p !== c){ $('#pErr2').textContent = 'Passwords do not match.'; show($('#pErr2')); }
  else hide($('#pErr2'));
});

// Send email code
$('#sendEmailCode').addEventListener('click', async () => {
  const email = $('#email').value.trim();
  $('#emailMsg').textContent = 'Sending...';
  const r = await post('send_email_otp', { email });
  if (r.ok){ $('#emailMsg').textContent = 'Code sent. Check your inbox/spam.'; hide($('#eErr')); }
  else { $('#emailMsg').textContent = ''; $('#eErr').textContent = r.error || 'Failed to send code.'; show($('#eErr')); }
});

// Verify email code
$('#verifyEmailBtn').addEventListener('click', async () => {
  const code = $('#emailCode').value.trim();
  const r = await post('verify_email_otp', { code });
  if (r.ok){ hide($('#eErr')); show($('#eOk')); }
  else { $('#eOk').classList.add('hidden'); $('#eErr').textContent = r.error || 'Invalid code'; show($('#eErr')); }
});

// Send phone SMS
$('#sendPhoneCode').addEventListener('click', async () => {
  const phone = $('#phone').value.trim();
  const r = await post('send_phone_otp', { phone });
  if (r.ok){ hide($('#pErr')); alert('SMS sent.'); }
  else { $('#pErr').textContent = r.error || 'Failed to send SMS.'; show($('#pErr')); }
});

// Verify phone code
$('#verifyPhoneBtn').addEventListener('click', async () => {
  const code = $('#phoneCode').value.trim();
  const r = await post('verify_phone_otp', { code });
  if (r.ok){ hide($('#pErr')); show($('#pOk')); }
  else { $('#pOk').classList.add('hidden'); $('#pErr').textContent = r.error || 'Invalid code'; show($('#pErr')); }
});

// Submit sign-up
$('#signupForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  if ($('#website').value) return; // honeypot
  const username = $('#username').value.trim();
  const email = $('#email').value.trim();
  const phone = $('#phone').value.trim();
  const password = $('#password').value;
  const confirm = $('#confirm').value;

  // Client-side checks
  let msg = validUsername(username); if (msg){ $('#uErr').textContent = msg; show($('#uErr')); return; }
  msg = validPassword(password); if (msg){ $('#pErr2').textContent = msg; show($('#pErr2')); return; }
  if (password !== confirm){ $('#pErr2').textContent = 'Passwords do not match.'; show($('#pErr2')); return; }

  $('#formMsg').textContent = 'Creating account...';
  const r = await post('register', { username, email, phone, password, confirm });
  if (r.ok){ $('#formMsg').textContent = '✅ ' + r.message; alert('Account created! You can log in now.'); }
  else { $('#formMsg').textContent = '❌ ' + (r.error || 'Failed.'); }
});
</script>
</body>
</html>
