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

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id']);
    if ($conn->query("DELETE FROM gallery WHERE id = $id") === TRUE) {
        $message = 'Gallery item deleted successfully!';
    } else {
        $error = 'Error deleting item: ' . $conn->error;
    }
}

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = $conn->real_escape_string($_POST['title']);
    $service_id = intval($_POST['service_id']);
    $before_image = $conn->real_escape_string($_POST['before_image']);
    $after_image = $conn->real_escape_string($_POST['after_image']);
    
    $sql = "INSERT INTO gallery (title, service_id, before_image, after_image) VALUES ('$title', $service_id, '$before_image', '$after_image')";
    if ($conn->query($sql) === TRUE) {
        $message = 'Gallery item added successfully!';
    } else {
        $error = 'Error adding item: ' . $conn->error;
    }
}

// Get all gallery items
$gallery = $conn->query("
    SELECT g.*, s.name as service_name 
    FROM gallery g 
    LEFT JOIN services s ON g.service_id = s.id 
    ORDER BY g.created_at DESC
");

// Get services for dropdown
$services = $conn->query("SELECT id, name FROM services");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Gallery - Admin</title>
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

        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .gallery-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }

        .gallery-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .gallery-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .gallery-preview {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1px;
            height: 200px;
            background-color: #ddd;
            overflow: hidden;
        }

        .gallery-image {
            background-color: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #3b82f6;
        }

        .gallery-info {
            padding: 1.5rem;
        }

        .gallery-info h4 {
            color: #000;
            margin-bottom: 0.5rem;
        }

        .gallery-info p {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .gallery-actions {
            display: flex;
            gap: 0.5rem;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .gallery-container {
                grid-template-columns: 1fr;
            }

            .gallery-actions {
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
        <h1>✂️ Manage Gallery</h1>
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

        <!-- Form to add gallery item -->
        <div class="form-container">
            <h2>Add Gallery Item</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="title">Title:</label>
                    <input type="text" id="title" name="title" placeholder="e.g., Fade Transformation" required>
                </div>

                <div class="form-group">
                    <label for="service_id">Related Service:</label>
                    <select id="service_id" name="service_id">
                        <option value="">-- Select Service (Optional) --</option>
                        <?php while ($service = $services->fetch_assoc()): ?>
                            <option value="<?php echo $service['id']; ?>"><?php echo htmlspecialchars($service['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="before_image">Before Image (emoji or URL):</label>
                        <input type="text" id="before_image" name="before_image" placeholder="e.g., 📸 or image URL" value="📸">
                    </div>

                    <div class="form-group">
                        <label for="after_image">After Image (emoji or URL):</label>
                        <input type="text" id="after_image" name="after_image" placeholder="e.g., ✨ or image URL" value="✨">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Add Gallery Item</button>
            </form>
        </div>

        <!-- Gallery Items -->
        <h2>Gallery Items</h2>
        <?php if ($gallery->num_rows > 0): ?>
            <div class="gallery-container">
                <?php while ($item = $gallery->fetch_assoc()): ?>
                    <div class="gallery-card">
                        <div class="gallery-preview">
                            <div class="gallery-image">
                                <?php echo htmlspecialchars($item['before_image'] ?: '📸'); ?>
                            </div>
                            <div class="gallery-image">
                                <?php echo htmlspecialchars($item['after_image'] ?: '✨'); ?>
                            </div>
                        </div>
                        <div class="gallery-info">
                            <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                            <p>
                                <strong>Service:</strong> <?php echo $item['service_name'] ?: 'No service'; ?>
                            </p>
                            <div class="gallery-actions">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this item?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p>No gallery items yet. Add one to get started!</p>
        <?php endif; ?>
    </div>
</body>
</html>
