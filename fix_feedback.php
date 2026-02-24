<?php
include 'includes/connection.php';

$sql = "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS status ENUM('pending', 'responded') DEFAULT 'pending'";
if ($conn->query($sql) === TRUE) {
    echo 'Status column added successfully.';
} else {
    echo 'Error: ' . $conn->error;
}

$sql = "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS responded_at TIMESTAMP NULL";
if ($conn->query($sql) === TRUE) {
    echo '<br>Responded_at column added successfully.';
} else {
    echo '<br>Error: ' . $conn->error;
}

$sql = "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS customer_name VARCHAR(100)";
if ($conn->query($sql) === TRUE) {
    echo '<br>Customer_name column added successfully.';
} else {
    echo '<br>Error: ' . $conn->error;
}

$sql = "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS order_type ENUM('dine_in', 'take_out')";
if ($conn->query($sql) === TRUE) {
    echo '<br>Order_type column added successfully.';
} else {
    echo '<br>Error: ' . $conn->error;
}

$conn->close();
?>
