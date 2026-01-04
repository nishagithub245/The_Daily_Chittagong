<?php
header('Content-Type: application/json');
require 'db_connection.php';

$reader = trim($_POST['readername'] ?? '');
if (!$reader) {
    echo json_encode(['status'=>'error']);
    exit;
}

$history = [];

/* 1. Fetch historical likes via readerlookup */
$stmt = $conn->prepare(
    "SELECT likeidstring FROM readerlookup WHERE readername=?"
);
$stmt->bind_param("s", $reader);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {

    $ids = array_filter(explode('~', $row['likeidstring']));

    if (count($ids) > 0) {

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));

        $sql = "
            SELECT articlename, liketime
            FROM likes
            WHERE likeid IN ($placeholders)
        ";

        $stmt2 = $conn->prepare($sql);
        $stmt2->bind_param($types, ...$ids);
        $stmt2->execute();
        $r = $stmt2->get_result();

        while ($row2 = $r->fetch_assoc()) {
            $history[] = $row2;
        }
    }
}

/* 2. Add recent likes from temporarylikes */
$stmt3 = $conn->prepare(
    "SELECT articlename, liketime
     FROM temporarylikes
     WHERE readername=?"
);
$stmt3->bind_param("s", $reader);
$stmt3->execute();
$r2 = $stmt3->get_result();

while ($row3 = $r2->fetch_assoc()) {
    $history[] = $row3;
}

/* 3. Sort final history */
usort($history, function ($a, $b) {
    return strtotime($b['liketime']) - strtotime($a['liketime']);
});

echo json_encode([
    'status'  => 'success',
    'history' => $history
]);
