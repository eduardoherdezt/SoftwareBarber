<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Get statistics
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
$pending_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status='pending'")->fetch_assoc()['count'];
$total_services = $conn->query("SELECT COUNT(*) as count FROM services")->fetch_assoc()['count'];
$total_gallery = $conn->query("SELECT COUNT(*) as count FROM gallery")->fetch_assoc()['count'];

// Get recent bookings
$recent_bookings = $conn->query("
    SELECT b.*, s.name as service_name 
    FROM bookings b 
    JOIN services s ON b.service_id = s.id 
    ORDER BY b.created_at DESC 
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Charlies Cuts Barber</title>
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
            position: sticky;
            top: 0;
            z-index: 100;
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
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(62, 182, 255, 0.3);
        }

        .btn-danger {
            background-color: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background-color: #f87171;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #3b82f6;
        }

        .card h3 {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 1rem;
            text-transform: uppercase;
        }

        .card .value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #000000;
        }

        .card-warning {
            border-left-color: #f59e0b;
        }

        .card-warning .value {
            color: #f59e0b;
        }

        .card-success {
            border-left-color: #10b981;
        }

        .card-success .value {
            color: #10b981;
        }

        h2 {
            margin-bottom: 1.5rem;
            color: #000000;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr));
            gap: 0.75rem;
            margin-bottom: 2rem;
        }

        .quick-actions a {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            min-height: 56px;
            padding: 1rem;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            background: white;
            color: #1e3a8a;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(30, 58, 138, 0.06);
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .quick-actions a::after {
            content: '\2192';
            color: #3b82f6;
            font-size: 1.2rem;
        }

        .quick-actions a:hover {
            background: #eff6ff;
            border-color: #93c5fd;
        }

        .quick-actions a:focus-visible {
            outline: 3px solid #3b82f6;
            outline-offset: 2px;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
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

        .sidebar {
            position: fixed;
            left: 0;
            top: 70px;
            width: 250px;
            height: calc(100vh - 70px);
            background: white;
            border-right: 2px solid #e2e8f0;
            padding: 1rem 0;
            overflow-y: auto;
            display: none;
        }

        .sidebar.active {
            display: block;
        }

        .sidebar a {
            display: block;
            padding: 1rem 1.5rem;
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar a:hover,
        .sidebar a.active {
            color: #3b82f6;
            background-color: #eff6ff;
            border-left-color: #3b82f6;
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }

            .sidebar {
                z-index: 50;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 0.9rem;
            }

            td, th {
                padding: 0.75rem;
            }
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>✂️ Admin Dashboard</h1>
        <div class="nav-buttons">
            <a href="../index.html" class="btn btn-primary">View Website</a>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="card">
                <h3>Total Bookings</h3>
                <div class="value"><?php echo $total_bookings; ?></div>
            </div>
            <div class="card card-warning">
                <h3>Pending Bookings</h3>
                <div class="value"><?php echo $pending_bookings; ?></div>
            </div>
            <div class="card card-success">
                <h3>Services</h3>
                <div class="value"><?php echo $total_services; ?></div>
            </div>
            <div class="card card-success">
                <h3>Gallery Items</h3>
                <div class="value"><?php echo $total_gallery; ?></div>
            </div>
        </div>

        <!-- Quick Actions -->
        <h2>Quick Actions</h2>
        <div class="quick-actions">
            <a href="manage_services.php">Manage Services</a>
            <a href="manage_gallery.php">Manage Gallery</a>
            <a href="manage_bookings.php">View Bookings</a>
            <a href="manage_hours.php">Business Hours</a>
            <a href="manage_rewards.php">Manage Rewards</a>
        </div>

        <!-- Recent Bookings -->
        <h2>Recent Bookings</h2>
        <?php if ($recent_bookings->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client Name</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Contact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($booking['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($booking['client_phone']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No bookings yet.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
