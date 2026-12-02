<?php

const BOOKING_SLOT_INTERVAL_MINUTES = 30;

function initializeBusinessHours(mysqli $conn): void
{
    if (!$conn->query(
        'CREATE TABLE IF NOT EXISTS business_hours (
            weekday TINYINT PRIMARY KEY,
            open_time TIME NULL,
            close_time TIME NULL
        )'
    ) || !$conn->query(
        "INSERT IGNORE INTO business_hours (weekday, open_time, close_time) VALUES
        (1, '09:00', '19:00'), (2, '09:00', '19:00'), (3, '09:00', '19:00'),
        (4, '09:00', '19:00'), (5, '09:00', '19:00'), (6, '10:00', '18:00'),
        (7, NULL, NULL)"
    )) {
        throw new RuntimeException('Unable to initialize business hours: ' . $conn->error);
    }
}

function loadBusinessHours(mysqli $conn): array
{
    $result = $conn->query('SELECT weekday, open_time, close_time FROM business_hours ORDER BY weekday');
    if (!$result) {
        throw new RuntimeException('Unable to load business hours: ' . $conn->error);
    }

    $hours = [];
    while ($row = $result->fetch_assoc()) {
        $weekday = (int) $row['weekday'];
        $open = $row['open_time'] === null ? null : bookingTimeToMinutes($row['open_time']);
        $close = $row['close_time'] === null ? null : bookingTimeToMinutes($row['close_time']);
        if ($weekday < 1 || $weekday > 7 ||
            (($row['open_time'] !== null || $row['close_time'] !== null) &&
             ($open === null || $close === null || $open >= $close))) {
            throw new RuntimeException('Business hours contain invalid values.');
        }
        $hours[$weekday] = $open === null ? null : ['open' => $open, 'close' => $close];
    }
    if (count($hours) !== 7) {
        throw new RuntimeException('Business hours are incomplete. Run database setup.');
    }
    return $hours;
}

function getBookingHours(DateTimeImmutable $date, array $businessHours): ?array
{
    return $businessHours[(int) $date->format('N')];
}

function bookingTimeToMinutes(string $time): ?int
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $time, $matches)) {
        return null;
    }

    return ((int) $matches[1] * 60) + (int) $matches[2];
}

function getBookingSlotsForDate(
    DateTimeImmutable $date,
    int $serviceDuration,
    array $existingBookings,
    DateTimeImmutable $now,
    array $businessHours
): array {
    $hours = getBookingHours($date, $businessHours);
    if ($hours === null || $serviceDuration <= 0) {
        return [];
    }

    $today = $now->format('Y-m-d');
    $dateString = $date->format('Y-m-d');
    $currentMinute = ((int) $now->format('G') * 60) + (int) $now->format('i');
    $slots = [];

    for (
        $start = $hours['open'];
        $start + $serviceDuration <= $hours['close'];
        $start += BOOKING_SLOT_INTERVAL_MINUTES
    ) {
        $available = $dateString > $today || ($dateString === $today && $start > $currentMinute);

        foreach ($existingBookings as $booking) {
            $bookedStart = bookingTimeToMinutes((string) $booking['booking_time']);
            $bookedDuration = (int) $booking['duration'];

            if ($bookedStart !== null &&
                $start < $bookedStart + $bookedDuration &&
                $start + $serviceDuration > $bookedStart) {
                $available = false;
                break;
            }
        }

        $slots[] = [
            'time' => sprintf('%02d:%02d', intdiv($start, 60), $start % 60),
            'available' => $available
        ];
    }

    return $slots;
}
