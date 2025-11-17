<?php
session_start();

// Only allow logged-in managers
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    die("Access denied. Please log in as Manager.");
}

// Database connection
$host = 'localhost';
$dbname = 'hotelpavieshpark_saas_app';
$username = 'hotelpavieshpark_admin';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect: " . $e->getMessage());
}

$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $member_id = trim($_POST['member_id']);  // ✅ new field
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = trim($_POST['role']);

    if (!empty($name) && !empty($email) && !empty($password) && !empty($role) && !empty($member_id)) {
        if ($password !== $confirm_password) {
            $message = "⚠️ Passwords do not match.";
        } else {
            try {
                // Check if email already exists
                $checkStmt = $pdo->prepare("SELECT id FROM staff_users WHERE email = ?");
                $checkStmt->execute([$email]);

                // Check if member_id already exists
                $checkMemberId = $pdo->prepare("SELECT id FROM staff_users WHERE member_id = ?");
                $checkMemberId->execute([$member_id]);

                if ($checkStmt->fetch()) {
                    $message = "⚠️ This email is already registered. Please use another.";
                } elseif ($checkMemberId->fetch()) {
                    $message = "⚠️ This Member ID is already taken. Please choose another.";
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    // ✅ insert member_id as well
                    $stmt = $pdo->prepare("INSERT INTO staff_users (name, member_id, email, password, role) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $member_id, $email, $hashedPassword, $role]);

                    $message = "✅ Staff member '$name' created successfully with Member ID: $member_id";
                }
            } catch (PDOException $e) {
                $message = "⚠️ Database error: " . htmlspecialchars($e->getMessage());
            }
        }
    } else {
        $message = "⚠️ All fields are required.";
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Team Member</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #eef2ff;
            --secondary: #3f37c9;
            --success: #10b981;
            --success-light: #d1fae5;
            --danger: #ef4444;
            --danger-light: #fee2e2;
            --warning: #f59e0b;
            --warning-light: #fef3c7;
            --info: #3b82f6;
            --info-light: #dbeafe;
            --dark: #1f2937;
            --darker: #111827;
            --light: #f8fafc;
            --gray: #94a3b8;
            --gray-light: #f1f5f9;
            --card-border-radius: 16px;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.08);
            --card-shadow-hover: 0 20px 40px rgba(0,0,0,0.12);
            --transition: all 0.3s ease;
            --sidebar-width: 280px;
        }

        *{margin:0;padding:0;box-sizing:border-box;font-family:'Inter', 'Segoe UI', sans-serif;}
        body{background:var(--gray-light);color:var(--dark);line-height:1.6;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;}
        
        /* Container */
        .form-container{background:white;border-radius:var(--card-border-radius);padding:2.5rem;box-shadow:var(--card-shadow);width:100%;max-width:500px;margin:0 auto;position:relative;}
        
        /* Header */
        .form-header{text-align:center;margin-bottom:2rem;}
        .form-header h1{font-size:1.8rem;font-weight:700;color:var(--dark);margin-bottom:0.5rem;}
        .form-header p{color:var(--gray);font-size:1rem;}
        
        /* Back Button */
        .back-button{position:absolute;top:1.5rem;left:1.5rem;background:var(--primary-light);color:var(--primary);width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;text-decoration:none;transition:var(--transition);}
        .back-button:hover{background:var(--primary);color:white;}
        
        /* Form Elements */
        .form-group{margin-bottom:1.5rem;}
        .form-group label{display:block;margin-bottom:0.5rem;font-weight:500;color:var(--dark);}
        .form-input{width:100%;padding:12px 16px;border:1px solid #cbd5e1;border-radius:8px;font-size:1rem;transition:var(--transition);}
        .form-input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(67, 97, 238, 0.1);}
        .input-icon{position:relative;}
        .input-icon i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--gray);}
        .input-icon .form-input{padding-left:40px;}
        
        /* Password Wrapper */
        .password-wrapper{position:relative;}
        .toggle-password{position:absolute;right:14px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--gray);}
        
        /* Select Styling */
        .form-select{width:100%;padding:12px 16px;border:1px solid #cbd5e1;border-radius:8px;font-size:1rem;transition:var(--transition);background:white;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;background-size:16px;}
        .form-select:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(67, 97, 238, 0.1);}
        
        /* Button */
        .submit-btn{width:100%;padding:14px;background:var(--success);color:white;border:none;border-radius:8px;font-size:1rem;font-weight:600;cursor:pointer;transition:var(--transition);display:flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 4px 6px rgba(16, 185, 129, 0.3);}
        .submit-btn:hover{background:#0da271;transform:translateY(-2px);box-shadow:0 6px 10px rgba(16, 185, 129, 0.4);}
        
        /* Message */
        .message{padding:12px 16px;border-radius:8px;margin-bottom:1.5rem;font-weight:500;display:flex;align-items:center;gap:8px;}
        .message.success{background:var(--success-light);color:var(--success);border:1px solid rgba(16, 185, 129, 0.2);}
        .message.error{background:var(--danger-light);color:var(--danger);border:1px solid rgba(239, 68, 68, 0.2);}
        
        /* Footer */
        .form-footer{text-align:center;margin-top:2rem;padding-top:1.5rem;border-top:1px solid #e2e8f0;color:var(--gray);font-size:0.9rem;}
        
        /* Responsive */
        @media(max-width:576px){
            body{padding:1rem;}
            .form-container{padding:1.5rem;}
            .back-button{top:1rem;left:1rem;}
        }
    </style>
</head>
<body>
    <div class="form-container">
        <a href="team_dashboard.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
        </a>
        
        <div class="form-header">
            <h1>Create Team Member</h1>
            <p>Add a new member to your team</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
                <i class="fas <?= strpos($message, '✅') !== false ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                
                <label for="name">Full Name</label>
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" id="name" name="name" class="form-input" placeholder="Enter full name" required>
                </div>
            </div>
            <div class="form-group">
    <label for="member_id">Member ID</label>
    <div class="input-icon">
        <i class="fas fa-id-card"></i>
        <input type="text" id="member_id" name="member_id" class="form-input" placeholder="Enter member ID" required>
    </div>
</div>

            
            <div class="form-group">
                <label for="email">Email Address</label>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" class="form-input" placeholder="Enter email address" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon password-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Create a password" required>
                    <span class="toggle-password" onclick="togglePassword('password', this)">
                        <i class="fas fa-eye"></i>
                    </span>
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <div class="input-icon password-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm your password" required>
                    <span class="toggle-password" onclick="togglePassword('confirm_password', this)">
                        <i class="fas fa-eye"></i>
                    </span>
                </div>
            </div>
            
            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" class="form-select" required>
                    <option value="">Select a role</option>
                    <option value="Designer">Designer</option>
                    <option value="Dispath">Dispath</option>
                    <option value="Packing">Packing</option>
                    <option value="Tracking">Tracking</option>
                    <option value="Delivery">Delivery</option>
                </select>
            </div>
            
            <button type="submit" class="submit-btn">
                <i class="fas fa-user-plus"></i> Create Member
            </button>
        </form>
        
        <div class="form-footer">
            <p>Return to <a href="team.php" style="color:var(--primary);text-decoration:none;">Team Dashboard</a></p>
        </div>
    </div>

    <script>
        function togglePassword(fieldId, icon) {
            const field = document.getElementById(fieldId);
            const eyeIcon = icon.querySelector('i');
            
            if (field.type === "password") {
                field.type = "text";
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                field.type = "password";
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
        
        // Add validation to the form
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match. Please try again.');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password should be at least 6 characters long.');
                return false;
            }
        });
    </script>
</body>
</html>