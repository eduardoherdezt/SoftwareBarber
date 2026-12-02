<?php
// Update customers table to add SMS verification fields
// Run once to update table structure

include '../config.php';

$updates = array(
    "ALTER TABLE customers ADD COLUMN IF NOT EXISTS verification_code VARCHAR(10)",
    "ALTER TABLE customers ADD COLUMN IF NOT EXISTS is_verified BOOLEAN DEFAULT FALSE",
    "ALTER TABLE customers ADD COLUMN IF NOT EXISTS verification_method VARCHAR(50)",
    "ALTER TABLE customers ADD COLUMN IF NOT EXISTS verification_sent_at TIMESTAMP"
);

echo "<h2>Updating customers table...</h2>";

foreach ($updates as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "✓ Query executed successfully<br>";
    } else {
        // Columns might already exist - this is OK
        if (strpos($conn->error, 'Duplicate') !== false || strpos($conn->error, 'already exists') !== false) {
            echo "✓ Column already exists (OK)<br>";
        } else {
            echo "⚠ " . $conn->error . "<br>";
        }
    }
}

echo "<br><strong>✅ Database update complete!</strong><br>";
echo "Customers table now has SMS verification fields.<br>";

$conn->close();
?>
