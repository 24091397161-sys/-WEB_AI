<?php
include "config.php";

echo "Checking diagnosis_history table...<br>";

// Check if table exists
$result = mysqli_query($conn, "SHOW TABLES LIKE 'diagnosis_history'");
if (mysqli_num_rows($result) > 0) {
    echo "Table 'diagnosis_history' exists.<br>";

    // Get count of records
    $countResult = mysqli_query($conn, "SELECT COUNT(*) as count FROM diagnosis_history");
    $count = mysqli_fetch_assoc($countResult)['count'];
    echo "Number of records: $count<br>";

    if ($count > 0) {
        // Show latest record
        $latestResult = mysqli_query($conn, "SELECT * FROM diagnosis_history ORDER BY id DESC LIMIT 1");
        $row = mysqli_fetch_assoc($latestResult);
        echo "<br>Latest record:<br>";
        echo "ID: " . $row['id'] . "<br>";
        echo "Symptoms: " . $row['selected_symptoms'] . "<br>";
        echo "Condition: " . $row['condition_name'] . "<br>";
        echo "Confidence: " . $row['confidence'] . "%<br>";
        echo "Severity: " . $row['severity'] . "<br>";
        echo "Recommendation: " . $row['recommendation'] . "<br>";
        echo "Created: " . $row['created_at'] . "<br>";
    }
} else {
    echo "Table 'diagnosis_history' does not exist.<br>";
}

mysqli_close($conn);
?>
