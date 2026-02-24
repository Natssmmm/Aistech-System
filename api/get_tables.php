<?php
header('Content-Type: application/json');
include '../includes/connection.php';

    $stmt = $conn->prepare("SELECT id, table_number, status, capacity FROM tables ORDER BY CAST(table_number AS UNSIGNED)");
$stmt->execute();
$result = $stmt->get_result();

$tables = [];
while ($row = $result->fetch_assoc()) {
    $tables[] = $row;
}

echo json_encode($tables);

$stmt->close();
$conn->close();
?>
