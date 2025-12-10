<?php
include "config.php";

header('Content-Type: application/json');

// Create diagnosis_history table if not exists
$createTableSql = "CREATE TABLE IF NOT EXISTS diagnosis_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    selected_symptoms TEXT,
    condition_name VARCHAR(255),
    confidence INT,
    severity VARCHAR(50),
    recommendation TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!mysqli_query($conn, $createTableSql)) {
    echo json_encode(['error' => 'Failed to create table: ' . mysqli_error($conn)]);
    exit;
}

// Get all diagnosis history ordered by newest first
$sql = "SELECT * FROM diagnosis_history ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

if ($result) {
    $history = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $history[] = $row;
    }
    echo json_encode(['success' => true, 'history' => $history]);
} else {
    echo json_encode(['error' => 'Failed to fetch diagnosis history: ' . mysqli_error($conn)]);
}
?>
