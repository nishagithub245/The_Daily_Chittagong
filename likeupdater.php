<?php
require 'db_connection.php';

$conn->begin_transaction();

/* ---------- STEP 1: Update totallikes per article ---------- */
$articles = $conn->query("
    SELECT articlename, COUNT(*) AS c
    FROM temporarylikes
    GROUP BY articlename
");

while ($row = $articles->fetch_assoc()) {
    $art = $row['articlename'];
    $count = (int)$row['c'];

    $conn->query("
        INSERT INTO totallikes (articlename, totallikes, lastupdatetime)
        VALUES ('$art', $count, NOW())
        ON DUPLICATE KEY UPDATE
            totallikes = totallikes + $count,
            lastupdatetime = NOW()
    ");
}

/* ---------- STEP 2: Update readerlookup (Task G extra) ---------- */
$query = "
    SELECT readername,
           GROUP_CONCAT(likeid ORDER BY likeid SEPARATOR '~') AS ids
    FROM temporarylikes
    GROUP BY readername
";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {

    $reader = $row['readername'];
    $newLikes = $row['ids'];

    $check = $conn->prepare(
        "SELECT likeidstring FROM readerlookup WHERE readername=?"
    );
    $check->bind_param("s", $reader);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $existing = $res->fetch_assoc()['likeidstring'];
        $updated = $existing . "~" . $newLikes;

        $update = $conn->prepare(
            "UPDATE readerlookup
             SET likeidstring=?, lastupdatetime=NOW()
             WHERE readername=?"
        );
        $update->bind_param("ss", $updated, $reader);
        $update->execute();
    } else {
        $insert = $conn->prepare(
            "INSERT INTO readerlookup (readername, likeidstring, lastupdatetime)
             VALUES (?, ?, NOW())"
        );
        $insert->bind_param("ss", $reader, $newLikes);
        $insert->execute();
    }
}

/* ---------- STEP 3: Clear temporarylikes ---------- */
$conn->query("DELETE FROM temporarylikes");

$conn->commit();
