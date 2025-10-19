<?php
session_start();
include 'db.php';

class StudentSignup {
    private $conn;
    private $name;
    private $admission_id;
    private $email;
    private $phone;
    private $password;
    private $confirm_password;

    public $error = '';
    public $success = '';

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function setData($name, $admission_id, $email, $phone, $password, $confirm_password) {
        $this->name = trim($name);
        $this->admission_id = trim($admission_id);
        $this->email = trim($email);
        $this->phone = trim($phone);
        $this->password = trim($password);
        $this->confirm_password = trim($confirm_password);
    }

    public function validate() {
        if(empty($this->name) || empty($this->admission_id) || empty($this->email) || empty($this->phone) || empty($this->password) || empty($this->confirm_password)) {
            $this->error = "All fields are required!";
            return false;
        }

        if(!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $this->error = "Invalid email format!";
            return false;
        }

        if(!preg_match("/^[0-9]{10}$/", $this->phone)) {
            $this->error = "Phone number must be 10 digits!";
            return false;
        }

        if($this->password !== $this->confirm_password) {
            $this->error = "Passwords do not match!";
            return false;
        }

        // Check if email or admission_id already exists
        $check = mysqli_query($this->conn, "SELECT * FROM students WHERE email='{$this->email}' OR admission_id='{$this->admission_id}'");
        if(mysqli_num_rows($check) > 0) {
            $this->error = "Email or Admission ID already registered!";
            return false;
        }

        return true;
    }

    public function register() {
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
        $query = "INSERT INTO students (admission_id, name, email, phone, password) 
                  VALUES ('{$this->admission_id}', '{$this->name}', '{$this->email}', '{$this->phone}', '{$hashed_password}')";

        if(mysqli_query($this->conn, $query)) {
            $this->success = "Signup successful! Please login.";
            return true;
        } else {
            $this->error = "Error: " . mysqli_error($this->conn);
            return false;
        }
    }
}

// Instantiate signup class
$signup = new StudentSignup($conn);

if($_SERVER['REQUEST_METHOD'] === "POST") {
    $signup->setData($_POST['name'], $_POST['admission_id'], $_POST['email'], $_POST['phone'], $_POST['password'], $_POST['confirm_password']);
    
    if($signup->validate()) {
        if($signup->register()) {
            header("Location: login.php?success=" . urlencode($signup->success));
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Signup | EduFeePortal</title>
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

        .success {
            background: #f0fff4;
            color: #22543d;
            padding: 12px 16px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #68d391;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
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

            .right-section {
                padding: 30px 25px;
            }

            .grid-2 {
                grid-template-columns: 1fr;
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
        
        
    </div>

    <div class="right-section">
        <h2>Create Account</h2>
        <p class="subtitle">Join EduFeePortal to manage your fees easily</p>

        <?php if($signup->error): ?>
            <div class="error"><?php echo htmlspecialchars($signup->error); ?></div>
        <?php endif; ?>

        <?php if($signup->success): ?>
            <div class="success"><?php echo htmlspecialchars($signup->success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required>
            </div>

            <div class="form-group">
                <label for="admission_id">Admission ID</label>
                <input type="text" id="admission_id" name="admission_id" placeholder="Enter your admission ID" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" placeholder="Enter 10-digit phone number" required>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Create password" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                </div>
            </div>

            <button type="submit">Create Account</button>
            
            <div class="link">
                Already have an account? <a href="login.php">Sign In</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>