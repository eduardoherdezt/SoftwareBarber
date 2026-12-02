<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'barber_shop');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// Business Info
define('BUSINESS_NAME', 'Charlies Cuts Barber');
define('BUSINESS_PHONE', '+1 (555) 123-4567');
define('BUSINESS_EMAIL', 'info@charliescutsbarber.com');
define('BUSINESS_ADDRESS', '123 Main Street, Your City, State 12345');
?>
