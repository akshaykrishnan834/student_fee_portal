<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}
$semester = $_GET['sem'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
<title>Payment Success</title>
<style>
body {font-family: Arial; background: #f2f5fa; text-align: center; padding-top: 100px;}
.box {max-width: 400px; margin: auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);}
h2 {color: #28a745;}
a {display: inline-block; margin-top: 20px; padding: 10px 15px; background: #007bff; color: white; border-radius: 6px; text-decoration: none;}
</style>
</head>
<body>
<div class="box">
    <h2>✅ Payment Successful!</h2>
    <p>Your payment for <strong><?php echo htmlspecialchars($semester); ?></strong> has been successfully completed.</p>
    <a href="dashboard.php">Back to Dashboard</a>
</div>
</body>
</html>
