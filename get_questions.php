<?php
include "config.php";

$condition = $_GET['condition'];

$sql = "SELECT q.question, q.positive_weight, q.negative_weight
        FROM questions q
        JOIN conditions c ON q.condition_id = c.id
        WHERE c.name = '$condition'";

$result = mysqli_query($conn, $sql);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode($data);
?>
