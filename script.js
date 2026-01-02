$(document).ready(function() {
    $('.like-btn').click(function() {
        let readername = $('#readername').val().trim();
        if (!readername) {
            alert("Please enter your name first!");
            return;
        }

        let articlename = $(this).data('article');
        // let button = $(this);

        $.post('likeupdater.php', {
            readername: readername, 
            articlename: articlename
        }, function(response) {
            if(response.status === 'success') {
                $('#like-count-' + articlename).text(response.likes + ' Likes');
            } else {
                alert("Error: " + response.message);
            }
        }, 'json');
    });
});