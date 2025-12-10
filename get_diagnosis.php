<?php
// get_diagnosis.php
header('Content-Type: application/json');
include "config.php";

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['error' => 'No input']); exit;
}

$selectedSymptoms = isset($input['selectedSymptoms']) ? $input['selectedSymptoms'] : [];
$answers = isset($input['answers']) ? $input['answers'] : []; // associative: condition => [true,false,...]

// 1) Determine candidate conditions using forward_rules
// Build symptom_key candidate matches: try exact sorted key first
$sortedKey = implode(',', $selectedSymptoms);
$sortedKeyArr = $selectedSymptoms;
sort($sortedKeyArr);
$exactKey = implode(',', $sortedKeyArr);

// try exact match
$sql = "SELECT condition_name FROM forward_rules WHERE symptom_key = '". mysqli_real_escape_string($conn, $exactKey) ."'";
$res = mysqli_query($conn, $sql);
$candidates = [];
while ($r = mysqli_fetch_assoc($res)) $candidates[] = $r['condition_name'];

// if none, fallback: get all rules and pick one with partial match (prefer longest key)
if (count($candidates) === 0) {
    $allSql = "SELECT symptom_key, condition_name FROM forward_rules";
    $allRes = mysqli_query($conn, $allSql);
    $grouped = [];
    while ($r = mysqli_fetch_assoc($allRes)) {
        $k = $r['symptom_key'];
        if (!isset($grouped[$k])) $grouped[$k] = [];
        $grouped[$k][] = $r['condition_name'];
    }
    // sort keys by length desc
    uksort($grouped, function($a, $b){
        return count(explode(',', $b)) - count(explode(',', $a));
    });
    foreach ($grouped as $k => $conds) {
        $parts = explode(',', $k);
        foreach ($parts as $p) {
            if (in_array($p, $selectedSymptoms)) {
                $candidates = array_merge($candidates, $conds);
                break 2;
            }
        }
    }
}
$candidates = array_values(array_unique($candidates));
if (count($candidates) === 0) {
    // fallback: use all conditions
    $csql = "SELECT name FROM conditions";
    $cres = mysqli_query($conn, $csql);
    while ($r = mysqli_fetch_assoc($cres)) $candidates[] = $r['name'];
}

// 2) For each candidate, fetch questions weights from DB
function getQuestionsFor($conn, $conditionName) {
    $qsql = "SELECT question, positive_weight, negative_weight FROM questions q JOIN conditions c ON q.condition_id = c.id WHERE c.name = '".mysqli_real_escape_string($conn, $conditionName)."' ORDER BY q.id ASC";
    $qres = mysqli_query($conn, $qsql);
    $qs = [];
    while ($qr = mysqli_fetch_assoc($qres)) $qs[] = $qr;
    return $qs;
}

// 3) Calculate confidence per candidate using provided answers (if present), otherwise assume neutral (false)
$highestConfidence = 0;
$bestCondition = null;
foreach ($candidates as $cond) {
    $qs = getQuestionsFor($conn, $cond);
    $conf = 0.5;
    $ansList = isset($answers[$cond]) ? $answers[$cond] : []; // array of booleans
    foreach ($qs as $idx => $q) {
        $a = isset($ansList[$idx]) ? $ansList[$idx] : false;
        $conf += $a ? floatval($q['positive_weight']) : floatval($q['negative_weight']);
    }
    $conf = ($conf / (1 + count($qs))) * 100;
    if ($conf > $highestConfidence) {
        $highestConfidence = $conf;
        $bestCondition = $cond;
    }
}

// 4) Get recommendation for bestCondition
$rec = '';
if ($bestCondition) {
    $rsql = "SELECT recommendation FROM recommendations WHERE condition_name = '".mysqli_real_escape_string($conn, $bestCondition)."' LIMIT 1";
    $rres = mysqli_query($conn, $rsql);
    if ($rres && mysqli_num_rows($rres) > 0) {
        $rrow = mysqli_fetch_assoc($rres);
        $rec = $rrow['recommendation'];
    } else {
        $rec = 'Konsultasikan teknisi profesional.';
    }
}

$severity = $highestConfidence > 80 ? 'Tinggi' : ($highestConfidence > 50 ? 'Sedang' : 'Rendah');

echo json_encode([
    'condition' => $bestCondition,
    'confidence' => round($highestConfidence),
    'severity' => $severity,
    'recommendation' => $rec,
    'candidates' => $candidates
]);
?>
