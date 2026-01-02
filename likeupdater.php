<?php
header('Content-Type: application/json');
require 'db_connection.php';

$reader = trim($_POST['readername'] ?? '');
$article = trim($_POST['articlename'] ?? '');

if (!$reader || !$article) {
    echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    exit;
}

// Check duplicate like
$check = $conn->prepare("SELECT 1 FROM likes WHERE articlename=? AND readername=?");
$check->bind_param("ss", $article, $reader);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(['status' => 'exists', 'message' => 'You already liked this article']);
    exit;
}

// Insert into likes
$insert = $conn->prepare("INSERT INTO likes (articlename, readername) VALUES (?, ?)");
$insert->bind_param("ss", $article, $reader);
$insert->execute();

// Insert into temporarylikes
$tmp = $conn->prepare("INSERT INTO temporarylikes (articlename, readername) VALUES (?, ?)");
$tmp->bind_param("ss", $article, $reader);
$tmp->execute();

/* -----------------------
   CALCULATE TOTAL LIKES
------------------------*/

// permanent likes
$q1 = $conn->prepare("SELECT totallikes FROM totallikes WHERE articlename=?");
$q1->bind_param("s", $article);
$q1->execute();
$r1 = $q1->get_result();
$baseLikes = ($r1->num_rows > 0) ? $r1->fetch_assoc()['totallikes'] : 0;

// temporary likes
$q2 = $conn->prepare("SELECT COUNT(*) AS tempcount FROM temporarylikes WHERE articlename=?");
$q2->bind_param("s", $article);
$q2->execute();
$r2 = $q2->get_result();
$tempLikes = $r2->fetch_assoc()['tempcount'];

$totalLikes = $baseLikes + $tempLikes;

echo json_encode([
    'status' => 'success',
    'likes' => $totalLikes
]);
