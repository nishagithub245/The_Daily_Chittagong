<?php
header('Content-Type: application/json');
require 'db_connection.php';






$reader = trim($_POST['readername'] ?? '');
$article = trim($_POST['articlename'] ?? '');

if(!$reader || !$article){
    echo json_encode(['status'=>'error','message'=>'Missing data']);
    exit;
}




// Prevent duplicate like
$check = $conn->prepare("SELECT 1 FROM likes WHERE readername=? AND articlename=?");
$check->bind_param("ss",$reader,$article);
$check->execute();
$check->store_result();
if($check->num_rows>0){
    echo json_encode(['status'=>'exists','message'=>'You already liked this article']);
    exit;
}






// Insert into likes
$stmt = $conn->prepare("INSERT INTO likes (readername, articlename, liketime) VALUES (?,?,NOW())");
$stmt->bind_param("ss",$reader,$article);
$stmt->execute();




// Insert into temporarylikes
$tmp = $conn->prepare("INSERT INTO temporarylikes (readername, articlename, liketime) VALUES (?,?,NOW())");
$tmp->bind_param("ss",$reader,$article);
$tmp->execute();




// Calculate live total = totallikes + temporarylikes
$total = 0;
$q1 = $conn->prepare("SELECT totallikes FROM totallikes WHERE articlename=?");
$q1->bind_param("s",$article);
$q1->execute();
$r1 = $q1->get_result()->fetch_assoc();
$total += (int)($r1['totallikes'] ?? 0);

$q2 = $conn->prepare("SELECT COUNT(*) AS t FROM temporarylikes WHERE articlename=?");
$q2->bind_param("s",$article);
$q2->execute();
$r2 = $q2->get_result()->fetch_assoc();
$total += (int)$r2['t'];

echo json_encode(['status'=>'success','likes'=>$total,'message'=>'Thanks for liking!']);
