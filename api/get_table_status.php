<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

header('Content-Type: application/json');

try {
    $stmt = $conn->prepare("SELECT table_number, status FROM tables ORDER BY CAST(table_number AS UNSIGNED)");
    $stmt->execute();
    $result = $stmt->get_result();

    $tables = [];
    while ($table = $result->fetch_assoc()) {
        $tables[] = $table;
    }

    echo json_encode($tables);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch table status']);
}
?>