$(document).ready(function(){

    $('.like-btn').click(function(){
        let readername = $('#readername').val().trim();
        if(!readername){

            alert("Enter your name first!"); 
            return; 

        } 

            

        let articlename = $(this).data('article');

        $.ajax({
            url: 'like_article.php',
            type: 'POST',
            dataType: 'json',
            data: {readername: readername, articlename: articlename},
            success: function(resp){
                if(resp.status==='success'){
                    $('#like-count-'+articlename).text(resp.likes+' Likes');
                    alert(resp.message);
                } else { alert(resp.message); }
            },
            error:function(){ alert('Server error'); 

            }
        });
    });



    // View reader history
    let historyTimer = null;

$('#readername').on('keyup', function () {

    clearTimeout(historyTimer);

    let readername = $(this).val().trim();
    if (!readername) {
        $('#like-history').html('');
        return;
    }

    historyTimer = setTimeout(function () {

        $.post('read_history.php', { readername: readername }, function (response) {

            if (response.status !== 'success' || response.history.length === 0) {
                $('#like-history').html('<p>No like history found.</p>');
                return;
            }

            let html = '<h3>Like History</h3><ul>';

            response.history.forEach(item => {
                html += `<li>
                    Article ${item.articlename}
                    — liked on ${item.liketime}
                </li>`;
            });

            html += '</ul>';

            $('#like-history').html(html);

        }, 'json');

    }, 400); 
});

});



