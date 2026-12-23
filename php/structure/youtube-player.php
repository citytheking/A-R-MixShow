<div id = "videos-playlist" class="playlist-section">
    <div id="video-list" class="playlist">
        <!-- Video items will be dynamically loaded here -->
    </div>
    <div id="video-error" style="color: red; display: none;"></div>
</div>
<script src="https://www.youtube.com/iframe_api"></script>
<script>
var videos = [];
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

            },
            'onStateChange': function(event) {
                //alert('Player state changed: ' + event.data);
                if(event.data === 1) {
                    isProcessing = false;
                    stopOtherPlayers("youtube");
                    //commentFooter();
                    $('#main-comment-button').hide();
                    //loadComments(currentSong.postid);
                    playpause('pause');
                }
                if(event.data === 0) {
                    if(typeof nextSong === 'function') nextSong();
                }
                if(event.data === 2) {
                    //pause
                    playpause('play');
                }
                if(event.data === 3) {
                    //buffering
                    isProcessing = true;
                }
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
            videos = response;

            $('#video-playlist-list').html('');
            videos.forEach(v => {
                var thisvideoId = v.id;
                var thisvideotitle = v.title;
                var thisvideoartist = v.artist;
                var thisvideopostid = v.postid;
                $('#video-playlist-list').append(`
                    <div class="song-item" data-id="${thisvideoId}" data-postid="${thisvideopostid}">
                        <span id="video-artist">${thisvideoartist}</span> - <span id="video-title">${thisvideotitle}</span>
                    </div>
                `);
            });
            videos.forEach(v => {
                var thisvideoId = v.id;
                var thisvideotitle = v.title;
                var thisvideoartist = v.artist;
                var thisvideoyoutubeid = v.youtube_id;
                var thisvideopostid = v.postid;
                var thisvideothumbnail = 'https://img.youtube.com/vi/' + encodeURIComponent(thisvideoyoutubeid) + '/hqdefault.jpg';
                var thisvideothumbnailid = 'video-thumb-' + thisvideoId;
                $('#video-list').append(`
                    <div class="song-item" data-id="${thisvideoId}" data-postid="${thisvideopostid}">
                        <span id="video-artist">${thisvideoartist}</span> - <span id="video-title">${thisvideotitle}</span>
                    </div>
                    <div class="song-item" data-id="${thisvideoId}" data-postid="${thisvideopostid}">
                    <img id="${thisvideothumbnailid}" class="song-item-art" data-id="${thisvideoId}" data-postid="${thisvideopostid}" src="${thisvideothumbnail}" alt="${thisvideotitle}">
                    <div class="song-item-title" data-id="${thisvideoId}" data-postid="${thisvideopostid}">${thisvideoartist} - ${thisvideotitle}</div>
                </div>
                `);

                $.ajax({
                    url: 'https://www.youtube.com/oembed',
                    method: 'GET',
                    dataType: 'json',
                    data: {
                        url: 'https://www.youtube.com/watch?v=' + thisvideoyoutubeid,
                        format: 'json'
                    },
                    success: function(ytData) {
                        if (ytData && ytData.thumbnail_url) {
                            $('#' + thisvideothumbnailid).attr('src', ytData.thumbnail_url);
                        }
                    }
                });
            });

            if (typeof initPlaylistHorizontalScroll === 'function') {
                initPlaylistHorizontalScroll();
            }
            $(document).trigger('videosLoaded');
                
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
    });
}

// Optionally, call loadVideosToGlobal() on page load
loadVideosToGlobal();
</script>