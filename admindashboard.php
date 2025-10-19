<?php
session_start();
include 'db.php';

class AdminDashboard {
    private $conn;
    private $adminEmail = "admin@gmail.com";
    private $adminName;

    public function __construct($conn) {
        $this->conn = $conn;

        if (!isset($_SESSION['student_id']) || strtolower($_SESSION['email']) != strtolower($this->adminEmail)) {
            header("Location: login.php");
            exit;
        }

        $this->adminName = $_SESSION['name'];
    }

    public function addFeeStructure($semester, $tuition, $lab, $hostel, $library) {
        $semester = mysqli_real_escape_string($this->conn, $semester);
        $tuition = mysqli_real_escape_string($this->conn, $tuition);
        $lab = mysqli_real_escape_string($this->conn, $lab);
        $hostel = mysqli_real_escape_string($this->conn, $hostel);
        $library = mysqli_real_escape_string($this->conn, $library);

        $sql = "INSERT INTO fee_structure (semester, tuition_fee, lab_fee, hostel_fee, library_fee)
                VALUES ('$semester', '$tuition', '$lab', '$hostel', '$library')";
        return mysqli_query($this->conn, $sql);
    }

    public function getFeeStructures() {
        $result = mysqli_query($this->conn, "SELECT * FROM fee_structure ORDER BY id ASC");
        $fees = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $fees[] = $row;
        }
        return $fees;
    }

    public function getPayments() {
        $result = mysqli_query($this->conn, "SELECT sp.*, s.name, s.admission_id FROM student_payments sp 
                                            JOIN students s ON sp.admission_id=s.admission_id 
                                            ORDER BY sp.id DESC");
        $payments = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $payments[] = $row;
        }
        return $payments;
    }

    public function getAdminName() {
        return $this->adminName;
    }

    public function getAdminEmail() {
        return $this->adminEmail;
    }

    public function getTotalRevenue() {
        $result = mysqli_query($this->conn, "SELECT SUM(paid_amount) as total FROM student_payments WHERE payment_status='Paid'");
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? 0;
    }

    public function getTotalStudents() {
        $result = mysqli_query($this->conn, "SELECT COUNT(*) as count FROM students");
        $row = mysqli_fetch_assoc($result);
        return $row['count'] ?? 0;
    }

    public function getTotalPayments() {
        $result = mysqli_query($this->conn, "SELECT COUNT(*) as count FROM student_payments WHERE payment_status='Paid'");
        $row = mysqli_fetch_assoc($result);
        return $row['count'] ?? 0;
    }
}

$adminDashboard = new AdminDashboard($conn);

$success = "";
$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['semester'])) {
    if ($adminDashboard->addFeeStructure($_POST['semester'], $_POST['tuition_fee'], $_POST['lab_fee'], $_POST['hostel_fee'], $_POST['library_fee'])) {
        $success = "Fee structure added successfully!";
    } else {
        $error = "Failed to add fee structure!";
    }
}

$feeStructures = $adminDashboard->getFeeStructures();
$payments = $adminDashboard->getPayments();
$totalRevenue = $adminDashboard->getTotalRevenue();
$totalStudents = $adminDashboard->getTotalStudents();
$totalPayments = $adminDashboard->getTotalPayments();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | EduFeePortal</title>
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

        .brand-info h1 {
            font-size: 22px;
            font-weight: 700;
            color: #1a202c;
            letter-spacing: -0.5px;
        }

        .brand-info p {
            font-size: 12px;
            color: #718096;
            margin-top: 2px;
        }

        .admin-badge {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .admin-text {
            text-align: right;
        }

        .admin-text h3 {
            font-size: 16px;
            color: #1a202c;
            font-weight: 600;
        }

        .admin-text p {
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 13px;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #1a202c;
        }

        .container {
            max-width: 1400px;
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

        .form-card {
            background: #f7fafc;
            padding: 30px;
            border-radius: 15px;
            border: 2px solid #e2e8f0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #4a5568;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 13px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            background: white;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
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
            font-size: 13px;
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

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #a0aec0;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .top-bar {
                padding: 15px 20px;
            }

            .brand-info h1 {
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

            .form-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            th, td {
                padding: 10px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="brand-section">
        <div class="logo">🎓</div>
        <div class="brand-info">
            <h1>EduFeePortal</h1>
            <p>Administrator Control Panel</p>
        </div>
    </div>
    <div class="user-info">
        <div class="admin-text">
            <h3><?php echo htmlspecialchars($adminDashboard->getAdminName()); ?> <span class="admin-badge">ADMIN</span></h3>
            <p><?php echo htmlspecialchars($adminDashboard->getAdminEmail()); ?></p>
        </div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">₹<?php echo number_format($totalRevenue, 2); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-label">Total Students</div>
        <div class="stat-value"><?php echo $totalStudents; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-label">Completed Payments</div>
        <div class="stat-value"><?php echo $totalPayments; ?></div>
    </div>
</div>

<div class="container">
    <div class="tabs">
        <button class="tab-btn active" onclick="openTab(event,'addFee')">➕ Add Fee Structure</button>
        <button class="tab-btn" onclick="openTab(event,'feeStructure')">📋 Fee Structure</button>
        <button class="tab-btn" onclick="openTab(event,'payments')">💳 Payment Records</button>
    </div>

    <!-- Add Fee Structure Tab -->
    <div id="addFee" class="tab-content" style="display:block;">
        <?php if($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-card">
            <h3 style="margin-bottom: 20px; color: #1a202c;">Create New Fee Structure</h3>
            <form method="POST">
                <div class="form-group">
                    <label for="semester">Semester Name</label>
                    <input type="text" id="semester" name="semester" placeholder="e.g., Semester 1" required>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="tuition_fee">Tuition Fee (₹)</label>
                        <input type="number" id="tuition_fee" name="tuition_fee" placeholder="0.00" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label for="lab_fee">Lab Fee (₹)</label>
                        <input type="number" id="lab_fee" name="lab_fee" placeholder="0.00" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label for="hostel_fee">Hostel Fee (₹)</label>
                        <input type="number" id="hostel_fee" name="hostel_fee" placeholder="0.00" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label for="library_fee">Library Fee (₹)</label>
                        <input type="number" id="library_fee" name="library_fee" placeholder="0.00" step="0.01" required>
                    </div>
                </div>

                <button type="submit" class="submit-btn">Add Fee Structure</button>
            </form>
        </div>
    </div>

    <!-- Fee Structure Tab -->
    <div id="feeStructure" class="tab-content">
        <h3 style="margin-bottom: 20px; color: #1a202c;">Existing Fee Structures</h3>
        <?php if($feeStructures): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Semester</th>
                            <th>Tuition Fee</th>
                            <th>Lab Fee</th>
                            <th>Hostel Fee</th>
                            <th>Library Fee</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($feeStructures as $fee): 
                            $total = $fee['tuition_fee'] + $fee['lab_fee'] + $fee['hostel_fee'] + $fee['library_fee'];
                        ?>
                        <tr>
                            <td><strong>#<?php echo $fee['id']; ?></strong></td>
                            <td><strong><?php echo htmlspecialchars($fee['semester']); ?></strong></td>
                            <td>₹<?php echo number_format($fee['tuition_fee'], 2); ?></td>
                            <td>₹<?php echo number_format($fee['lab_fee'], 2); ?></td>
                            <td>₹<?php echo number_format($fee['hostel_fee'], 2); ?></td>
                            <td>₹<?php echo number_format($fee['library_fee'], 2); ?></td>
                            <td><strong>₹<?php echo number_format($total, 2); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📋</div>
                <h3>No Fee Structures</h3>
                <p>Add a new fee structure to get started.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Payments Done Tab -->
    <div id="payments" class="tab-content">
        <h3 style="margin-bottom: 20px; color: #1a202c;">Student Payment Records</h3>
        <?php if($payments): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Student Name</th>
                            <th>Admission ID</th>
                            <th>Semester</th>
                            <th>Amount Paid</th>
                            <th>Status</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $p): ?>
                        <tr>
                            <td><strong>#<?php echo $p['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo htmlspecialchars($p['admission_id']); ?></td>
                            <td><?php echo htmlspecialchars($p['semester']); ?></td>
                            <td><strong>₹<?php echo number_format($p['paid_amount'], 2); ?></strong></td>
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
                <div class="empty-state-icon">💳</div>
                <h3>No Payment Records</h3>
                <p>Payment records will appear here once students make payments.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function openTab(evt, tabName){
    var i, tabcontent, tabbtns;
    tabcontent = document.getElementsByClassName("tab-content");
    for(i=0; i<tabcontent.length; i++){ 
        tabcontent[i].style.display="none"; 
    }
    tabbtns = document.getElementsByClassName("tab-btn");
    for(i=0; i<tabbtns.length; i++){ 
        tabbtns[i].classList.remove("active"); 
    }
    document.getElementById(tabName).style.display="block";
    evt.currentTarget.classList.add("active");
}
</script>

</body>
</html>