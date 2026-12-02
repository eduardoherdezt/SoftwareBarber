<?php
header('Content-Type: application/json');
require_once '../config.php';

// Get all gallery items
$sql = "SELECT id, title, before_image, after_image, service_id FROM gallery";
$result = $conn->query($sql);

$gallery = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $gallery[] = $row;
    }
}

echo json_encode($gallery);
$conn->close();
?>
