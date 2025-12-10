<?php
include "config.php";

$symptoms = isset($_GET['symptoms']) ? $_GET['symptoms'] : '';

if ($symptoms === 'all') {
    $sql = "SELECT symptom_key, condition_name FROM forward_rules";
} else {
    $sql = "SELECT symptom_key, condition_name FROM forward_rules WHERE symptom_key = '" . mysqli_real_escape_string($conn, $symptoms) . "'";
}

$result = mysqli_query($conn, $sql);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode($data);
?>
