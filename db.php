<?php
// db.php
$servername = "localhost";   // or 127.0.0.1
$username = "root";          // default in XAMPP
$password = "";              // leave blank in XAMPP
$database = "fee_portal";    // your database name

// Create connection
$conn = mysqli_connect($servername, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
