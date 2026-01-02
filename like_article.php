<?php
session_start();
header('Content-Type: application/json');


require 'db_connection.php';

$reader = trim($_POST['readername'] ?? '');
$article = trim($_POST['articlename'] ?? '');

if (!$reader || !$article) {
    echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    exit;
}

 


// Prevent duplicate like
$check = $conn->prepare("SELECT 1 FROM likes WHERE articlename=? AND readername=?");
$check->bind_param("ss", $article, $reader);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(['status' => 'exists', 'message' => 'Already liked']);
    exit;
}





// Insert into likes
$stmt = $conn->prepare("INSERT INTO likes (articlename, readername) VALUES (?, ?)");
$stmt->bind_param("ss", $article, $reader);
$stmt->execute();



// Insert into temporarylikes
$tmp = $conn->prepare("INSERT INTO temporarylikes (articlename, readername) VALUES (?, ?)");
$tmp->bind_param("ss", $article, $reader);
$tmp->execute();

echo json_encode(['status' => 'success', 'message' => 'Like recorded']);