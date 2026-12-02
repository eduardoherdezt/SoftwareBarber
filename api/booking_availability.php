<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once 'booking_schedule.php';

function respondWithAvailabilityError(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);
$month = $_GET['month'] ?? '';

if (!$serviceId || !preg_match('/^\d{4}-\d{2}$/', $month)) {
    respondWithAvailabilityError(400, 'A valid service and month are required.');
}

$monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
if (!$monthStart || $monthStart->format('Y-m') !== $month) {
    respondWithAvailabilityError(400, 'The requested month is invalid.');
}

$serviceStatement = $conn->prepare('SELECT duration FROM services WHERE id = ?');
$serviceStatement->bind_param('i', $serviceId);
$serviceStatement->execute();
$service = $serviceStatement->get_result()->fetch_assoc();
$serviceStatement->close();

if (!$service || (int) $service['duration'] <= 0) {
    respondWithAvailabilityError(404, 'The selected service was not found.');
}

$monthEnd = $monthStart->modify('last day of this month');
$startDate = $monthStart->format('Y-m-d');
$endDate = $monthEnd->format('Y-m-d');

$bookingStatement = $conn->prepare(
    "SELECT b.booking_date, TIME_FORMAT(b.booking_time, '%H:%i') AS booking_time, s.duration
     FROM bookings b
     INNER JOIN services s ON s.id = b.service_id
     WHERE b.booking_date BETWEEN ? AND ?
       AND b.status IN ('pending', 'confirmed')
     ORDER BY b.booking_date, b.booking_time"
);
$bookingStatement->bind_param('ss', $startDate, $endDate);
$bookingStatement->execute();
$bookingResult = $bookingStatement->get_result();
$bookingsByDate = [];

while ($booking = $bookingResult->fetch_assoc()) {
    $bookingsByDate[$booking['booking_date']][] = $booking;
}
$bookingStatement->close();

try {
    $businessHours = loadBusinessHours($conn);
} catch (Throwable $error) {
    error_log($error->getMessage());
    respondWithAvailabilityError(503, 'Business hours are unavailable. Please try again later.');
}

$days = [];
$now = new DateTimeImmutable();
for ($date = $monthStart; $date <= $monthEnd; $date = $date->modify('+1 day')) {
    $dateString = $date->format('Y-m-d');
    $slots = getBookingSlotsForDate(
        $date,
        (int) $service['duration'],
        $bookingsByDate[$dateString] ?? [],
        $now,
        $businessHours
    );
    $days[$dateString] = [
        'available' => count(array_filter($slots, function ($slot) {
            return $slot['available'];
        })) > 0,
        'slots' => $slots
    ];
}

echo json_encode([
    'success' => true,
    'month' => $month,
    'days' => $days
]);
$conn->close();
?>
