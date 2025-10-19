<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$admission_id = $_SESSION['admission_id'];
$semester = $_GET['semester'] ?? '';
$payment_id = $_GET['payment_id'] ?? '';

if($semester != '' && $payment_id != '') {
    // Fetch total for record
    $fee_result = mysqli_query($conn, "SELECT * FROM fee_structure WHERE semester='$semester'");
    $fee = mysqli_fetch_assoc($fee_result);
    $total = $fee['tuition_fee'] + $fee['lab_fee'] + $fee['hostel_fee'] + $fee['library_fee'];

    // Insert or update payment record
    mysqli_query($conn, "REPLACE INTO student_payments (admission_id, semester, paid_amount, payment_status, payment_date)
                         VALUES ('$admission_id', '$semester', '$total', 'Paid', NOW())");

    echo "<script>alert('Payment Successful for $semester'); window.location='dashboard.php';</script>";
} else {
    echo "<script>alert('Invalid Payment'); window.location='dashboard.php';</script>";
}
?>
