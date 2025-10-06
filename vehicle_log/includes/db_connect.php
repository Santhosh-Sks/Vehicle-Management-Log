<?php
// Database connection configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "vehicle_log_system";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Session configuration
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Function to check if user is logged in
function checkLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: index.php");
        exit();
    }
}

// Function to sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to format date
function formatDate($date) {
    return date('d-m-Y', strtotime($date));
}

// Function to calculate distance
function calculateDistance($start_km, $end_km) {
    return $end_km - $start_km;
}

// Function to calculate fuel efficiency
function calculateFuelEfficiency($distance, $fuel_used) {
    if ($fuel_used > 0) {
        return round($distance / $fuel_used, 2);
    }
    return 0;
}
?>
