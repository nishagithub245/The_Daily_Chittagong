<?php
session_start();
include 'db_connection.php';





?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>The Daily Chittagong</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>



</head>
<body>

<header>The Daily Chittagong</header>

<div class="container">

    <div class="reader-input">
    <input type="text" id="readername"placeholder="Enter your name">
       
    </div>

    <?php 
    
        $articles = ['A', 'B', 'C'];
    foreach ($articles as $art) {
    $countResult = $conn->query("SELECT totallikes FROM totallikes WHERE articlename='$art'");
    $count = $countResult->fetch_assoc()['totallikes'] ?? 0;
        echo "
        <div class='article'>
            <h2>Article $art</h2>
            <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit...</p>
            <div class='like-section'>
                <button class='like-btn' data-article='$art'>Like</button>
                <span class='like-count' id='like-count-$art'>$count Likes</span>
            </div>
        </div>
        ";
    }

    ?>

    
</div>

<footer>&copy; 2026 The Daily Chittagong</footer>


 <script src="script.js"></script>
</body>
</html>
