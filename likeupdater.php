<?php

require 'db_connection.php';

// Add error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Like Updater</title>
    <meta http-equiv='refresh' content='60'>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .success { color: green; padding: 10px; background: #d4ffd4; margin: 5px 0; border-radius: 3px; }
        .error { color: red; padding: 10px; background: #ffd4d4; margin: 5px 0; border-radius: 3px; }
        .info { color: blue; padding: 10px; background: #d4e6ff; margin: 5px 0; border-radius: 3px; }
    </style>
</head>
<body>
    <div class='container'>
        <h2>Like Updater</h2>
        <p>Last run: " . date('Y-m-d H:i:s') . "</p>
        <p>Next update in 60 seconds...</p>
        <hr>";

try {
    /* ---------- STEP 0: Check current state ---------- */
    $checkTemp = $conn->query("SELECT COUNT(*) as cnt FROM temporarylikes");
    $tempCount = $checkTemp->fetch_assoc()['cnt'];
    
    echo "<div class='info'>Found $tempCount temporary likes to process</div>";
    
    if($tempCount == 0) {
        echo "<div class='info'>No temporary likes to process. Waiting for new likes...</div>";
        echo "</div></body></html>";
        exit;
    }
    
    /* ---------- STEP 1: Show what we're going to update ---------- */
    echo "<h3>Temporary Likes to Process:</h3>";
    $tempData = $conn->query("SELECT articlename, COUNT(*) as count FROM temporarylikes GROUP BY articlename");
    while($row = $tempData->fetch_assoc()) {
        echo "<div class='info'>Article '{$row['articlename']}' has {$row['count']} new likes</div>";
    }
    
    // Start transaction
    $conn->begin_transaction();

    /* ---------- STEP 2: Update totallikes table ---------- */
    echo "<h3>Updating Articles in totallikes table:</h3>";
    
    // Using ON DUPLICATE KEY UPDATE - simpler approach
    $updateTotallikes = $conn->query("
        INSERT INTO totallikes (articlename, totallikes, lastupdatetime)
        SELECT articlename, COUNT(*) as count, NOW()
        FROM temporarylikes
        GROUP BY articlename
        ON DUPLICATE KEY UPDATE
        totallikes = totallikes + VALUES(totallikes),
        lastupdatetime = NOW()
    ");
    
    if(!$updateTotallikes) {
        throw new Exception("Failed to update totallikes: " . $conn->error);
    }
    
    $affectedArticles = $conn->affected_rows;
    echo "<div class='success'>✓ Updated $affectedArticles articles in totallikes table</div>";

    /* ---------- STEP 3: Update readerlookup table ---------- */
    echo "<h3>Updating Readers in readerlookup table:</h3>";
    
    // First, get all readers from temporarylikes
    $readersQuery = $conn->query("
        SELECT readername, 
               GROUP_CONCAT(likeid ORDER BY likeid SEPARATOR '~') as ids
        FROM temporarylikes 
        GROUP BY readername
    ");
    
    $readersUpdated = 0;
    
    while($row = $readersQuery->fetch_assoc()) {
        $reader = $conn->real_escape_string($row['readername']);
        $ids = $conn->real_escape_string($row['ids']);
        
        // Check if reader exists
        $checkReader = $conn->query("SELECT readerid, likeidstring FROM readerlookup WHERE readername = '$reader'");
        
        if($checkReader && $checkReader->num_rows > 0) {
            // Reader exists - update
            $readerData = $checkReader->fetch_assoc();
            $existingIds = $readerData['likeidstring'];
            
            if(empty($existingIds)) {
                $newIds = $ids;
            } else {
                $newIds = $existingIds . "~" . $ids;
            }
            
            $updateReader = $conn->query("
                UPDATE readerlookup 
                SET likeidstring = '$newIds', 
                    lastupdatedtime = NOW()  -- NOTE: This is 'lastupdatedtime' not 'lastupdatetime'
                WHERE readername = '$reader'
            ");
        } else {
            // New reader - insert
            $updateReader = $conn->query("
                INSERT INTO readerlookup (readername, likeidstring, lastupdatedtime)
                VALUES ('$reader', '$ids', NOW())
            ");
        }
        
        if($updateReader) {
            $readersUpdated++;
            echo "<div class='success'>✓ Updated reader '$reader'</div>";
        } else {
            echo "<div class='error'>✗ Failed to update reader '$reader': " . $conn->error . "</div>";
        }
    }
    
    echo "<div class='success'>✓ Updated $readersUpdated readers in readerlookup table</div>";

    /* ---------- STEP 4: Clear temporarylikes table ---------- */
    echo "<h3>Clearing Temporary Data:</h3>";
    
    $deleteTemp = $conn->query("DELETE FROM temporarylikes");
    
    if(!$deleteTemp) {
        throw new Exception("Failed to clear temporarylikes: " . $conn->error);
    }
    
    $deletedRows = $conn->affected_rows;
    echo "<div class='success'>✓ Cleared $deletedRows rows from temporarylikes table</div>";

    /* ---------- STEP 5: Commit transaction ---------- */
    $conn->commit();
    
    echo "<hr>";
    echo "<div class='success' style='background:#c3e6cb; padding:15px;'>
            <h3 style='margin-top:0;'>✓ UPDATE COMPLETED SUCCESSFULLY!</h3>
            <p><strong>Summary:</strong></p>
            <p>• Temporary likes processed: $tempCount</p>
            <p>• Articles updated: $affectedArticles</p>
            <p>• Readers updated: $readersUpdated</p>
            <p>• Rows cleared: $deletedRows</p>
            <p>• Completed at: " . date('Y-m-d H:i:s') . "</p>
          </div>";

} catch (Exception $e) {
    // Rollback on error
    if(isset($conn) && method_exists($conn, 'rollback')) {
        $conn->rollback();
    }
    
    echo "<div class='error'>
            <h3>✗ UPDATE FAILED!</h3>
            <p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
            <p><strong>Debug Info:</strong></p>
            <p>• Error No: " . $conn->errno . "</p>
            <p>• Error: " . $conn->error . "</p>
          </div>";
    
    // Show SQL state for debugging
    echo "<div class='info'>
            <p><strong>For debugging, check these column names match:</strong></p>
            <p>1. readerlookup table should have 'lastupdatedtime' (with 'd')</p>
            <p>2. totallikes table should have 'lastupdatetime' (with 't')</p>
            <p>3. Both tables should have 'articlename' column</p>
          </div>";
}

echo "</div></body></html>";
?>