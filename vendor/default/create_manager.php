<?php
// Database connection
$host = 'localhost';
$dbname = 'hotelpavieshpark_saas_app';
$username = 'hotelpavieshpark_admin';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database: " . $e->getMessage());
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $manager_username = trim($_POST['username']);
    $manager_email = trim($_POST['email']);
    $manager_password = $_POST['password'];

    if (!empty($manager_username) && !empty($manager_email) && !empty($manager_password)) {
        // Generate a unique manager_id
        $manager_id = uniqid('mgr_');

        // Hash the password
        $password_hash = password_hash($manager_password, PASSWORD_DEFAULT);

        // Insert into database
        $stmt = $pdo->prepare("INSERT INTO managers (manager_id, username, email, password_hash) VALUES (?, ?, ?, ?)");

        try {
            $stmt->execute([$manager_id, $manager_username, $manager_email, $password_hash]);
            $success = "Manager account created successfully!";
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = "A manager with that username or email already exists.";
            } else {
                $error = "Error creating account: " . $e->getMessage();
            }
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Manager Account</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ffffff;
            color: #1E3C72;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            background-color: #ffffff;
            border: 1px solid #ccc;
            border-radius: 10px;
            padding: 30px 25px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #1E3C72;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f9f9f9;
            color: #333;
        }

        input:focus {
            outline: none;
            border-color: #1E3C72;
            box-shadow: 0 0 3px #1E3C72;
            background-color: #fff;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #1E3C72;
            color: #ffffff;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        button:hover {
            background-color: #16305A;
        }

        .error {
            background-color: #f44336;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            color: #fff;
        }

        .success {
            background-color: #4CAF50;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            color: #fff;
        }

        .note {
            margin-top: 20px;
            font-size: 12px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Create Manager Account</h2>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>

            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit">Create Manager</button>
        </form>

        
    </div>
</body>
</html>
