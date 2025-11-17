<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VFran SaaS - Team Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #6e8efb, #a777e3);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 1100px;
            display: flex;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            overflow: hidden;
        }
        
        .brand-section {
            flex: 1;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=600&q=80') center/cover no-repeat;
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .brand-section h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .brand-section p {
            line-height: 1.6;
            margin-bottom: 30px;
        }
        
        .login-section {
            flex: 1;
            background: white;
            padding: 40px;
        }
        
        .tabs {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .tab {
            padding: 15px 20px;
            cursor: pointer;
            font-weight: 600;
            color: #777;
            transition: all 0.3s ease;
            text-align: center;
            flex: 1;
        }
        
        .tab.active {
            color: #6e8efb;
            border-bottom: 3px solid #6e8efb;
        }
        
        .tab i {
            margin-right: 8px;
        }
        
        .form-container {
            overflow: hidden;
        }
        
        .login-form {
            display: none;
        }
        
        .login-form.active {
            display: block;
        }
        
        .login-form h2 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
            font-size: 1.8rem;
        }
        
        .input-group {
            margin-bottom: 20px;
        }
        
        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .input-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border 0.3s ease;
        }
        
        .input-group input:focus {
            border-color: #6e8efb;
            outline: none;
        }
        
        .btn {
            background: #6e8efb;
            color: white;
            border: none;
            padding: 15px;
            width: 100%;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
            margin-top: 10px;
        }
        
        .btn:hover {
            background: #5a7df9;
        }
        
        .team-features {
            margin-top: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
        }
        
        .team-features h3 {
            color: #6e8efb;
            margin-bottom: 15px;
        }
        
        .team-features ul {
            list-style-type: none;
        }
        
        .team-features li {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .team-features li:last-child {
            border-bottom: none;
        }
        
        .team-features li i {
            color: #6e8efb;
            margin-right: 10px;
        }
        
        .notification {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: none;
        }
        
        .notification.success {
            background: #e6f7ee;
            color: #2e7d52;
            border: 1px solid #4cd964;
        }
        
        .notification.error {
            background: #ffe6e6;
            color: #d32f2f;
            border: 1px solid #ff3860;
        }
        
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .brand-section {
                padding: 30px 20px;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="brand-section">
            <h1>VFran SaaS Platform</h1>
            <p>Streamline your operations with our dedicated team portals. Log in to access your specialized workspace.</p>
            <p>Select your team type to continue to your dashboard.</p>
        </div>
        
        <div class="login-section">
            <div class="tabs">
                <div class="tab active" data-tab="packing">
                    <i class="fas fa-box"></i> Packing Team
                </div>
                <div class="tab" data-tab="tracking">
                    <i class="fas fa-map-marker-alt"></i> Tracking Team
                </div>
                <div class="tab" data-tab="designer">
                    <i class="fas fa-pencil-ruler"></i> Designer Team
                </div>
            </div>
            
            <div class="form-container">
                <!-- Packing Team Login -->
                <form class="login-form active" id="packingForm">
                    <h2>Packing Team Login</h2>
                    
                    <div class="notification error" id="packingError"></div>
                    <div class="notification success" id="packingSuccess"></div>
                    
                    <div class="input-group">
                        <label for="packingEmail">Email Address</label>
                        <input type="email" id="packingEmail" placeholder="Enter your email" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="packingPassword">Password</label>
                        <input type="password" id="packingPassword" placeholder="Enter your password" required>
                    </div>
                    
                    <button type="button" class="btn" onclick="login('packing')">Login</button>
                    
                    <div class="team-features">
                        <h3>Packing Team Features</h3>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> Order processing and packaging</li>
                            <li><i class="fas fa-check-circle"></i> Inventory management</li>
                            <li><i class="fas fa-check-circle"></i> Shipping label generation</li>
                            <li><i class="fas fa-check-circle"></i> Quality control reporting</li>
                        </ul>
                    </div>
                </form>
                
                <!-- Tracking Team Login -->
                <form class="login-form" id="trackingForm">
                    <h2>Tracking Team Login</h2>
                    
                    <div class="notification error" id="trackingError"></div>
                    <div class="notification success" id="trackingSuccess"></div>
                    
                    <div class="input-group">
                        <label for="trackingEmail">Email Address</label>
                        <input type="email" id="trackingEmail" placeholder="Enter your email" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="trackingPassword">Password</label>
                        <input type="password" id="trackingPassword" placeholder="Enter your password" required>
                    </div>
                    
                    <button type="button" class="btn" onclick="login('tracking')">Login</button>
                    
                    <div class="team-features">
                        <h3>Tracking Team Features</h3>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> Real-time shipment tracking</li>
                            <li><i class="fas fa-check-circle"></i> Delivery status updates</li>
                            <li><i class="fas fa-check-circle"></i> Route optimization</li>
                            <li><i class="fas fa-check-circle"></i> Customer notification system</li>
                        </ul>
                    </div>
                </form>
                
                <!-- Designer Team Login -->
                <form class="login-form" id="designerForm">
                    <h2>Designer Team Login</h2>
                    
                    <div class="notification error" id="designerError"></div>
                    <div class="notification success" id="designerSuccess"></div>
                    
                    <div class="input-group">
                        <label for="designerEmail">Email Address</label>
                        <input type="email" id="designerEmail" placeholder="Enter your email" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="designerPassword">Password</label>
                        <input type="password" id="designerPassword" placeholder="Enter your password" required>
                    </div>
                    
                    <button type="button" class="btn" onclick="login('designer')">Login</button>
                    
                    <div class="team-features">
                        <h3>Designer Team Features</h3>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> Product design workspace</li>
                            <li><i class="fas fa-check-circle"></i> Collaboration tools</li>
                            <li><i class="fas fa-check-circle"></i> Version control system</li>
                            <li><i class="fas fa-check-circle"></i> Client feedback integration</li>
                        </ul>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Tab switching functionality
        const tabs = document.querySelectorAll('.tab');
        const forms = document.querySelectorAll('.login-form');
        
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const tabName = tab.getAttribute('data-tab');
                
                // Update active tab
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                
                // Show corresponding form
                forms.forEach(form => {
                    form.classList.remove('active');
                    if (form.id === `${tabName}Form`) {
                        form.classList.add('active');
                    }
                });
            });
        });
        
        // Login function
        function login(teamType) {
            const email = document.getElementById(`${teamType}Email`).value;
            const password = document.getElementById(`${teamType}Password`).value;
            
            // Hide previous notifications
            document.getElementById(`${teamType}Error`).style.display = 'none';
            document.getElementById(`${teamType}Success`).style.display = 'none';
            
            // Basic validation
            if (!email || !password) {
                showError(teamType, 'Please fill in all fields');
                return;
            }
            
            // Email validation
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email)) {
                showError(teamType, 'Please enter a valid email address');
                return;
            }
            
            // In a real application, this would be an AJAX call to the server
            // For demonstration, we'll simulate a login process
            
            // Simulate AJAX call to server
            simulateLogin(teamType, email, password);
        }
        
        // Simulate login process (would be replaced with actual AJAX call)
        function simulateLogin(teamType, email, password) {
            // Show loading state
            const btn = document.querySelector(`#${teamType}Form .btn`);
            const originalText = btn.textContent;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';
            btn.disabled = true;
            
            // Simulate server response delay
            setTimeout(() => {
                // This is a simulation - in a real application, you would check against your database
                if (password.length >= 6) {
                    // Successful login
                    showSuccess(teamType, 'Login successful! Redirecting to dashboard...');
                    
                    // Redirect to dashboard after a delay
                    setTimeout(() => {
                        // In a real application, this would redirect to the actual dashboard
                        alert(`Redirecting to ${teamType.charAt(0).toUpperCase() + teamType.slice(1)} Dashboard`);
                        // window.location.href = `${teamType}-dashboard.html`;
                    }, 1500);
                } else {
                    // Failed login
                    showError(teamType, 'Invalid email or password. Please try again.');
                }
                
                // Reset button
                btn.textContent = originalText;
                btn.disabled = false;
            }, 1500);
        }
        
        // Show error message
        function showError(teamType, message) {
            const errorElement = document.getElementById(`${teamType}Error`);
            errorElement.textContent = message;
            errorElement.style.display = 'block';
        }
        
        // Show success message
        function showSuccess(teamType, message) {
            const successElement = document.getElementById(`${teamType}Success`);
            successElement.textContent = message;
            successElement.style.display = 'block';
        }
        
        // PHP simulation (this would be in your PHP files)
        // For demonstration, I'm including the PHP code as comments
        
        /*
        // database_connection.php
        <?php
        $host = 'localhost';
        $dbname = 'vfran_saas';
        $username = 'root';
        $password = '';
        
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Could not connect to the database: " . $e->getMessage());
        }
        ?>
        
        // login.php
        <?php
        require_once 'database_connection.php';
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $teamType = $_POST['teamType'];
            $email = $_POST['email'];
            $password = $_POST['password'];
            
            // Validate input
            if (empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
                exit;
            }
            
            // Check user in database
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND team_type = ?");
            $stmt->execute([$email, $teamType]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Start session and set user data
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['team_type'] = $user['team_type'];
                $_SESSION['email'] = $user['email'];
                
                echo json_encode(['success' => true, 'message' => 'Login successful', 'redirect' => $teamType . '_dashboard.php']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            }
        }
        ?>
        */
    </script>
</body>
</html>