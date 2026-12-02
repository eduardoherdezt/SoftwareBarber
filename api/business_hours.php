<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');
require_once '../config.php';
require_once 'booking_schedule.php';

try {
    $hours = loadBusinessHours($conn);
    $days = [];
    foreach ($hours as $day) {
        $days[] = [
            'open' => $day === null ? null : sprintf('%02d:%02d', intdiv($day['open'], 60), $day['open'] % 60),
            'close' => $day === null ? null : sprintf('%02d:%02d', intdiv($day['close'], 60), $day['close'] % 60)
        ];
    }
    echo json_encode(['success' => true, 'days' => $days]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Business hours are unavailable.']);
}
$conn->close();
