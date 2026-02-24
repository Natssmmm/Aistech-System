<?php
// Database connection configuration
$servername = "localhost";
$username = "root"; // Default XAMPP username
$password = ""; // Default XAMPP password (empty)
$dbname = "ferrys_restobar";

// Try to connect directly to the database
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // If database doesn't exist, try to create it
    if ($conn->connect_error == "Unknown database '$dbname'") {
        $conn_temp = new mysqli($servername, $username, $password);
        if ($conn_temp->connect_error) {
            die("Connection failed: " . $conn_temp->connect_error);
        }

        $sql = "CREATE DATABASE IF NOT EXISTS $dbname";
        if ($conn_temp->query($sql) === TRUE) {
            $conn_temp->close();
            // Now connect to the newly created database
            $conn = new mysqli($servername, $username, $password, $dbname);
            if ($conn->connect_error) {
                die("Connection failed after creating database: " . $conn->connect_error);
            }
        } else {
            die("Error creating database: " . $conn_temp->error);
        }
    } else {
        die("Connection failed: " . $conn->connect_error);
    }
}

// Create tables if they don't exist
$tables_sql = file_get_contents(__DIR__ . '/../schema.sql');
if ($tables_sql !== false) {
    $statements = array_filter(array_map('trim', explode(';', $tables_sql)));
    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            if ($conn->query($statement) === FALSE) {
                // Log error but don't die - some statements might fail if tables already exist
                error_log("Table creation failed: " . $conn->error . " for statement: " . substr($statement, 0, 100));
            }
        }
    }
}

// Set charset to utf8
$conn->set_charset("utf8");
?>
