<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once 'booking_schedule.php';

function respondWithBookingError(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondWithBookingError(405, 'Invalid request method.');
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data) ||
    empty($data['name']) ||
    empty($data['phone']) ||
    empty($data['service_id']) ||
    empty($data['date']) ||
    empty($data['time'])) {
    respondWithBookingError(400, 'Please provide your name, phone, service, date, and time.');
}

$name = trim((string) $data['name']);
$phone = trim((string) $data['phone']);
$serviceId = filter_var($data['service_id'], FILTER_VALIDATE_INT);
$date = (string) $data['date'];
$time = (string) $data['time'];

if ($name === '' || $phone === '' || !$serviceId ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    respondWithBookingError(400, 'Please provide valid appointment details.');
}

$bookingDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
if (!$bookingDate || $bookingDate->format('Y-m-d') !== $date) {
    respondWithBookingError(400, 'The selected date is invalid.');
}

$startMinute = bookingTimeToMinutes($time);
if ($startMinute === null) {
    respondWithBookingError(400, 'The selected appointment time is invalid.');
}

$serviceStatement = $conn->prepare('SELECT duration FROM services WHERE id = ?');
$serviceStatement->bind_param('i', $serviceId);
$serviceStatement->execute();
$service = $serviceStatement->get_result()->fetch_assoc();
$serviceStatement->close();

if (!$service || (int) $service['duration'] <= 0) {
    respondWithBookingError(400, 'The selected service is not available.');
}

$duration = (int) $service['duration'];
try {
    $hours = getBookingHours($bookingDate, loadBusinessHours($conn));
} catch (Throwable $error) {
    error_log($error->getMessage());
    respondWithBookingError(503, 'Business hours are unavailable. Please try again later.');
}
$now = new DateTimeImmutable();
$today = $now->format('Y-m-d');
$currentMinute = ((int) $now->format('G') * 60) + (int) $now->format('i');

if ($hours === null ||
    $startMinute < $hours['open'] ||
    ($startMinute - $hours['open']) % BOOKING_SLOT_INTERVAL_MINUTES !== 0 ||
    $startMinute + $duration > $hours['close'] ||
    $date < $today ||
    ($date === $today && $startMinute <= $currentMinute)) {
    respondWithBookingError(400, 'That appointment time is outside business hours or has already passed.');
}

$lockName = 'barber_booking_' . $date;
$lockStatement = $conn->prepare('SELECT GET_LOCK(?, 5) AS acquired');
$lockStatement->bind_param('s', $lockName);
$lockStatement->execute();
$lockResult = $lockStatement->get_result()->fetch_assoc();
$lockStatement->close();

if (!$lockResult || (int) $lockResult['acquired'] !== 1) {
    respondWithBookingError(503, 'Appointments are busy right now. Please try again.');
}

try {
    $bookingStatement = $conn->prepare(
        "SELECT TIME_FORMAT(b.booking_time, '%H:%i') AS booking_time, s.duration
         FROM bookings b
         INNER JOIN services s ON s.id = b.service_id
         WHERE b.booking_date = ?
           AND b.status IN ('pending', 'confirmed')"
    );
    $bookingStatement->bind_param('s', $date);
    $bookingStatement->execute();
    $existingBookings = $bookingStatement->get_result();
    $hasConflict = false;

    while ($booking = $existingBookings->fetch_assoc()) {
        $bookedStart = bookingTimeToMinutes($booking['booking_time']);
        $bookedDuration = (int) $booking['duration'];

        if ($bookedStart !== null &&
            $startMinute < $bookedStart + $bookedDuration &&
            $startMinute + $duration > $bookedStart) {
            $hasConflict = true;
            break;
        }
    }
    $bookingStatement->close();

    if ($hasConflict) {
        http_response_code(409);
        $response = [
            'success' => false,
            'message' => 'That time was just booked. Please choose another available time.'
        ];
    } else {
        $insertStatement = $conn->prepare(
            "INSERT INTO bookings (client_name, client_phone, service_id, booking_date, booking_time, status)
             VALUES (?, ?, ?, ?, ?, 'pending')"
        );
        $insertStatement->bind_param('ssiss', $name, $phone, $serviceId, $date, $time);
        $insertStatement->execute();
        $bookingId = $conn->insert_id;
        $insertStatement->close();

        $logMessage = sprintf(
            "New booking #%d: %s (%s) on %s at %s\n",
            $bookingId,
            $name,
            $phone,
            $date,
            $time
        );
        file_put_contents('../bookings.log', $logMessage, FILE_APPEND | LOCK_EX);

        $response = [
            'success' => true,
            'message' => 'Booking created successfully.'
        ];
    }
} finally {
    $releaseStatement = $conn->prepare('SELECT RELEASE_LOCK(?)');
    $releaseStatement->bind_param('s', $lockName);
    $releaseStatement->execute();
    $releaseStatement->close();
    $conn->close();
}

echo json_encode($response);
