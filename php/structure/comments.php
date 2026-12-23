<?php // Temporary comment shutdown: keep callers safe without building UI or making requests. ?>
<script>
function loadComments() {}
function resetComments() {}
function commentFooter() {}
</script>
<?php return; // Remove this temporary block when comments are ready to be restored. ?>
<style>
    #comment-footer{
        background: #f5f5f5;
        padding: 1em;
        width: 100%;
        font-size: medium;
        position: fixed;
        bottom: 0;
        z-index: 1000;
    }
    #comment-footer-banner {
        background: #333;
        color: lightgray;
        padding: 1em;
        text-align: center;
    }
    #main-comments-section {
        background:lightgray;
        color: #333;
        padding: 2em;
        max-height: 75vh;
        overflow-y: auto;
        opacity: 0.9;
        border-radius: 4em;
    }
    #comments-container {
        font-size: medium;
        position: fixed;
        top: 5em;
        left: 5%;
        width: 90%;
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 1100;
        padding: 1em;
        border-radius: 2em;
    }
    .comments-section {
        background: gray;
        padding: 1em;
        width: 100%;
        font-size: medium;
    }
    #comments-reply-button{
        width: 3em;
    }
    .comment-edit-button, .comment-delete-button{
        width: 2em;
        border-radius: 1em;
    }

    #comments-close-button {
        color:#333;
        position: absolute;
        top: .25em;
        left: 1em;
        font-size: 24px;
        cursor: pointer;
        z-index: 1201;
    }
    /* or

    #comments-close-button{
        position: fixed;
        top: 3.5em;
        left: 6%;
        font-size: 1.5rem;
        cursor: pointer;
    }
    one of the above
    */
    .profile-link{
        color: rgb(243, 32, 49);
        text-decoration: none;
        cursor: pointer;
    }
    .no-comments {

    }
    .loading-text {

    }
    @media only screen and (max-width: 768px) {
        #main-comment-button{
            width: 10%;
        }
        #main-reply-button{
            width: auto;
        }
    }
</style>
<script>
var commentsforposts = {}; 
var commentsLoaded = {}; // Declare a variable to hold the AJAX request state

function loadComments(postid){
    if (commentsforposts[postid] && commentsforposts[postid][Object.keys(commentsforposts[postid])[0]]['status'] === 'success') {
        // Comments are already loaded, render them immediately
        if(currentSong.postid == postid){
            $('.comments-section[data-postid="' + postid + '"]').html(renderComments(commentsforposts[postid]));
            $('.comments-section[data-postid="' + postid + '"]').append('<button id="main-reply-button" class="comment-reply-button" data-postid="' + postid + '">Leave a Comment</button>');
            $('a.profile-link').off().click(function(e){
                e.preventDefault();
                alert("Loading profile for user: " + $(this).data('user'));
                loadProfile($(this).data('user'), true);
                $('#comments-container').css('display', 'none');
            });
            userButtons(postid);
        }
        //return; // Exit the function since comments are already loaded
    } else if (commentsforposts[postid] && commentsforposts[postid]['status'] === 'loading' ) {
        $('.comments-section[data-postid="' + postid + '"]').html('<p>Still loading comments...</p>');
    } else {
        // Comments are not loaded and no AJAX request is in progress, initiate the AJAX request
        findComments(postid);
    }
}
function findComments(tpi) {
    $.ajax(
        {
            url: 'php/functions/comments-load.php',
            type: 'POST',
            data: JSON.stringify({ postid: tpi }),
            contentType: 'application/json',
            dataType: 'json',
            cache: false,
            success: function(data){
                var thispostid = data[Object.keys(data)[0]].replyto;
                commentsforposts[thispostid] = data; // Store the loaded comments in the variable
                if(currentSong.postid == thispostid){
                    $('.comments-section[data-postid="' + thispostid + '"]').html(renderComments(commentsforposts[thispostid]));
                    $('.comments-section[data-postid="' + thispostid + '"]').append('<button id="main-reply-button" class="comment-reply-button" data-postid="' + thispostid + '">Leave a Comment</button>');
                    if(loggedIn == true){
                        userButtons(thispostid);
                    }
                }   
            },
            error: function(jqXHR, textStatus, errorThrown){
                $('.comments-section[data-postid="' + postid + '"]').html('<p class="no-comments">No Comments?</p>');
                console.error('Error loading comments:', textStatus, errorThrown);
            },
            beforeSend: function() {
                commentsforposts[tpi] = { 'status':'loading' }; 
                $('.comments-section[data-postid="' + tpi + '"]').html('<p class="loading-text">Loading comments...</p>'); // Show loading indicator
            },
            complete: function() {
                // Optionally, you can hide the loading indicator here
            }
        }
    );
}
function escapeCommentHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character];
    });
}
function renderComments(comments) {
    //called by loadComments()
    if (comments[Object.keys(comments)[0]]['status'] == 'empty') {
        return '<p class="no-comments">No comments yet.</p>';
    }
    var commentList = '<div class = "comment-list">';
    for(var c = 0; c < Object.keys(comments).length; c++){
        var comment = comments[Object.keys(comments)[c]];
        var postid = escapeCommentHtml(comment.postid);
        var user = escapeCommentHtml(comment.user);
        commentList += '<div data-postid="' + postid + '" class="comment"><a class="profile-link" data-user="' + user + '"><strong>' + user + '</strong>: </a> ' + escapeCommentHtml(comment.caption) + '<div class="comment-date">' + escapeCommentHtml(comment.date) + '</div></div><button class="comment-reply-button" data-postid="' + postid + '">Reply</button><button class="show-replies-button" data-postid="' + postid + '">Show Replies</button><div class="comments-section" data-postid="' + postid + '"></div>';
    };
    commentList += '</div>';
    return commentList;
    /*
    return comments.map(function(comment) {
        return '<div class="comment"><strong>' + comment['user'] + '</strong>: ' + comment['caption'] + '<div class="comment-date">' + comment['date'] + '</div></div><button class="comment-reply-button" data-postid="' + comment[postid] + '">Reply</button><div class="comment-section" data-postid="' + comment[postid] + '"></div>';
    }).join('');
    */
}
function renderReplies(comments) {
    //called by loadReplies()
    if (comments[Object.keys(comments)[0]]['status'] == 'empty') {
        return '<p class="no-comments">No replies yet.</div><button class="comment-reply-button" data-postid="' + comments['postid'] + '">Leave aComment</button></div></p>';
    }
    var commentList = '<div class = "comment-list">';
    for(var c = 0; c < Object.keys(comments).length; c++){
        var comment = comments[Object.keys(comments)[c]];
        var user = escapeCommentHtml(comment.user);
        commentList += '<div data-postid="' + escapeCommentHtml(comment.postid) + '" class="comment"><a class="profile-link" data-user="' + user + '"><strong>' + user + '</strong>: </a> ' + escapeCommentHtml(comment.caption) + '<div class="comment-date">' + escapeCommentHtml(comment.date) + '</div></div>';
    };
    commentList += '</div>';
    return commentList;
    /*
    return comments.map(function(comment) {
        return '<div class="comment"><strong>' + comment['user'] + '</strong>: ' + comment['caption'] + '<div class="comment-date">' + comment['date'] + '</div></div><button class="comment-reply-button" data-postid="' + comment[postid] + '">Reply</button><div class="comment-section" data-postid="' + comment[postid] + '"></div>';
    }).join('');
    */
}
function userButtons(postid){
    if(loggedIn == true){ 
        var indexes = Object.keys(commentsforposts[postid]);
        for(var ca = 0; ca < indexes.length; ca++){
            if(loggedInUser === commentsforposts[postid][indexes[ca]]['user'] || itpaa >= 1){
                //add edit and delete option
                $("<img>", {
                    src: "images/buttons/edit-button.png",
                    alt: "Edit Comment",
                    class: "comment-edit-button",
                    "data-postid": commentsforposts[postid][indexes[ca]].postid,
                    "data-replyto": commentsforposts[postid][indexes[ca]].replyto
                }).appendTo('.comment[data-postid="' + commentsforposts[postid][indexes[ca]].postid + '"]');
                $("<img>", {
                    src: "images/buttons/delete-button.png",
                    alt: "Delete Comment",
                    class: "comment-delete-button",
                    "data-postid": commentsforposts[postid][indexes[ca]].postid,
                    "data-replyto": commentsforposts[postid][indexes[ca]].replyto
                }).appendTo('.comment[data-postid="' + commentsforposts[postid][indexes[ca]].postid + '"]');
            } 
        } 
    }
}
function commentForm(postid) {
    return '<button class="cancel-reply-button" type="button" data-postid="' + postid + '">x</button><form class="comment-form" onsubmit="event.preventDefault(); submitComment(\'' + postid + '\') ;" method="POST" data-postid="' + postid + '"><label>Comment<textarea name="newcomment" placeholder="Write a comment..." required></textarea></label><input type="hidden" name="thispostid" value="' + postid + '"><input type="hidden" name="username" value="<?php if(isset($_SESSION['profile'])) { echo $_SESSION['profile']['username']; } else { echo "Guest"; } ?>"><button type="submit">&#8679;</button></form>';
}
function loadReplies(postid,showForm){
    $.ajax({
        url: 'php/functions/comments-load.php',
        type: 'POST',
        data: JSON.stringify({ postid: postid }),
        contentType: 'application/json',
        dataType: 'json',
        beforeSend: function() {
            $(`.comments-section[data-postid="${postid}"]`).html('<p class="loading-text">Loading replies...</p>'); // Show loading indicator
        },
        success: function(data){
            if (data[Object.keys(data)[0]]['status'] == 'empty') {
                $('.comments-section[data-postid="' + postid + '"]').html('<p class="no-comments">No replies yet.</p>');
                if(showForm){
                    $('.comments-section[data-postid="' + postid + '"]').append(commentForm(postid));
                }
                return;
            }
            if (data[Object.keys(data)[0]]['status'] == 'error') {
                $('.comments-section[data-postid="' + postid + '"]').html('<p class="no-comments">Error loading replies.</p>');
                return;
            }
            var thispostid = data[Object.keys(data)[0]].replyto;
            commentsforposts[thispostid] = data; // Store the loaded comments in the variable
            $(`.comments-section[data-postid="${postid}"]`).html(renderReplies(data));
            $(`.show-replies-button[data-postid="${postid}"]`).remove();
            if(showForm){
                $('.comments-section[data-postid="' + postid + '"]').append(commentForm(postid));
            }
            if(loggedIn == true){
                userButtons(thispostid);
            }
        },
        error: function(jqXHR, textStatus, errorThrown){
            console.error('Error loading replies:', textStatus, errorThrown);
        }
    });
}

function submitComment(postid) {
    $.ajax({
        url: 'php/functions/comments-submit.php',
        type: 'POST',
        dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify({ username: '<?php if(isset($_SESSION['profile'])) { echo $_SESSION['profile']['username']; } else { echo "Guest"; } ?>', newcomment: $('.comment-form[data-postid="' + postid + '"] textarea[name="newcomment"]').val(), thispostid: postid }),
        success: function(response) {
            var thispostid = response.replyto;
            commentsforposts[thispostid] = null; // Clear cached comments for this post to force reload
            loadComments(thispostid); // Reload comments after successful submission
            $('.comment-form[data-postid="' + thispostid + '"]').remove();
            $('.comment-reply-button[data-postid="' + thispostid + '"]').remove();
        },
        error: function(jqXHR, textStatus, errorThrown) {
            console.error('Error submitting comment:', textStatus, errorThrown);
        }
    });
}
function editComment(postid) {
    $.ajax({
        url: 'php/functions/comments-edit.php',
        type: 'POST',
        dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify({ username: '<?php if(isset($_SESSION['profile'])) { echo $_SESSION['profile']['username']; } else { echo "Guest"; } ?>', editcomment: $('.comment-edit-form[data-postid="' + postid + '"] textarea[name="editcomment"]').val(), replyto: $('.comment-edit-form[data-postid="' + postid + '"] input[name="replyto"]').val() , thispostid: postid }),
        success: function(response) {
            var thispostid = response.replyto;
            commentsforposts[thispostid] = null;
            //commentsLoaded[thispostid] = null; // Clear cached comments for this post to force reload
            loadComments(thispostid); // Reload comments after successful submission
            $('.comment-edit-form[data-postid="' + postid + '"]').remove();
            $('.cancel-comment-edit-button[data-postid="' + postid + '"]').remove();
            $('.comment-edit-button[data-postid="' + postid + '"]').show();
        },
        error: function(jqXHR, textStatus, errorThrown) {
            console.error('Error submitting comment:', textStatus, errorThrown);
        }
    });
}

function commentFooter(){
    var commentsDisplay = $('#comments-container').css('display');
    resetComments();
    $('#comments-container').css('display', commentsDisplay);

    $('body').off('click', '#main-comment-button').on('click', '#main-comment-button', function(e){
        e.preventDefault();
        if($('#comments-container').css('display') == 'none'){
            $('#comments-container').css('display', 'flex');
        } else {
            $('#comments-container').css('display', 'none');
        }
    });
    $('#comments-container').off('click', '.show-replies-button').on('click', '.show-replies-button', function(e){
        e.preventDefault();
        var postid = $(this).data('postid');
        loadReplies(postid);
        $(this).remove();
    });

    $('#comments-container').off('click', '.comment-reply-button').on('click', '.comment-reply-button', function(e){
        e.preventDefault();
        if(loggedIn){
            $(this).hide();
            var postid = $(this).data('postid');
            var commentSection = $('.comments-section[data-postid="' + postid + '"]');
            //$('.comments-section[data-postid="' + postid + '"]').append(commentForm(postid)); // Clear existing comments to prevent duplicates
            if($(this).attr('id') == 'main-reply-button'){
                commentSection.append(commentForm(postid));
            } else {
                loadReplies(postid,true);
            } 
        } else {
            loadReplies($(this).data('postid'));
            alert("Please log in to comment.");
            $('#login-modal').css('display', 'flex');
        }
    });


    $('#comments-container').off('click', '.cancel-reply-button').on('click', '.cancel-reply-button', function(e){
        var postid = $(this).data('postid');
        $('.comment-form[data-postid="' + postid + '"]').remove();
        $('.comment-reply-button[data-postid="' + postid + '"]').show();
        $(this).remove();
    });
    $('#comments-container').off('click', '.cancel-comment-edit-button').on('click', '.cancel-comment-edit-button', function(e){
        var postid = $(this).data('postid');
        $('.comment-edit-form[data-postid="' + postid + '"]').remove();
        $('.comment-edit-button[data-postid="' + postid + '"]').show();
        $(this).remove();
    });

    $('#comments-container').off('click', '.comment-edit-button').on('click', '.comment-edit-button', function(e){
        var postid = $(this).data('postid');
        var replyto = $(this).data('replyto');
        $('.comment[data-postid="' + postid + '"]').append('<button class="cancel-comment-edit-button" type="button" data-postid="' + postid + '">x</button><form class="comment-edit-form" onsubmit="event.preventDefault(); editComment(\'' + postid + '\')" method="POST" data-replyto="' + replyto + '" data-postid="' + postid + '"><label>Edit comment<textarea name="editcomment" required>' + commentsforposts[replyto][postid]['caption'] + '</textarea></label><input type="hidden" name="thispostid" value="' + postid + '"><input type="hidden" name="replyto" value="' + replyto + '"><input type="hidden" name="username" value="<?php if(isset($_SESSION['profile'])) { echo $_SESSION['profile']['username']; } else { echo "Guest"; } ?>"><button type="submit">&#8679;</button></form>');
        //$('.comment-edit-button[data-postid="' + postid + '"]').hide();
        $(this).hide();
    });
    $('#comments-container').off('click', '.comment-delete-button').on('click', '.comment-delete-button', function(e){
        var postid = $(this).data('postid');
        var replyto = $(this).data('replyto');
        if (confirm("Are you sure you want to delete this comment?")) {
            $.ajax({
                url: 'php/functions/comments-delete.php',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ username: '<?php if(isset($_SESSION['profile'])) { echo $_SESSION['profile']['username']; } else { echo "Guest"; } ?>', newcomment: $('.comment-form[data-postid="' + postid + '"] textarea[name="newcomment"]').val(), thispostid: postid }),
                success: function(response) {
                    var thispostid = response.postid;
                    var thisreplyto = response.replyto;
                    $('.comment[data-postid="' + thispostid + '"]').remove();
                    $('.comment-reply-button[data-postid="' + postid + '"]').remove();
                    commentsforposts[thisreplyto] = null; // Clear cached comments for this post to force reload
                    loadComments(thisreplyto); // Reload comments after successful submission

                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('Error deleting comment:', textStatus, errorThrown);
                }
            });
        } else {

        }
    });

}
function resetComments(){
    /*
    $('#comment-footer').remove();
    $("<div>", {
        id: "comment-footer",
    }).appendTo('body');
    
    $("<div>", {
        id: "comments-container"
    }).appendTo('#comment-footer');
    */
    $('#comments-container').remove();
    $("<div>", {
        id: "comments-container"
    }).appendTo('body');

    $('<span class="close-button" id="comments-close-button">&times;</span>').appendTo('#comments-container');
    $('#comments-close-button').off('click').on('click', function(){
        $('#comments-container').css('display', 'none');
    });

    $("<div>", {
        id:"main-comments-section",
        class: "comments-section",
        "data-postid": currentSong.postid
    }).appendTo('#comments-container');

    $("<button>", {
        text: "Leave a Comment",
        class: "comment-reply-button",
        id: "main-reply-button",
        "data-postid": currentSong.postid
    }).appendTo('.comments-section[data-postid="' + currentSong.postid + '"]');
    $('#comments-container').css('display','none');
    //loadComments(currentSong.postid);
    /*
    if (commentsforposts[currentSong.postid]) {
        $('.comments-section[data-postid="' + currentSong.postid + '"]').html(renderComments(commentsforposts[currentSong.postid]));
    } else {
        commentsLoaded[currentSong.postid].done(function(){
            if (commentsforposts[currentSong.postid]) {
                $('.comments-section[data-postid="' + currentSong.postid + '"]').html(renderComments(commentsforposts[currentSong.postid]));
            }
        });
    }
    */
    /*
    $("<div>", {
        id: "comment-footer-banner",
        text: currentSong.name,
    }).appendTo('#comment-footer');
    
    $("<button>", {
        id: "main-comment-button",
        text: "Comment",
        class: "comment-button",
        "data-postid": currentSong.postid
    }).appendTo('#comment-footer-banner');
    */
}
</script>