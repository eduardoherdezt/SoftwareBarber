<?php
header('Content-Type: application/json');
require_once '../config.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate input
    if (!isset($data['name']) || !isset($data['phone']) || 
        !isset($data['service_id']) || !isset($data['date']) || !isset($data['time'])) {
        $response['message'] = 'Missing required fields';
        echo json_encode($response);
        exit;
    }
    
    // Sanitize input
    $name = $conn->real_escape_string($data['name']);
    $phone = $conn->real_escape_string($data['phone']);
    $service_id = intval($data['service_id']);
    $date = $conn->real_escape_string($data['date']);
    $time = $conn->real_escape_string($data['time']);
    
    // Insert booking
    $sql = "INSERT INTO bookings (client_name, client_phone, service_id, booking_date, booking_time, status) 
            VALUES ('$name', '$phone', $service_id, '$date', '$time', 'pending')";
    
    if ($conn->query($sql) === TRUE) {
        $response['success'] = true;
        $response['message'] = 'Booking created successfully';
        
        // Here you can add SMS sending functionality
        // For now, just log it
        $booking_id = $conn->insert_id;
        $log_message = "New booking #$booking_id: $name ($phone) on $date at $time\n";
        file_put_contents('../bookings.log', $log_message, FILE_APPEND);
    } else {
        $response['message'] = 'Error creating booking: ' . $conn->error;
    }
} else {
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
$conn->close();
?>
