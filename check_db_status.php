<?php
// check_db_status.php - Check if database and tables exist

$host = "localhost";
$user = "root";
$pass = "";

echo "Checking MySQL connection...<br>";

// Connect without database first
$conn = mysqli_connect($host, $user, $pass);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "Connected to MySQL successfully.<br>";

// Check if database exists
$result = mysqli_query($conn, "SHOW DATABASES LIKE 'diagnotech'");
if (mysqli_num_rows($result) > 0) {
    echo "✓ Database 'diagnotech' exists.<br>";

    // Select database
    mysqli_select_db($conn, "diagnotech");

    // Check tables
    $tables = ['symptoms', 'conditions', 'questions', 'forward_rules', 'recommendations', 'diagnosis_history'];
    foreach ($tables as $table) {
        $tableResult = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
        if (mysqli_num_rows($tableResult) > 0) {
            echo "✓ Table '$table' exists.<br>";
        } else {
            echo "✗ Table '$table' does not exist.<br>";
        }
    }

    // Check diagnosis_history records
    $countResult = mysqli_query($conn, "SELECT COUNT(*) as count FROM diagnosis_history");
    $count = mysqli_fetch_assoc($countResult)['count'];
    echo "<br>Total diagnosis records: $count<br>";

    if ($count > 0) {
        echo "<br>All diagnosis records:<br>";
        $allResult = mysqli_query($conn, "SELECT * FROM diagnosis_history ORDER BY id DESC");
        while ($row = mysqli_fetch_assoc($allResult)) {
            echo "ID: {$row['id']} | Symptoms: {$row['selected_symptoms']} | Condition: {$row['condition_name']} | Confidence: {$row['confidence']}% | Created: {$row['created_at']}<br>";
        }
    }

} else {
    echo "✗ Database 'diagnotech' does not exist.<br>";
    echo "Please run setup_database.php first.<br>"; 
}

mysqli_close($conn);
?>
