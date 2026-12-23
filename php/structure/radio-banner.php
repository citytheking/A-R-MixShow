<style>
    #time-stamp-tab {
        top: 0;
        right: 0;
        width: 100%;
        font-family: "Press Start 2P", system-ui;
        color: rgb(243, 32, 49);
        background-color: rgba(0, 0, 0, 0.8);
        color: white;
        display: block;
        text-align: center;
        font-size: .8em;
    }
    .column{
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: fixed;
        bottom: 0;
        left:0;
        z-index: 900;
    }
</style>
<script>
    function checkforTimestamps() {
        getTimestampsForPost(currentSong.postid);
        if(timestampCacheByPostId[currentSong.postid] && timestampCacheByPostId[currentSong.postid].length > 0){
            $('#episode-timestamps-button').show();
            $('#time-stamp-tab').text(returnLastTimeStamp());
            $('#time-stamp-tab').show();
        } else {
            $('#episode-timestamps-button').hide();
            $('#time-stamp-tab').hide();
        }
    }
    function returnLastTimeStamp() {
        var timeInSong = 0;
        if(currentSong.list === 'interviews'){
            if(currentSong.type === 'audio'){
                timeInSong = interviewsAudio.currentTime;
            } else if(currentSong.type === 'video'){
                timeInSong = interviewsVideo.currentTime;
            }
        } else if(currentSong.list === 'episodes'){
            if(currentSong.type === 'audio'){
                timeInSong = audio.currentTime;
            } else if(currentSong.type === 'video'){
                timeInSong = video.currentTime;
            }
        }
        if(timestampCacheByPostId[currentSong.postid] && timestampCacheByPostId[currentSong.postid].length > 0) {
            var nearestTimestamp = null;
            var nearestDelta = Infinity;
            for (var i = 0; i < timestampCacheByPostId[currentSong.postid].length; i++) {
                var tsRow = timestampCacheByPostId[currentSong.postid][i];
                var tsValue = 0;
                if(tsRow.timestamp.includes(':')){
                    tsValue = parseTimestampToSeconds(tsRow.timestamp);
                } else {
                    tsValue = Number(tsRow.timestamp);
                }
                if (tsValue <= timeInSong) {
                    var delta = timeInSong - tsValue;
                    if (delta < nearestDelta) {
                        nearestDelta = delta;
                        nearestTimestamp = tsRow;
                    }
                }
            }
            return nearestTimestamp ? (nearestTimestamp.note || '') : '';
        } else {
            return '';
        }
    }
    function parseIfNecessary(data) {
        if (typeof data === 'string') {
            return parseInt(data);
        } else if (typeof data === 'number') {
            return data;
        } else {
            return 0; // Default value if data is neither string nor number
        }
    }
</script>
<!-- Radio Banner -->
 <div class="column">
    <div id="time-stamp-tab" style="display:none;">
        
    </div>
    <div id="player-banner">
        <div id="song-art"></div>
        <!--<div id="song-visualizer-container"><div id="song-visualizer"></div></div>-->
        <audio id="audioPlayer"></audio>
        <div id="controls-flexbox">
            <div id="player-controls" class="controls">
                <button class="img-btn btn-off" id="repeat-button"><img src="images/buttons/repeat-button.png" alt="Repeat"></button>
                <button class="img-btn" id="prevBtn"><img src="images/buttons/back-button.png" alt="Previous"></button>
                <button class="img-btn" id="prevTimestampBtn" style="display:none;"><img src="images/buttons/prev-song-button.png" alt="Previous Timestamp"></button>
                <button class="img-btn" id="playBtn"><img src="images/buttons/play-button.png" alt="Play"></button>
                <button class="img-btn" id="pauseBtn"><img src="images/buttons/pause-button.png" alt="Pause"></button>
                <button class="img-btn" id="stopBtn"><img src="images/buttons/stop-button.png" alt="Stop"></button>
                <button class="img-btn" id="nextTimestampBtn" style="display:none;"><img src="images/buttons/next-song-button.png" alt="Next Timestamp"></button>
                <button class="img-btn" id="nextBtn"><img src="images/buttons/forward-button.png" alt="Next"></button>
                <button class="img-btn btn-off" id="shuffle-button"><img src="images/buttons/shuffle-button.png" alt="Shuffle"></button>
            </div>
            <div id="audio-duration-bar" style="display:none;">
                <span id="audio-current-time">0:00</span>
                <div id="audio-progress-wrap">
                    <input type="range" id="audio-progress" min="0" max="100" step="0.1" value="0">
                    <div id="timestamp-markers"></div>
                </div>
                <span id="audio-total-time">0:00</span>
            </div>
        </div>
        <div class="song-info">
            <div class="song-title">Press Play</div>
            <div id="volume-control">
                <!--<button type="button" id="volume-toggle-button" class="song-button" aria-label="Volume">🔊</button>-->$_COOKIE
                <img class="song-button" id="volume-toggle-button" src="images/buttons/volume-button.png" alt="Volume Button">
                <div id="volume-slider-wrap" style="display:none;">
                    <input type="range" id="volume-slider" min="0" max="100" step="1" value="100" aria-label="Volume slider">
                </div>
            </div>

    <!-- take this out to use volume controls --->
    <style>

    #volume-control{
        display: none;
    }

    </style>

    <!-- take this out to use volume controls -->
            <img class="song-button" id="add-to-favorites-button" src="images/buttons/like-button.png" alt="Like Button">
            <img class="song-button" id="remove-from-favorites-button" src="images/buttons/like-button.png" alt="Unlike Button">
            <!-- Comments are temporarily unavailable.
            <img id="main-comment-button" class="song-button" src="images/buttons/comment-button.png" alt="Comment Button">
            -->
            <img class="song-button" id="share-button" src="images/buttons/share-button.png" alt="Share Button">
            <img id="episode-timestamps-button" class="song-button" style="display:none;" src="images/buttons/list-button.png" alt="Timestamps Button">
        </div>
    </div>
</div>