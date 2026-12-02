<?php
// Setup SMS verification for rewards system
// Run once to add new columns to customers table

include '../config.php';

// Add verification columns to customers table
$sql = "ALTER TABLE customers ADD COLUMN IF NOT EXISTS verification_code VARCHAR(10), 
                                 ADD COLUMN IF NOT EXISTS is_verified BOOLEAN DEFAULT FALSE,
                                 ADD COLUMN IF NOT EXISTS verification_method VARCHAR(50),
                                 ADD COLUMN IF NOT EXISTS verification_sent_at TIMESTAMP";

if ($conn->query($sql) === TRUE) {
    echo "✓ Verification columns added to customers table<br>";
} else {
    echo "Note: Columns may already exist or error: " . $conn->error . "<br>";
}

echo "SMS Verification setup complete!<br>";
$conn->close();
?>
