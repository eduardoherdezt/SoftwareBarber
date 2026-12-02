<?php
header('Content-Type: application/json');
require_once '../config.php';

// Get all services
$sql = "SELECT id, name, description, price, duration FROM services ORDER BY id";
$result = $conn->query($sql);

$services = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
}

echo json_encode($services);
$conn->close();
?>
