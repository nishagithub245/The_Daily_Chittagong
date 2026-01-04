<?php
session_start();
require 'db_connection.php';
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
        <input type="text" id="readername" placeholder="Enter your name">
      
    </div>

    <div id="like-history" style="margin:15px 0;"></div>

    <?php
    $articles = ['A','B','C'];

    foreach($articles as $art) {

        // Get live likes = totallikes + temporarylikes
        $count = 0;
        $stmt = $conn->prepare("SELECT totallikes FROM totallikes WHERE articlename=?");
        $stmt->bind_param("s",$art);
        $stmt->execute();
        $res = $stmt->get_result();
        if($row = $res->fetch_assoc()) $count += (int)$row['totallikes'];

        $stmt2 = $conn->prepare("SELECT COUNT(*) AS t FROM temporarylikes WHERE articlename=?");
        $stmt2->bind_param("s",$art);
        $stmt2->execute();
        $res2 = $stmt2->get_result();
        if($row2 = $res2->fetch_assoc()) $count += (int)$row2['t'];

        echo "
        <div class='article'>
            <h2>Article $art</h2>
            <p><b>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer nec odio. Praesent libero. Sed cursus ante dapibus diam. Nulla facilisi. Suspendisse potenti.</b>


           <br>Sed nisi. Nulla quis sem at nibh elementum imperdiet. Duis sagittis ipsum. Praesent mauris.
           Fusce nec tellus sed augue semper porta. Mauris massa. Vestibulum lacinia arcu eget nulla.
           Class aptent taciti sociosqu ad litora torquent per conubia nostra, per inceptos himenaeos.
           Curabitur sodales ligula in libero. Sed dignissim lacinia nunc. Curabitur tortor. Pellentesque nibh.
           Aenean quam. In scelerisque sem at dolor. Maecenas mattis. Sed convallis tristique sem.

           <br>Proin ut ligula vel nunc egestas porttitor. Morbi lectus risus, iaculis vel, suscipit quis, luctus non, massa.
           Fusce ac turpis quis ligula lacinia aliquet. Mauris ipsum. Nulla metus metus, ullamcorper vel, tincidunt sed, euismod in, nibh.</p>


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
