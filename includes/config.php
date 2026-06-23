<?php
// Session start only if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
$host = "localhost";
$username = "root";
$password = "";
$dbname = "moiz_bank";

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Function to generate account number
function generateAccountNo() {
    global $conn;
    $prefix = 'MB' . date('Y');
    $sql = "SELECT COUNT(*) as count FROM users WHERE account_no LIKE '$prefix%'";
    $result = $conn->query($sql);
    $count = $result->fetch_assoc()['count'] + 1;
    return $prefix . str_pad($count, 4, '0', STR_PAD_LEFT);
}

// Admin login check function
function requireAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: index.php");
        exit();
    }
}

// User login check function
function requireUserLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }
}

// Safe redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Password hashing function (for future security)
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password function
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>