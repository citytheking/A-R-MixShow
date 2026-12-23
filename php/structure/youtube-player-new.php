<div id = "videos-playlist" class="playlist-section">
    <div id="video-list" class="playlist">
        <!-- Video items will be dynamically loaded here -->
    </div>
    <div id="video-error" style="color: red; display: none;"></div>
</div>
<script src="https://www.youtube.com/iframe_api"></script>
<script>
var videos = [];
var videosLoadState = 'loading';
var ytPlayerReady = false;
var pendingYouTubePostId = null;
function onYouTubeIframeAPIReady() {
    var playerHeight = '225';
    var playerWidth = '400';
    // This will be called by the YouTube API
    window.ytPlayer = new YT.Player('video-screen', {
        videoId: '',
        playerVars: { 
            playsinline: 1 
        },
        events: {
            'onReady': function(event) {
                ytPlayerReady = true;
                var queuedPostId = pendingYouTubePostId;
                pendingYouTubePostId = null;
                if (queuedPostId !== null && typeof currentSong !== 'undefined' && currentSong &&
                    String(currentSong.postid) === queuedPostId) {
                    playCurrentSong(true);
                }
            },
            'onStateChange': function(event) {
                if (typeof currentSong === 'undefined' || !currentSong || currentSong.type !== 'youtube') return;
                if(event.data === 1) {
                    isProcessing = false;
                    stopOtherPlayers("youtube");
                    //commentFooter();
                    $('#main-comment-button').hide();
                    //loadComments(currentSong.postid);
                    playpause('pause');
                }
                if(event.data === 0) {
                    isProcessing = false;
                    playpause('play');
                    if(typeof nextSong === 'function') nextSong();
                }
                if(event.data === 2) {
                    isProcessing = false;
                    playpause('play');
                }
                if(event.data === 3) {
                    //buffering
                    isProcessing = true;
                }
                if(event.data === -1 || event.data === 5) {
                    isProcessing = false;
                    playpause('play');
                }
            },
            'onError': function() {
                if (typeof currentSong === 'undefined' || !currentSong || currentSong.type !== 'youtube') return;
                isProcessing = false;
                playpause('play');
            }
        }
    });
}

function loadVideosToGlobal(callback) {
    $.ajax({
        url: 'php/functions/radio-loadvideos.php',
        method: 'POST',
        dataType: 'json',
        beforeSend: function() {
            $('#video-list').html('Loading videos...');
        },
        success: function(response) {
            if (!Array.isArray(response)) {
                videos = [];
                videosLoadState = 'error';
                $('#video-list').empty();
                $('#video-error').text('Unable to load videos.').show();
                $(document).trigger('videosLoadFailed');
                if (typeof callback === 'function') callback(videos);
                return;
            }
            videos = response;
            videosLoadState = 'loaded';
            $('#video-list').html('');
            if (!videos || videos.length === 0) {
                $('#video-error').text('No videos found.').show();
            } else {
                $('#video-error').hide();
                $('#videos-playlist-container').show();
            }
            videos.forEach(v => {
                var thisvideoId = v.id;
                var thisvideotitle = v.title;
                var thisvideoartist = v.artist;
                var thisvideoyoutubeid = v.youtube_id;
                var thisvideopostid = v.postid;
                var thisvideothumbnail = 'https://img.youtube.com/vi/' + encodeURIComponent(thisvideoyoutubeid) + '/hqdefault.jpg';
                var thisvideothumbnailid = 'video-thumb-' + thisvideoId;
                var attrs = {'data-id': thisvideoId, 'data-postid': thisvideopostid};
                var $thumbnail = $(PublicSafety.image(thisvideothumbnail, thisvideotitle, 'song-item-art')).attr(attrs).attr('id', thisvideothumbnailid);
                var $item = $('<div class="song-item"></div>').attr(attrs).append($thumbnail);
                $item.append($('<div class="song-item-title"></div>').attr(attrs).text(thisvideoartist + ' - ' + thisvideotitle));
                $('#video-list').append($item);

                $.ajax({
                    url: 'https://www.youtube.com/oembed',
                    method: 'GET',
                    dataType: 'json',
                    data: {
                        url: 'https://www.youtube.com/watch?v=' + thisvideoyoutubeid,
                        format: 'json'
                    },
                    success: function(ytData) {
                        if (ytData && PublicSafety.safeUrl(ytData.thumbnail_url)) {
                            $thumbnail.attr('src', PublicSafety.safeUrl(ytData.thumbnail_url));
                        }
                    }
                });
            });
            $(document).trigger('videosLoaded');
            if (typeof callback === 'function') callback(videos);
        },
        error: function() {
            videos = [];
            videosLoadState = 'error';
            $('#video-list').empty();
            $('#video-error').text('Unable to load videos.').show();
            $(document).trigger('videosLoadFailed');
            if (typeof callback === 'function') callback(videos);
        }
    });
    /*
    if(urlParams.has('s') && urlParams.has('t') && urlParams.get('t') === 'videos'){
        var skipTo = urlParams.get('s');
        for(var v=0;v<videos.length;v++){
            if(videos[v].id == skipTo){
                currentSong = videos[v];
                break;
            }
        }
        showVideos();
        isProcessing = true;
        //commentFooter();
        $('#main-comment-button').hide();
        //loadComments(currentSong.postid);
        //alert(videos[0].youtube_id);
        //window.ytPlayer.loadVideoById(currentSong.youtube_id);
        resetPlayerControls();
        $('#play-btn').click(function(){
            playCurrentSong(anyway);
        });
        //playpause('pause');
    }*/
}


// Optionally, call loadVideosToGlobal() on page load
loadVideosToGlobal();
</script>