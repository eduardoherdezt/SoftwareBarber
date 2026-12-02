<?php
require_once 'config.php';
require_once 'api/booking_schedule.php';

// Create Tables if they don't exist
$sql_services = "CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2),
    duration INT,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$sql_bookings = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100) NOT NULL,
    client_phone VARCHAR(20),
    client_email VARCHAR(100),
    service_id INT,
    booking_date DATE,
    booking_time TIME,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id)
)";

$sql_gallery = "CREATE TABLE IF NOT EXISTS gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    before_image VARCHAR(255),
    after_image VARCHAR(255),
    service_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id)
)";

$sql_admin_users = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Execute queries
if ($conn->query($sql_services) === TRUE && 
    $conn->query($sql_bookings) === TRUE && 
    $conn->query($sql_gallery) === TRUE &&
    $conn->query($sql_admin_users) === TRUE) {
    initializeBusinessHours($conn);
    
    // Check if admin user exists, if not create default
    $check_admin = $conn->query("SELECT * FROM admin_users WHERE username='admin'");
    if ($check_admin->num_rows == 0) {
        $hashed_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO admin_users (username, password) VALUES ('admin', '$hashed_pass')");
    }
    
    // Add sample services if empty
    $check_services = $conn->query("SELECT COUNT(*) as count FROM services");
    $result = $check_services->fetch_assoc();
    
    if ($result['count'] == 0) {
        $sample_services = [
            ['Haircut', 'Professional haircut with style consultation', 25.00, 30],
            ['Fade Cut', 'Clean fade with line up and edge work', 30.00, 35],
            ['Beard Trim', 'Detailed beard trim and shaping', 20.00, 20],
            ['Full Grooming', 'Haircut + Beard trim + Styling', 50.00, 60]
        ];
        
        foreach ($sample_services as $service) {
            $name = $service[0];
            $desc = $service[1];
            $price = $service[2];
            $duration = $service[3];
            $conn->query("INSERT INTO services (name, description, price, duration) VALUES ('$name', '$desc', $price, $duration)");
        }
    }
}

echo "Database initialized successfully!";
?>
