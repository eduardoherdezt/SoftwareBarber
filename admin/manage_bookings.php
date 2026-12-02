<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';
$selectedDate = $_POST['selected_date'] ?? '';
if (!is_string($selectedDate) ||
    !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $selectedDate, $dateParts) ||
    !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
    $selectedDate = '';
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id']);
    if ($conn->query("DELETE FROM bookings WHERE id = $id") === TRUE) {
        $message = 'Booking deleted successfully!';
    } else {
        $error = 'Error deleting booking: ' . $conn->error;
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id = intval($_POST['id']);
    $status = $conn->real_escape_string($_POST['status']);
    if ($conn->query("UPDATE bookings SET status = '$status' WHERE id = $id") === TRUE) {
        $message = 'Booking status updated!';
    } else {
        $error = 'Error updating booking: ' . $conn->error;
    }
}

// Get all bookings
$bookings = $conn->query("
    SELECT b.*, s.name as service_name 
    FROM bookings b 
    JOIN services s ON b.service_id = s.id 
    ORDER BY b.booking_date DESC, b.booking_time DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }

        .navbar {
            background: linear-gradient(135deg, #000000 0%, #1e3a8a 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .navbar h1 {
            font-size: 1.5rem;
        }

        .nav-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background-color: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background-color: #60a5fa;
        }

        .btn-secondary {
            background-color: white;
            color: #1e3a8a;
        }

        .btn-secondary:hover {
            background-color: #f0f0f0;
            transform: translateY(-2px);
        }

        .btn-danger {
            background-color: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background-color: #f87171;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .message {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 2rem;
        }

        .message.success {
            background-color: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .message.error {
            background-color: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        h2 {
            margin-bottom: 1.5rem;
            color: #000000;
        }

        .calendar-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            padding: 1.5rem;
        }

        .calendar-help {
            color: #64748b;
            margin-bottom: 1rem;
        }

        #bookingCalendar .fc-daygrid-day {
            cursor: pointer;
        }

        #bookingCalendar .fc-event {
            cursor: pointer;
        }

        #bookingCalendar .fc-event:focus-visible {
            outline: 2px solid #1e3a8a;
            outline-offset: 2px;
        }

        #bookingCalendar .selected-day {
            background-color: #dbeafe;
        }

        .bookings-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .bookings-heading h2 {
            margin-bottom: 0;
        }

        [hidden] {
            display: none !important;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #f1f5f9;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #000000;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        tr:hover {
            background-color: #f8fafc;
        }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-confirmed {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-completed {
            background-color: #dbeafe;
            color: #0c4a6e;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        select {
            padding: 8px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 0.9rem;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .calendar-card {
                padding: 1rem;
            }

            #bookingCalendar .fc-toolbar {
                flex-wrap: wrap;
                gap: 0.75rem;
            }

            #bookingCalendar .fc-toolbar-title {
                font-size: 1.2rem;
            }

            #bookingCalendar .fc-event-title {
                font-size: 0.75rem;
            }

            table {
                font-size: 0.85rem;
            }

            td, th {
                padding: 0.75rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-small {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>✂️ Manage Bookings</h1>
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>

        <section class="calendar-card" aria-labelledby="calendarHeading">
            <h2 id="calendarHeading">Booking Calendar</h2>
            <p class="calendar-help">Select a day or its booking indicator to see that day's appointments.</p>
            <p id="calendarError" class="message error" role="alert">The calendar could not load. All bookings are still available below.</p>
            <div id="bookingCalendar" data-selected-date="<?php echo htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8'); ?>" hidden></div>
        </section>

        <div class="bookings-heading">
            <h2 id="bookingsHeading">All Bookings</h2>
            <button type="button" class="btn btn-primary" id="showAllBookings" hidden>Show all bookings</button>
        </div>
        <p id="noBookingsForDay" role="status" hidden>No bookings for this day.</p>
        <?php if ($bookings->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client Name</th>
                            <th>Contact</th>
                            <th>Service</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($booking = $bookings->fetch_assoc()): ?>
                            <tr data-booking-date="<?php echo htmlspecialchars($booking['booking_date'], ENT_QUOTES, 'UTF-8'); ?>">
                                <td>#<?php echo $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($booking['client_name']); ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($booking['client_phone']); ?></div>
                                    <small><?php echo htmlspecialchars($booking['client_email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?><br>
                                    <strong><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></strong>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="id" value="<?php echo $booking['id']; ?>">
                                        <input type="hidden" name="selected_date" value="">
                                        <select name="status" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this booking?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $booking['id']; ?>">
                                            <input type="hidden" name="selected_date" value="">
                                            <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p id="noBookingsAtAll">No bookings found.</p>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.22/index.global.min.js"></script>
    <script>
        const calendarElement = document.getElementById('bookingCalendar');
        const bookingRows = Array.from(document.querySelectorAll('tr[data-booking-date]'));
        const bookingsHeading = document.getElementById('bookingsHeading');
        const showAllButton = document.getElementById('showAllBookings');
        const noBookingsForDay = document.getElementById('noBookingsForDay');
        const noBookingsAtAll = document.getElementById('noBookingsAtAll');
        const tableContainer = document.querySelector('.table-container');
        let selectedDate = calendarElement.dataset.selectedDate;

        function showBookingsForDate(date) {
            selectedDate = date;
            let visibleCount = 0;
            bookingRows.forEach(row => {
                const visible = !date || row.dataset.bookingDate === date;
                row.hidden = !visible;
                if (visible) visibleCount++;
            });
            document.querySelectorAll('input[name="selected_date"]').forEach(input => {
                input.value = date;
            });
            bookingsHeading.textContent = date
                ? 'Bookings for ' + new Intl.DateTimeFormat('en-US', {
                    dateStyle: 'full'
                }).format(new Date(date + 'T12:00:00'))
                : 'All Bookings';
            showAllButton.hidden = !date;
            noBookingsForDay.hidden = !date || visibleCount > 0;
            if (noBookingsAtAll) noBookingsAtAll.hidden = Boolean(date);
            if (tableContainer) tableContainer.hidden = visibleCount === 0;
        }

        if (typeof FullCalendar === 'undefined') {
            selectedDate = '';
        } else {
            const counts = {};
            bookingRows.forEach(row => {
                const date = row.dataset.bookingDate;
                counts[date] = (counts[date] || 0) + 1;
            });
            const calendar = new FullCalendar.Calendar(calendarElement, {
                initialView: 'dayGridMonth',
                initialDate: selectedDate || undefined,
                height: 'auto',
                headerToolbar: { left: 'prev,next today', center: 'title', right: '' },
                events: Object.keys(counts).map(date => ({
                    start: date,
                    allDay: true,
                    display: 'list-item',
                    title: String(counts[date])
                })),
                dayCellClassNames: function(info) {
                    const date = info.date;
                    const key = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') +
                        '-' + String(date.getDate()).padStart(2, '0');
                    return key === selectedDate ? ['selected-day'] : [];
                },
                dateClick: function(info) {
                    showBookingsForDate(info.dateStr);
                    calendar.render();
                },
                eventClick: function(info) {
                    showBookingsForDate(info.event.startStr);
                    calendar.render();
                },
                eventDidMount: function(info) {
                    info.el.tabIndex = 0;
                    info.el.setAttribute('role', 'button');
                    info.el.setAttribute('aria-label', info.event.title +
                        (info.event.title === '1' ? ' booking on ' : ' bookings on ') + info.event.startStr);
                    info.el.addEventListener('keydown', function(event) {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            showBookingsForDate(info.event.startStr);
                            calendar.render();
                        }
                    });
                }
            });
            calendarElement.hidden = false;
            document.getElementById('calendarError').hidden = true;
            calendar.render();
            showBookingsForDate(selectedDate);
            showAllButton.addEventListener('click', function() {
                showBookingsForDate('');
                calendar.render();
            });
        }
    </script>
</body>
</html>
