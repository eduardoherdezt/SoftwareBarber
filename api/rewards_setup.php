<?php
// Setup rewards system in database
// Run once to create necessary tables

include '../config.php';

// Create customers table
$sql_customers = "CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone_number VARCHAR(20) UNIQUE NOT NULL,
    customer_name VARCHAR(100),
    email VARCHAR(100),
    total_cuts INT DEFAULT 0,
    free_cuts_earned INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

// Create rewards table
$sql_rewards = "CREATE TABLE IF NOT EXISTS rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    cut_number INT,
    service_id INT,
    booking_id INT,
    is_free_cut BOOLEAN DEFAULT FALSE,
    cut_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
)";

// Execute queries
if ($conn->query($sql_customers) === TRUE) {
    echo "✓ Customers table created successfully<br>";
} else {
    echo "Error creating customers table: " . $conn->error . "<br>";
}

if ($conn->query($sql_rewards) === TRUE) {
    echo "✓ Rewards table created successfully<br>";
} else {
    echo "Error creating rewards table: " . $conn->error . "<br>";
}

echo "Rewards system setup complete!<br>";
$conn->close();
?>
