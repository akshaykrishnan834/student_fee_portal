<?php
session_start();
include 'db.php';

class StudentLogin {
    private $conn;
    private $email;
    private $password;
    public $error = '';

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function setCredentials($email, $password) {
        $this->email = trim($email);
        $this->password = trim($password);
    }

    public function validate() {
        if(empty($this->email)) {
            $this->error = "Email is required!";
            return false;
        }
        if(!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $this->error = "Invalid email format!";
            return false;
        }
        if(empty($this->password)) {
            $this->error = "Password is required!";
            return false;
        }
        return true;
    }

    public function login() {
        // Check user exists
        $result = mysqli_query($this->conn, "SELECT * FROM students WHERE email='{$this->email}'");
        if(mysqli_num_rows($result) == 0) {
            $this->error = "User not found!";
            return false;
        }

        $user = mysqli_fetch_assoc($result);

        if(!password_verify($this->password, $user['password'])) {
            $this->error = "Invalid password!";
            return false;
        }

        // Set session
        $_SESSION['student_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['admission_id'] = $user['admission_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['phone'] = $user['phone'];

        // Redirect based on role
        if(strtolower($user['email']) == "admin@gmail.com") {
            header("Location: admindashboard.php");
        } else {
            header("Location: dashboard.php");
        }
        exit;
    }
}

// Instantiate login
$login = new StudentLogin($conn);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === "POST") {
    $login->setCredentials($_POST['email'], $_POST['password']);

    if($login->validate()) {
        $login->login();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | EduFeePortal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .main-container {
            width: 100%;
            max-width: 1000px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            align-items: center;
        }

        .left-section {
            color: white;
            padding: 40px;
        }

        .logo {
            background: white;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            color: #667eea;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
        }

        .logo::before {
            content: '🎓';
            font-size: 40px;
        }

        .brand-name {
            font-size: 42px;
            font-weight: 700;
            letter-spacing: -1px;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .brand-tagline {
            font-size: 18px;
            font-weight: 400;
            opacity: 0.95;
            margin-bottom: 30px;
        }

        .welcome-text {
            font-size: 16px;
            line-height: 1.6;
            opacity: 0.9;
            margin-bottom: 30px;
        }

        .features {
            margin-top: 40px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 16px;
        }

        .feature-item::before {
            content: '✓';
            background: rgba(255, 255, 255, 0.2);
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
        }

        .right-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        h2 {
            text-align: center;
            color: #1a202c;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #718096;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #4a5568;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            background: #f7fafc;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        input::placeholder {
            color: #a0aec0;
        }

        .forgot-password {
            text-align: right;
            margin-top: 8px;
        }

        .forgot-password a {
            color: #667eea;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }

        .forgot-password a:hover {
            text-decoration: underline;
        }

        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        button:active {
            transform: translateY(0);
        }

        .link {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #718096;
        }

        .link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .link a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .error {
            background: #fff5f5;
            color: #c53030;
            padding: 12px 16px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #fc8181;
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
            color: #cbd5e0;
            font-size: 13px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }

        .divider span {
            padding: 0 15px;
            color: #a0aec0;
        }

        @media (max-width: 768px) {
            .main-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .left-section {
                text-align: center;
                padding: 20px;
            }

            .brand-name {
                font-size: 32px;
            }

            .features {
                display: none;
            }

            .welcome-text {
                display: none;
            }

            .right-section {
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
<div class="main-container">
    <div class="left-section">
        <div class="logo"></div>
        <div class="brand-name">EduFeePortal</div>
        <div class="brand-tagline">Seamless Fee Management System</div>
        
        <div class="welcome-text">
            Welcome back! Access your student portal to manage fee payments, view transaction history.
        </div>

        
    </div>

    <div class="right-section">
        <h2>Welcome Back</h2>
        <p class="subtitle">Sign in to your account to continue</p>

        <?php if($login->error): ?>
            <div class="error"><?php echo htmlspecialchars($login->error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
                
            </div>

            <button type="submit">Sign In</button>

            <div class="divider">
                <span>OR</span>
            </div>
            
            <div class="link">
                Don't have an account? <a href="signup.php">Create Account</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>