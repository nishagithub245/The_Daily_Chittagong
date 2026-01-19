<?php
header('Content-Type: application/json');
require 'db_connection.php';

$reader = trim($_POST['readername'] ?? '');
$article = trim($_POST['articlename'] ?? '');

if(!$reader || !$article){
    echo json_encode(['status'=>'error','message'=>'Missing data']);
    exit;
}

// Start transaction
$conn->begin_transaction();

try {
    // Prevent duplicate like
    $check = $conn->prepare("SELECT 1 FROM likes WHERE readername=? AND articlename=?");
    $check->bind_param("ss",$reader,$article);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows>0){
        $conn->rollback();
        echo json_encode(['status'=>'exists','message'=>'You already liked this article']);
        exit;
    }

    // Insert into likes table
    $stmt = $conn->prepare("INSERT INTO likes (readername, articlename, liketime) VALUES (?,?,NOW())");
    $stmt->bind_param("ss",$reader,$article);
    if(!$stmt->execute()){
        throw new Exception("Failed to insert into likes: " . $conn->error);
    }
    $likeId = $conn->insert_id;

    // Insert into temporarylikes table
    $tmp = $conn->prepare("INSERT INTO temporarylikes (readername, articlename, liketime) VALUES (?,?,NOW())");
    $tmp->bind_param("ss",$reader,$article);
    if(!$tmp->execute()){
        throw new Exception("Failed to insert into temporarylikes: " . $conn->error);
    }

    // Calculate live total = totallikes + temporarylikes
    $total = 0;
    
    // Get from totallikes table
    $q1 = $conn->prepare("SELECT totallikes FROM totallikes WHERE articlename=?");
    $q1->bind_param("s",$article);
    $q1->execute();
    $result1 = $q1->get_result();
    
    if($result1->num_rows > 0) {
        $r1 = $result1->fetch_assoc();
        $total += (int)($r1['totallikes'] ?? 0);
    }

    // Get from temporarylikes
    $q2 = $conn->prepare("SELECT COUNT(*) AS t FROM temporarylikes WHERE articlename=?");
    $q2->bind_param("s",$article);
    $q2->execute();
    $r2 = $q2->get_result()->fetch_assoc();
    $total += (int)($r2['t'] ?? 0);

    $conn->commit();

    echo json_encode([
        'status'=>'success',
        'likes'=>$total,
        'likeId'=>$likeId,
        'message'=>'Thanks for liking!'
    ]);

} catch (Exception $e) {
    $conn->rollback();
    error_log("Like handler error: " . $e->getMessage());
    echo json_encode(['status'=>'error','message'=>'Database error occurred']);
}
?>