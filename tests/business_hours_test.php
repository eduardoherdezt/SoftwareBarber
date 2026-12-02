<?php
require_once __DIR__ . '/../api/booking_schedule.php';

function assertHoursTest(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$hours = [
    1 => ['open' => 9 * 60 + 15, 'close' => 11 * 60],
    2 => null,
    3 => ['open' => 9 * 60, 'close' => 19 * 60],
    4 => ['open' => 9 * 60, 'close' => 19 * 60],
    5 => ['open' => 9 * 60, 'close' => 19 * 60],
    6 => ['open' => 10 * 60, 'close' => 18 * 60],
    7 => null
];
$now = new DateTimeImmutable('2026-01-01 08:00');
$monday = new DateTimeImmutable('2026-01-05');
$slots = getBookingSlotsForDate($monday, 30, [
    ['booking_time' => '09:45', 'duration' => 30]
], $now, $hours);

assertHoursTest(array_column($slots, 'time') === ['09:15', '09:45', '10:15'], 'Slots must start at opening and end before closing.');
assertHoursTest(array_column($slots, 'available') === [true, false, true], 'Existing bookings must block overlapping slots.');
assertHoursTest(getBookingSlotsForDate(new DateTimeImmutable('2026-01-06'), 30, [], $now, $hours) === [], 'Closed days must not offer slots.');
assertHoursTest(getBookingSlotsForDate($monday, 120, [], $now, $hours) === [], 'Services must fit within opening hours.');

echo "Business hours schedule tests passed.\n";
