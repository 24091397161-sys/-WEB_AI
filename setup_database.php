<?php
// setup_database.php - Script to create database and tables

$host = "localhost";
$user = "root";
$pass = "";

// Connect without database first
$conn = mysqli_connect($host, $user, $pass);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "Connected to MySQL successfully.<br>";

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS diagnotech";
if (mysqli_query($conn, $sql)) {
    echo "Database 'diagnotech' created successfully or already exists.<br>";
} else {
    echo "Error creating database: " . mysqli_error($conn) . "<br>";
}

// Select the database
mysqli_select_db($conn, "diagnotech");

// Create symptoms table
$symptoms_sql = "CREATE TABLE IF NOT EXISTS symptoms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT
)";

if (mysqli_query($conn, $symptoms_sql)) {
    echo "Table 'symptoms' created successfully.<br>";
} else {
    echo "Error creating symptoms table: " . mysqli_error($conn) . "<br>";
}

// Create conditions table
$conditions_sql = "CREATE TABLE IF NOT EXISTS conditions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT
)";

if (mysqli_query($conn, $conditions_sql)) {
    echo "Table 'conditions' created successfully.<br>";
} else {
    echo "Error creating conditions table: " . mysqli_error($conn) . "<br>";
}

// Create questions table
$questions_sql = "CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    condition_id INT,
    question TEXT NOT NULL,
    positive_weight FLOAT DEFAULT 0.5,
    negative_weight FLOAT DEFAULT 0.5,
    FOREIGN KEY (condition_id) REFERENCES conditions(id)
)";

if (mysqli_query($conn, $questions_sql)) {
    echo "Table 'questions' created successfully.<br>";
} else {
    echo "Error creating questions table: " . mysqli_error($conn) . "<br>";
}

// Create forward_rules table
$forward_rules_sql = "CREATE TABLE IF NOT EXISTS forward_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    symptom_key VARCHAR(500) NOT NULL,
    condition_name VARCHAR(255) NOT NULL
)";

if (mysqli_query($conn, $forward_rules_sql)) {
    echo "Table 'forward_rules' created successfully.<br>";
} else {
    echo "Error creating forward_rules table: " . mysqli_error($conn) . "<br>";
}

// Create recommendations table
$recommendations_sql = "CREATE TABLE IF NOT EXISTS recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    condition_name VARCHAR(255) NOT NULL,
    recommendation TEXT NOT NULL
)";

if (mysqli_query($conn, $recommendations_sql)) {
    echo "Table 'recommendations' created successfully.<br>";
} else {
    echo "Error creating recommendations table: " . mysqli_error($conn) . "<br>";
}

// Create diagnosis_history table (for saving diagnosis results)
$diagnosis_history_sql = "CREATE TABLE IF NOT EXISTS diagnosis_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    selected_symptoms TEXT,
    condition_name VARCHAR(255),
    confidence INT,
    severity VARCHAR(50),
    recommendation TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $diagnosis_history_sql)) {
    echo "Table 'diagnosis_history' created successfully.<br>";
} else {
    echo "Error creating diagnosis_history table: " . mysqli_error($conn) . "<br>";
}

echo "<br>Database setup completed! You can now use the diagnosis system.";

mysqli_close($conn);
?>
