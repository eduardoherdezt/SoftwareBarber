<?php
session_start();
require_once '../config.php';
require_once '../api/booking_schedule.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$dayNames = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$error = '';
$hours = null;
if (!isset($_SESSION['hours_csrf_token'])) {
    $_SESSION['hours_csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $hours = loadBusinessHours($conn);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $error = 'Unable to load business hours. Run database setup and try again.';
}

$formHours = [];
if ($hours !== null) {
    foreach ($hours as $weekday => $day) {
        $formHours[$weekday] = [
            'open_day' => $day !== null,
            'open' => $day === null ? '09:00' : sprintf('%02d:%02d', intdiv($day['open'], 60), $day['open'] % 60),
            'close' => $day === null ? '17:00' : sprintf('%02d:%02d', intdiv($day['close'], 60), $day['close'] % 60)
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $hours !== null) {
    $token = $_POST['csrf_token'] ?? '';
    $openDays = $_POST['open_day'] ?? [];
    $openingTimes = $_POST['open_time'] ?? [];
    $closingTimes = $_POST['close_time'] ?? [];
    $submittedHours = [];

    if (!is_string($token) || !hash_equals($_SESSION['hours_csrf_token'], $token) ||
        !is_array($openDays) || !is_array($openingTimes) || !is_array($closingTimes)) {
        $error = 'Invalid request. Please reload the page and try again.';
    } else {
        foreach ($dayNames as $weekday => $dayName) {
            $formHours[$weekday] = [
                'open_day' => isset($openDays[$weekday]),
                'open' => isset($openingTimes[$weekday]) && is_string($openingTimes[$weekday]) ? $openingTimes[$weekday] : '',
                'close' => isset($closingTimes[$weekday]) && is_string($closingTimes[$weekday]) ? $closingTimes[$weekday] : ''
            ];
        }
        foreach ($dayNames as $weekday => $dayName) {
            if (!isset($openDays[$weekday])) {
                $submittedHours[$weekday] = null;
                continue;
            }
            $open = $openingTimes[$weekday] ?? '';
            $close = $closingTimes[$weekday] ?? '';
            if (!is_string($open) || !is_string($close) ||
                !preg_match('/^\d{2}:\d{2}$/', $open) ||
                !preg_match('/^\d{2}:\d{2}$/', $close) ||
                bookingTimeToMinutes($open) === null || bookingTimeToMinutes($close) === null ||
                bookingTimeToMinutes($open) >= bookingTimeToMinutes($close)) {
                $error = $dayName . ': choose valid opening and closing times on the same day, with closing after opening.';
                break;
            }
            $submittedHours[$weekday] = ['open' => $open, 'close' => $close];
        }
    }

    if ($error === '') {
        $inTransaction = false;
        try {
            if (!$conn->begin_transaction()) {
                throw new RuntimeException('Unable to begin hours update: ' . $conn->error);
            }
            $inTransaction = true;
            $statement = $conn->prepare('UPDATE business_hours SET open_time = ?, close_time = ? WHERE weekday = ?');
            if (!$statement) {
                throw new RuntimeException('Unable to prepare hours update: ' . $conn->error);
            }
            foreach ($submittedHours as $weekday => $day) {
                $open = $day === null ? null : $day['open'];
                $close = $day === null ? null : $day['close'];
                $statement->bind_param('ssi', $open, $close, $weekday);
                if (!$statement->execute()) {
                    throw new RuntimeException('Unable to save hours: ' . $statement->error);
                }
            }
            $statement->close();
            if (!$conn->commit()) {
                throw new RuntimeException('Unable to commit hours update: ' . $conn->error);
            }
            $inTransaction = false;
            header('Location: manage_hours.php?saved=1');
            exit;
        } catch (Throwable $exception) {
            if ($inTransaction) {
                $conn->rollback();
            }
            error_log($exception->getMessage());
            $error = 'Unable to save business hours. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Hours - Admin</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8fafc; color: #1e293b; }
        .navbar { background: linear-gradient(135deg, #000000, #1e3a8a); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .navbar h1 { font-size: 1.5rem; }
        .container { max-width: 800px; margin: auto; padding: 2rem 1rem; }
        .card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); }
        .day { display: grid; grid-template-columns: minmax(100px, 1fr) repeat(2, minmax(120px, 1fr)); gap: 1rem; align-items: end; padding: 1rem 0; border-bottom: 1px solid #e2e8f0; }
        .day label { display: block; font-weight: 600; }
        .day input[type="time"] { display: block; width: 100%; margin-top: 0.4rem; padding: 0.6rem; border: 1px solid #94a3b8; border-radius: 5px; font: inherit; }
        .day input[type="checkbox"] { margin-right: 0.5rem; }
        .btn { display: inline-block; padding: 10px 20px; border: 0; border-radius: 5px; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
        .btn-primary { background: #3b82f6; color: white; margin-top: 1.5rem; }
        .btn-secondary { background: white; color: #1e3a8a; }
        .message { padding: 1rem; border-radius: 5px; margin-bottom: 1rem; }
        .success { background: #d1fae5; color: #065f46; }
        .error { background: #fee2e2; color: #991b1b; }
        @media (max-width: 550px) {
            .navbar { padding: 1rem; }
            .day { grid-template-columns: 1fr 1fr; }
            .day > label:first-child { grid-column: 1 / -1; }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>Business Hours</h1>
        <a href="dashboard.php" class="btn btn-secondary">Dashboard</a>
    </div>
    <main class="container">
        <div class="card">
            <h2>Weekly schedule</h2>
            <p>Set the opening and closing times for each day, or uncheck a day when the shop is closed. Times must be on the same day.</p>
            <p>Changes affect new availability and bookings. Existing appointments are not changed.</p>
            <?php if ($error !== ''): ?>
                <p class="message error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php elseif (isset($_GET['saved'])): ?>
                <p class="message success" role="status">Business hours saved.</p>
            <?php endif; ?>
            <?php if ($hours !== null): ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['hours_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php foreach ($dayNames as $weekday => $dayName):
                        $day = $formHours[$weekday];
                    ?>
                        <div class="day">
                            <label><input type="checkbox" name="open_day[<?php echo $weekday; ?>]" value="1" <?php echo $day['open_day'] ? 'checked' : ''; ?>><?php echo $dayName; ?> open</label>
                            <label>Opens<input type="time" name="open_time[<?php echo $weekday; ?>]" value="<?php echo htmlspecialchars($day['open'], ENT_QUOTES, 'UTF-8'); ?>" step="60"></label>
                            <label>Closes<input type="time" name="close_time[<?php echo $weekday; ?>]" value="<?php echo htmlspecialchars($day['close'], ENT_QUOTES, 'UTF-8'); ?>" step="60"></label>
                        </div>
                    <?php endforeach; ?>
                    <button class="btn btn-primary" type="submit">Save hours</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
