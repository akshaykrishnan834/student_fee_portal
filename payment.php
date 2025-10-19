<?php
session_start();
include 'db.php';
include 'razorpay_config.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$admission_id = $_SESSION['admission_id'];
$name = $_SESSION['name'];
$semester = $_GET['semester'] ?? '';

if ($semester == '') {
    echo "<script>alert('Invalid semester selected.'); window.location='dashboard.php';</script>";
    exit;
}

// Fetch the total amount
$fee_result = mysqli_query($conn, "SELECT * FROM fee_structure WHERE semester='$semester'");
$fee = mysqli_fetch_assoc($fee_result);
$total = $fee['tuition_fee'] + $fee['lab_fee'] + $fee['hostel_fee'] + $fee['library_fee'];
$amount_in_paise = $total * 100; // Razorpay accepts amount in paise
?>

<!DOCTYPE html>
<html>
<head>
    <title>Razorpay Payment | <?php echo $semester; ?></title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <style>
        body {font-family: Arial; background: #f8f9fa; text-align: center; padding-top: 100px;}
        .box {max-width: 400px; margin: auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);}
        h2 {color: #333;}
        button {padding: 12px 20px; background: #007bff; color: #fff; border: none; border-radius: 8px; cursor: pointer;}
        button:hover {background: #0056b3;}
    </style>
</head>
<body>

<div class="box">
    <h2>Pay Fees for <?php echo $semester; ?></h2>
    <p><strong>Total Amount:</strong> ₹<?php echo $total; ?></p>
    <button id="rzp-button1">Pay with Razorpay</button>
</div>

<script>
var options = {
    "key": "<?php echo RAZORPAY_KEY_ID; ?>",
    "amount": "<?php echo $amount_in_paise; ?>",
    "currency": "INR",
    "name": "Student Fee Portal",
    "description": "Fee Payment for <?php echo $semester; ?>",
    "image": "https://razorpay.com/favicon.png",
    "handler": function (response){
        // On successful payment
        window.location.href = "process_payment.php?semester=<?php echo urlencode($semester); ?>&payment_id=" + response.razorpay_payment_id;
    },
    "prefill": {
        "name": "<?php echo $name; ?>",
        "email": "<?php echo $_SESSION['email']; ?>",
        "contact": "<?php echo $_SESSION['phone']; ?>"
    },
    "theme": {
        "color": "#007bff"
    }
};
var rzp1 = new Razorpay(options);
document.getElementById('rzp-button1').onclick = function(e){
    rzp1.open();
    e.preventDefault();
}
</script>

</body>
</html>
