<style>
    #remove-from-favorites-button {
        width: 3em;
        display: none;
        cursor: pointer;
    }
    #add-to-favorites-button {
        width: 3em;
        display: none;
        filter: grayscale(100%);
        cursor: pointer;
    }
</style>
<script>
    var userFavorites = [];
    <?php
        if(isset($_SESSION['favorites']) && is_array($_SESSION['favorites'])){
            $favorites = $_SESSION['favorites'];
            echo "var userFavorites = " . json_encode($favorites, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) . ";";
        } else {
            echo "var userFavorites = [];";
        }
    ?>
    function showFavoritesMessage() {
        var $songInfo = $('.song-info');
        if (!$songInfo.length) return;

        if (!$songInfo.css('position') || $songInfo.css('position') === 'static') {
            $songInfo.css('position', 'relative');
        }

        var $message = $('#favorites-message');
        if (!$message.length) {
            $message = $('<div id="favorites-message">Added to favorites</div>');
            $songInfo.append($message);
        }

        var $targetButton = $('#remove-from-favorites-button:visible');
        if (!$targetButton.length) {
            $targetButton = $('#add-to-favorites-button:visible');
        }
        if (!$targetButton.length) {
            $targetButton = $('#add-to-favorites-button, #remove-from-favorites-button').first();
        }

        $message.css({
            position: 'absolute',
            display: 'block',
            whiteSpace: 'nowrap',
            zIndex: 20
        });

        if ($targetButton.length) {
            var buttonPos = $targetButton.position();
            var left = buttonPos.left + ($targetButton.outerWidth() / 2) - ($message.outerWidth() / 2);
            var top = buttonPos.top - $message.outerHeight() - 16;
            $message.css({ left: left + 'px', top: top + 'px' });
        }

        clearTimeout(window.favoritesMessageTimer);
        window.favoritesMessageTimer = setTimeout(function() {
            $message.hide();
        }, 4000);
    }
    function checkFavorites() {
        if(!loggedIn){
            $('#add-to-favorites-button').css('display', 'inline-block');
            $('#remove-from-favorites-button').css('display', 'none');
            return;
        }
        var pid = currentSong.postid;
        var isFavorite = userFavorites.some(function(fav) {
            return fav.postid == pid && fav.type == whatsPlaying;
        });
        if(isFavorite){
            $('#add-to-favorites-button').css('display', 'none');
            $('#remove-from-favorites-button').css('display', 'inline-block');
        } else {
            $('#add-to-favorites-button').css('display', 'inline-block');
            $('#remove-from-favorites-button').css('display', 'none');
        }
    }

    function addToFavorites() {
        //alert('Add to favorites clicked for postid: ' + currentSong.postid);
        if(!loggedIn){
            alert('Please log in to add to favorites.');
            $('#login-modal').show();
            return;
        }
        var pid = currentSong.postid;
        $.ajax({
            url: 'php/functions/favorites-add.php',
            method: 'POST',
            dataType: 'json',
            data: { postid: pid, user: loggedInUser, type: whatsPlaying },
            beforeSend: function() {
                $('.add-to-favorites-button').css('display', 'none');
                $('.remove-from-favorites-button').css('display', 'inline-block');
            },
            success: function(r) {
                if(typeof r === 'object'){
                    var response = r;
                } else {
                    var response = JSON.parse(r);
                }
                if(response.status === 'success'){
                    resetFavoritesButtons();
                    $('#favorites-message').text('Added to favorites');
                    showFavoritesMessage();
                } else {
                    $('.remove-from-favorites-button').css('display', 'none');
                    $('.add-to-favorites-button').css('display', 'inline-block');
                    $('#favorites-message').text('Error adding to favorites: ' + response.message);
                    showFavoritesMessage();
                }
            },
            error: function(response) {
                $('#favorites-message').text('An error occurred while adding to favorites:' + response.message);
                showFavoritesMessage();
                $('.remove-from-favorites-button').css('display', 'none');
                $('.add-to-favorites-button').css('display', 'inline-block');
            }
        });
    }
    function removeFromFavorites() {
        $.ajax({
            url: 'php/functions/favorites-delete.php',
            method: 'POST',
            dataType: 'json',
            data: { postid: currentSong.postid, user: loggedInUser },
            beforeSend: function() {
                $('.remove-from-favorites-button').css('display', 'none');
                $('.add-to-favorites-button').css('display', 'inline-block');
            },
            success: function(r) {
                if(typeof r === 'object'){
                    var response = r;
                } else {
                    var response = JSON.parse(r);
                }
                if(response.status === 'success'){
                    $('#favorites-message').text('Removed from favorites');
                    showFavoritesMessage();
                    if(currentSong.postid === pid){
                        $('.add-to-favorites-button').css('display', 'inline-block');
                        $('.remove-from-favorites-button').css('display', 'none');
                    }
                } else {
                    $('#favorites-message').text('Error removing from favorites: ' + response.message);
                    showFavoritesMessage();
                    $('.add-to-favorites-button').css('display', 'none');
                    $('.remove-from-favorites-button').css('display', 'inline-block');
                }
            },
            error: function(response) {
                $('#favorites-message').text('An error occurred while removing from favorites:' + response.message);
                showFavoritesMessage();
                $('.add-to-favorites-button').css('display', 'none');
                $('.remove-from-favorites-button').css('display', 'inline-block');
            }
        });
    }
    function resetFavoritesButtons() {
        $("#add-to-favorites-button").off().click(function() {
            addToFavorites();
        });
        $("#remove-from-favorites-button").off().click(function() {
            removeFromFavorites();
        });
    }
    $(document).ready(function() {
        if(loggedIn){
            $.ajax({
                url: 'php/functions/favorites-load.php',
                method: 'POST',
                dataType: 'json',
                data: { username: loggedInUser },
                success: function(r) {
                    if(typeof r === 'object'){
                        var response = r;
                    } else {
                        var response = JSON.parse(r);
                    }
                    if(response.status === 'success'){
                        userFavorites = response.favorites;
                    } else {
                        userFavorites = [];
                    }
                    resetFavoritesButtons();
                },
                error: function(r) {
                    console.error('Error loading favorites:', r);
                    userFavorites = [];
                    resetFavoritesButtons();
                }
            });
        } else {
            userFavorites = [];
        }
        resetFavoritesButtons();
    });

</script>