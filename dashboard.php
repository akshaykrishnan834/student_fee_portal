<?php
session_start();
include 'db.php';
include 'razorpay_config.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];
$admission_id = $_SESSION['admission_id'];

// Fetch student info
$student_query = mysqli_query($conn, "SELECT * FROM students WHERE id='$student_id' LIMIT 1");
$student_info = mysqli_fetch_assoc($student_query);

$name = $student_info['name'];
$email = $student_info['email'];
$phone = $student_info['phone'];

// Fetch all semesters and fees
$semesters_result = mysqli_query($conn, "SELECT * FROM fee_structure");

// Fetch student's payment status
$payments_result = mysqli_query($conn, "SELECT * FROM student_payments WHERE admission_id='$admission_id'");
$payments = [];
while ($p = mysqli_fetch_assoc($payments_result)) {
    $payments[$p['semester']] = $p;
}

// Handle profile update
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['name']);
    $new_email = trim($_POST['email']);
    $new_phone = trim($_POST['phone']);

    if(empty($new_name) || empty($new_email) || empty($new_phone)){
        $error = "All fields are required!";
    } elseif(!filter_var($new_email, FILTER_VALIDATE_EMAIL)){
        $error = "Invalid email format!";
    } elseif(!preg_match("/^[0-9]{10}$/", $new_phone)){
        $error = "Phone must be 10 digits!";
    } else {
        $update = mysqli_query($conn, "UPDATE students SET name='$new_name', email='$new_email', phone='$new_phone' WHERE id='$student_id'");
        if($update){
            $_SESSION['name'] = $new_name;
            $name = $new_name; $email = $new_email; $phone = $new_phone;
            $success = "Profile updated successfully!";
        } else {
            $error = "Failed to update profile!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | EduFeePortal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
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
            padding: 20px;
        }

        .top-bar {
            background: white;
            border-radius: 15px;
            padding: 20px 30px;
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .brand-name {
            font-size: 22px;
            font-weight: 700;
            color: #1a202c;
            letter-spacing: -0.5px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .welcome-text {
            text-align: right;
        }

        .welcome-text h3 {
            font-size: 16px;
            color: #1a202c;
            font-weight: 600;
        }

        .welcome-text p {
            font-size: 13px;
            color: #718096;
            margin-top: 2px;
        }

        .logout-btn {
            padding: 10px 20px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 0;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 12px 24px;
            border: none;
            background: transparent;
            color: #718096;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px 8px 0 0;
            position: relative;
        }

        .tab-btn:hover {
            color: #667eea;
            background: #f7fafc;
        }

        .tab-btn.active {
            color: #667eea;
            background: #f7fafc;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 3px 3px 0 0;
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #4a5568;
            font-size: 14px;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover {
            background: #f7fafc;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-pay {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }

        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.5);
        }

        .btn-paid {
            background: #48bb78;
            color: white;
            cursor: default;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-paid {
            background: #c6f6d5;
            color: #22543d;
        }

        .status-pending {
            background: #fed7d7;
            color: #742a2a;
        }

        .profile-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .profile-header {
            margin-bottom: 20px;
        }

        .profile-header h2 {
            font-size: 24px;
            margin-bottom: 5px;
        }

        .profile-header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .profile-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 0;
        }

        label {
            display: block;
            color: #4a5568;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="email"],
        input[type="tel"] {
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

        .submit-btn {
            padding: 14px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #a0aec0;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .amount-total {
            font-weight: 700;
            color: #1a202c;
            font-size: 15px;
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

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .top-bar {
                padding: 15px 20px;
            }

            .brand-name {
                font-size: 18px;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
            }

            .tabs {
                flex-direction: column;
                gap: 5px;
            }

            .tab-btn {
                text-align: left;
                border-radius: 8px;
            }

            .tab-btn.active::after {
                display: none;
            }

            th, td {
                padding: 10px;
                font-size: 12px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .profile-form {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="brand-section">
        <div class="logo">🎓</div>
        <div class="brand-name">EduFeePortal</div>
    </div>
    <div class="user-info">
        <div class="welcome-text">
            <h3><?php echo htmlspecialchars($name); ?></h3>
            <p>ID: <?php echo htmlspecialchars($admission_id); ?></p>
        </div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">
    <div class="tabs">
        <button class="tab-btn active" onclick="openTab(event,'fees')">💳 Semester Fees</button>
        <button class="tab-btn" onclick="openTab(event,'previous')">📊 Payment History</button>
        <button class="tab-btn" onclick="openTab(event,'profile')">👤 My Profile</button>
    </div>

    <!-- Fees Tab -->
    <div id="fees" class="tab-content" style="display:block;">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Semester</th>
                        <th>Tuition Fee</th>
                        <th>Lab Fee</th>
                        <th>Hostel Fee</th>
                        <th>Library Fee</th>
                        <th>Total Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($fee = mysqli_fetch_assoc($semesters_result)):
                        $semester = $fee['semester'];
                        $total = $fee['tuition_fee'] + $fee['lab_fee'] + $fee['hostel_fee'] + $fee['library_fee'];
                        $status = $payments[$semester]['payment_status'] ?? 'Pending';
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($semester); ?></strong></td>
                        <td>₹<?php echo number_format($fee['tuition_fee'], 2); ?></td>
                        <td>₹<?php echo number_format($fee['lab_fee'], 2); ?></td>
                        <td>₹<?php echo number_format($fee['hostel_fee'], 2); ?></td>
                        <td>₹<?php echo number_format($fee['library_fee'], 2); ?></td>
                        <td class="amount-total">₹<?php echo number_format($total, 2); ?></td>
                        <td>
                            <?php if($status=='Paid'): ?>
                                <span class="btn btn-paid">✓ Paid</span>
                            <?php else: ?>
                                <button class="btn btn-pay" onclick="pay('<?php echo htmlspecialchars($semester); ?>', <?php echo $total; ?>)">Pay Now</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Previous Payments Tab -->
    <div id="previous" class="tab-content">
        <?php if($payments): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Semester</th>
                            <th>Amount Paid</th>
                            <th>Status</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $p): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($p['semester']); ?></strong></td>
                            <td class="amount-total">₹<?php echo number_format($p['paid_amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($p['payment_status']); ?>">
                                    <?php echo htmlspecialchars($p['payment_status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y, h:i A', strtotime($p['payment_date'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <h3>No Payment History</h3>
                <p>You haven't made any payments yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Profile Tab -->
    <div id="profile" class="tab-content">
        <div class="profile-card">
            <div class="profile-header">
                <h2>My Profile</h2>
                <p>Manage your account information and preferences</p>
            </div>
        </div>

        <div class="profile-form">
            <?php if($success): ?>
                <div class="success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" pattern="[0-9]{10}" required>
                    </div>
                </div>

                <button type="submit" name="update_profile" class="submit-btn">Save Changes</button>
            </form>
        </div>
    </div>
</div>

<script>
// Tab switch
function openTab(evt, tabName){
    var i, tabcontent, tabbtns;
    tabcontent = document.getElementsByClassName("tab-content");
    for(i=0;i<tabcontent.length;i++){ 
        tabcontent[i].style.display="none"; 
    }
    tabbtns = document.getElementsByClassName("tab-btn");
    for(i=0;i<tabbtns.length;i++){ 
        tabbtns[i].classList.remove("active"); 
    }
    document.getElementById(tabName).style.display="block";
    evt.currentTarget.classList.add("active");
}

// Razorpay payment
function pay(semester, amount){
    var options = {
        "key": "<?php echo RAZORPAY_KEY_ID; ?>",
        "amount": amount*100,
        "currency": "INR",
        "name": "EduFeePortal",
        "description": "Fee Payment - "+semester,
        "handler": function(response){
            window.location.href = "process_payment.php?semester="+encodeURIComponent(semester)+"&payment_id="+response.razorpay_payment_id;
        },
        "prefill": {
            "name": "<?php echo htmlspecialchars($name); ?>",
            "email": "<?php echo htmlspecialchars($email); ?>",
            "contact": "<?php echo htmlspecialchars($phone); ?>"
        },
        "theme": {
            "color": "#667eea"
        }
    };
    var rzp = new Razorpay(options);
    rzp.open();
}
</script>

</body>
</html>