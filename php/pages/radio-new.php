<?php include 'php/functions/radio-loadepisodes.php'; ?>
<?php include 'php/functions/radio-loadmixtapes.php'; ?>
<?php include 'php/functions/radio-loadinterviews.php'; ?>
<?php include 'php/functions/radio-loadtimestamps.php'; ?>
<?php include 'php/structure/radio-favorites.php'; ?>
<?php include 'php/structure/radio-css.php' ?>
<script>
    /*
    var episodes = [];
    $(document).ready(function() {
        $.ajax({
            url: 'php/functions/radio-loadepisodes.php',
            method: 'GET',
            data: { action: 'load_episodes' },
            success: function(data) {
                alert(data) 
                episodes = data;
                initPlayer(); // Call the function to initialize the player after episodes are loaded
                console.log('Episodes loaded:' + JSON.stringify(episodes));
            },
            error: function(xhr, status, error) {
                console.error('Error loading episodes:' + ' - ' + xhr.responseText);
            }
        });
    });*/
</script>
<?php include 'php/functions/radio-loadplaylist.php'; ?>
<?php include 'php/functions/radio-loadlivestream.php'; ?>
<!--
<div id="top-menu" class="controls">
    <button class="control-btn" id="episodes-button">Episodes</button>
    <button class="control-btn" id="playlist-button">Playlist</button>
    <button class="control-btn" id="videos-button">Videos</button>
    <button class="control-btn" id="live-button" style="display:none;">Live</button>
</div>
-->
<div id="radio-container">
    <!-- Playlist items will be dynamically loaded here -->
    <div id="episodes-playlist-container" class="playlist-section">
        <h2 class="playlist-title">Episodes</h2>
        <div id="episodes-playlist" class=" playlist"></div>
        <p class="song-description" id="episodes-description">Click an episode to play</p>
    </div>
    <div id="mixtapes-playlist-container" class="playlist-section">
        <h2 class="playlist-title">Mixtapes</h2>
        <div id="mixtapes-playlist" class=" playlist"></div>
        <p class="song-description" id="mixtapes-description">Click a mixtape to play</p>
    </div>
    <div id="weekly-playlist-container" class="playlist-section">
        <h2 class="playlist-title">This Week's Playlist</h2>
        <div id="weekly-playlist" class="playlist"></div>
    </div>
    <div id="videos-playlist-container" class="playlist-section">
        <h2 class="playlist-title">Video Countdown</h2>
        <div id="the-big-screen">
            <video id="videoPlayer"></video>
            <div id="video-screen"> </div>
        </div>
        <?php include 'php/structure/youtube-player-new.php'; ?>
    </div>
</div>
<script>
var isProcessing = false;
var songs = episodes;
var shuffle = false;
var repeat = false;
var whatsPlaying = "episodes";
var lastPlayedSongId = null;
var currentSong = songs[0];
var audio = null;
var video = null;
var interviewsAudio = null;
var interviewsVideo = null;
var loadedYouTubePostId = null;
var audioContext = null;
var visualizer = {
    canvas: null,
    ctx: null,
    analyser: null,
    source: null,
    rafId: null,
    active: false
};
var skipTo = null;
var skipToType = null;
var currentVolumeLevel = 1;
var timestampCacheByPostId = {};
var timestampModalEpisodePostId = null;

function parseTimestampToSeconds(ts) {
    if (ts === null || typeof ts === 'undefined') return null;
    var raw = String(ts).trim();
    if (!raw) return null;
    var parts = raw.split(':').map(function(p) { return p.trim(); });
    if (parts.length < 2 || parts.length > 3) return null;
    if (parts.some(function(p){ return !/^\d+$/.test(p); })) return null;

    var h = 0;
    var m = 0;
    var s = 0;
    if (parts.length === 3) {
        h = parseInt(parts[0], 10);
        m = parseInt(parts[1], 10);
        s = parseInt(parts[2], 10);
    } else {
        m = parseInt(parts[0], 10);
        s = parseInt(parts[1], 10);
    }
    if (!isFinite(h) || !isFinite(m) || !isFinite(s)) return null;
    if (m < 0 || s < 0 || s > 60 || m > 60) return null;
    return (h * 3600) + (m * 60) + s;
}

function getTimestampsForPost(postid) {
    if (!postid) return [];
    if (timestampCacheByPostId[postid]) return timestampCacheByPostId[postid];
    var list = (timestamps || []).filter(function(t) {
        return t && t.postid == postid;
    }).map(function(t) {
        if(t.time.includes(':')){
            var seconds = parseTimestampToSeconds(t.time);
        } else {
            var seconds = Number(t.time);
        }
        //var seconds = parseTimestampToSeconds(t.timestamp);
        return {
            id: t.id,
            postid: t.postid,
            timestamp: t.time,
            note: t.note || '',
            seconds: seconds
        };
    }).filter(function(t) {
        return t.seconds !== null && isFinite(t.seconds) && t.seconds >= 0;
    }).sort(function(a, b) {
        return a.seconds - b.seconds;
    });
    timestampCacheByPostId[postid] = list;
    return list;
}

function isEpisodeTimestampMode() {
    return !!(audio && currentSong && currentSong.type === 'audio' && currentSong.list === 'episodes');
}

function updateEpisodeTimestampButtons() {
    if (isEpisodeTimestampMode()) {
        $('#episode-timestamps-button').show();
        $('#prevTimestampBtn').show();
        $('#nextTimestampBtn').show();
    } else {
        $('#episode-timestamps-button').hide();
        $('#prevTimestampBtn').hide();
        $('#nextTimestampBtn').hide();
    }
}

function renderTimestampMarkers() {
    var $markers = $('#timestamp-markers');
    if (!$markers.length) return;
    $markers.empty();
    if (!isEpisodeTimestampMode()) return;

    var duration = isFinite(audio.duration) ? audio.duration : 0;
    if (duration <= 0) return;

    var tsList = getTimestampsForPost(currentSong.postid);
    tsList.forEach(function(ts) {
        if (ts.seconds < 0 || ts.seconds > duration) return;
        var pct = (ts.seconds / duration) * 100;
        var title = (ts.timestamp || formatDurationTime(ts.seconds)) + (ts.note ? ' - ' + ts.note : '');
        $markers.append($('<div class="timestamp-marker"></div>').css('left', pct + '%').attr('title', title));
    });
}

function closeEpisodeTimestampsModal() {
    $('#episode-timestamps-modal').hide();
    timestampModalEpisodePostId = null;
}

function enforceEpisodeTimestampModalState() {
    if (!$('#episode-timestamps-modal').is(':visible')) return;
    if (!isEpisodeTimestampMode() || !timestampModalEpisodePostId || currentSong.postid !== timestampModalEpisodePostId) {
        closeEpisodeTimestampsModal();
    }
}

function openEpisodeTimestampsModal() {
    if (!isEpisodeTimestampMode()) return;
    var tsList = getTimestampsForPost(currentSong.postid);
    timestampModalEpisodePostId = currentSong.postid;
    var $list = $('#episode-timestamps-list').empty();
    if (!tsList.length) {
        $list.append('<div class="form-message">No timestamps for this episode.</div>');
    } else {
        tsList.forEach(function(ts) {
            var label = (ts.timestamp || formatDurationTime(ts.seconds));
            var note = ts.note ? ' - ' + ts.note : '';
            var $button = $('<button type="button" class="episode-timestamp-link"></button>').attr('data-seconds', ts.seconds).text(label + note);
            $list.append($('<div class="episode-timestamp-row"></div>').append($button));
        });
    }
    $('#episode-timestamps-modal').show();
}

function jumpToTimestampSeconds(seconds) {
    //alert('Jumping to timestamp: ' + seconds);
    if (!isEpisodeTimestampMode()) return;
    var target = Number(seconds);
    if (!isFinite(target) || target < 0) return;
    audio.currentTime = target;
    updateDurationBar();
    if (typeof checkforTimestamps === 'function') checkforTimestamps();
}

function nextTimeStamp() {
    if (!isEpisodeTimestampMode()) return;
    var tsList = getTimestampsForPost(currentSong.postid);
    if (!tsList.length) {
        nextSong();
        return;
    }
    var current = isFinite(audio.currentTime) ? audio.currentTime : 0;
    var epsilon = 0.2;
    for (var i = 0; i < tsList.length; i++) {
        if (tsList[i].seconds > current + epsilon) {
            jumpToTimestampSeconds(tsList[i].seconds);
            return;
        }
    }
    nextSong();
}

function prevTimeStamp() {
    if (!isEpisodeTimestampMode()) return;
    var tsList = getTimestampsForPost(currentSong.postid);
    if (!tsList.length) {
        prevSong();
        return;
    }
    var current = isFinite(audio.currentTime) ? audio.currentTime : 0;
    var first = tsList[0].seconds;
    var epsilon = 0.2;
    if (current <= first + epsilon) {
        prevSong();
        return;
    }
    for (var i = tsList.length - 1; i >= 0; i--) {
        if (tsList[i].seconds < current - epsilon) {
            jumpToTimestampSeconds(tsList[i].seconds);
            return;
        }
    }
    prevSong();
}

function formatDurationTime(seconds) {
    if (!isFinite(seconds) || seconds < 0) return '0:00';
    var mins = Math.floor(seconds / 60);
    var secs = Math.floor(seconds % 60);
    return mins + ':' + (secs < 10 ? '0' + secs : secs);
}

function isDurationBarEligible() {
    if (!currentSong) return false;
    var listName = currentSong.list || whatsPlaying;
    return currentSong.type === 'audio' && (listName === 'episodes' || listName === 'playlist');
}

function updateDurationBar() {
    if (!audio) return;

    if (!isDurationBarEligible()) {
        $('#audio-duration-bar').hide();
        renderTimestampMarkers();
        updateEpisodeTimestampButtons();
        return;
    }

    $('#audio-duration-bar').show();
    var duration = isFinite(audio.duration) ? audio.duration : 0;
    var current = isFinite(audio.currentTime) ? audio.currentTime : 0;
    $('#audio-progress').attr('max', duration > 0 ? duration : 100).val(current);
    $('#audio-current-time').text(formatDurationTime(current));
    $('#audio-total-time').text(formatDurationTime(duration));
    renderTimestampMarkers();
    updateEpisodeTimestampButtons();
    if (typeof checkforTimestamps === 'function') checkforTimestamps();
}

function resetDurationBar() {
    $('#audio-progress').attr('max', 100).val(0);
    $('#audio-current-time').text('0:00');
    $('#audio-total-time').text('0:00');
    $('#audio-duration-bar').hide();
    $('#timestamp-markers').empty();
}

function setVolumeIcon(level) {
    if (level <= 0) {
        $('#volume-toggle-button').text('🔇');
    } else if (level < 0.5) {
        $('#volume-toggle-button').text('🔉');
    } else {
        $('#volume-toggle-button').text('🔊');
    }
}

function applyVolume(level) {
    currentVolumeLevel = Math.max(0, Math.min(1, Number(level)));
    if (audio) audio.volume = currentVolumeLevel;
    if (video) video.volume = currentVolumeLevel;
    if (interviewsAudio) interviewsAudio.volume = currentVolumeLevel;
    if (interviewsVideo) interviewsVideo.volume = currentVolumeLevel;
    try {
        if (window.ytPlayer && typeof window.ytPlayer.setVolume === 'function') {
            window.ytPlayer.setVolume(Math.round(currentVolumeLevel * 100));
        }
    } catch (e) {}
    $('#volume-slider').val(Math.round(currentVolumeLevel * 100));
    setVolumeIcon(currentVolumeLevel);
}

function updatePlaylistArrowState($playlist) {
    if (!$playlist || !$playlist.length) return;
    var $shell = $playlist.parent('.playlist-scroll-shell');
    if (!$shell.length) return;
    var $left = $shell.find('.playlist-scroll-arrow.left');
    var $right = $shell.find('.playlist-scroll-arrow.right');
    var maxScrollLeft = $playlist[0].scrollWidth - $playlist.innerWidth();
    var currentLeft = $playlist.scrollLeft();
    $left.prop('disabled', currentLeft <= 0);
    $right.prop('disabled', currentLeft >= maxScrollLeft - 1);
}

function initPlaylistHorizontalScroll() {
    $('#radio-container .playlist').each(function() {
        var $playlist = $(this);
        if (!$playlist.attr('id')) return;

        if (!$playlist.parent().hasClass('playlist-scroll-shell')) {
            $playlist.wrap('<div class="playlist-scroll-shell"></div>');
            var $shell = $playlist.parent();
            $shell.prepend($('<button type="button" class="playlist-scroll-arrow left" aria-label="Scroll left">&#10094;</button>').attr('data-target', $playlist.attr('id')));
            $shell.append($('<button type="button" class="playlist-scroll-arrow right" aria-label="Scroll right">&#10095;</button>').attr('data-target', $playlist.attr('id')));
        }

        $playlist.off('scroll.playlistArrows').on('scroll.playlistArrows', function() {
            updatePlaylistArrowState($playlist);
        });

        updatePlaylistArrowState($playlist);
    });
}

$(document).off('click.playlistArrows').on('click.playlistArrows', '.playlist-scroll-arrow', function() {
    var targetId = $(this).data('target');
    var $playlist = $(document.getElementById(targetId));
    if (!$playlist.length) return;
    var direction = $(this).hasClass('left') ? -1 : 1;
    var scrollAmount = Math.max(220, Math.floor($playlist.innerWidth() * 0.8));
    $playlist.stop().animate({
        scrollLeft: $playlist.scrollLeft() + (direction * scrollAmount)
    }, 250, function() {
        updatePlaylistArrowState($playlist);
    });
});

$(window).off('resize.playlistArrows').on('resize.playlistArrows', function() {
    $('#radio-container .playlist').each(function() {
        updatePlaylistArrowState($(this));
    });
});

$(document).off('videosLoaded.playlistArrows').on('videosLoaded.playlistArrows', function() {
    initPlaylistHorizontalScroll();
});

function appendMediaItem(selector, song, artwork, label) {
    var attrs = {'data-id': song.id, 'data-postid': song.postid};
    var $item = $('<div class="song-item"></div>').attr(attrs);
    $item.append($(PublicSafety.image(artwork, song.name || song.title, 'song-item-art')).attr(attrs));
    $item.append($('<div class="song-item-title"></div>').attr(attrs).text(label));
    $(selector).append($item);
}
function setPlayerArtwork(src, alt) {
    $('#song-art').empty().append(PublicSafety.image(src, alt, 'song-art'));
}
function setPlayerTitle(selector, title) {
    $(selector).empty().append($('<p></p>').text(title));
}

$(document).ready(function() {  
    audio = $('#audioPlayer')[0];
    video = $('#videoPlayer')[0];
    interviewsAudio = $('#interviews-audio')[0];
    interviewsVideo = $('#interviews-video')[0];
    applyVolume(currentVolumeLevel);
    //populateplaylists
    playlist.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        var thissongartist = song.artist;
        var thissongpostid = song.postid;
        var thissongart = song.picturepath;
        if(song.cataloged == 0){
            appendMediaItem('#weekly-playlist', song, thissongart, thissongartist + ' - ' + thissongname);
        }
    });
    episodes.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        currentsongDescription = song.description;
        var thissongart = song.cover_art;
        var thissongpostid = song.postid;
        if(song.cataloged == 0){
            appendMediaItem('#episodes-playlist', song, thissongart, thissongname);
        }
    });
    mixtapes.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        currentsongDescription = song.description;
        var thissongart = song.cover_art;
        var thissongpostid = song.postid;
        if(song.cataloged == 0){
            appendMediaItem('#mixtapes-playlist', song, thissongart, thissongname);
        }
    });
    interviews.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        currentsongDescription = song.description;
        var thissongart = song.cover_art;
        var thissongpostid = song.postid;
        if(song.cataloged == 0){
            appendMediaItem('#interviews-playlist', song, thissongart, thissongname);
        }
    });
    if(mixtapes.length === 0){
        $('#mixtapes-playlist-container').css('display', 'none');
    }
    if(playlist.length === 0){
        $('#weekly-playlist-container').css('display', 'none');
    }
    if(videos.length === 0){
        $('#videos-playlist-container').css('display', 'none');
    }
    if(interviews.length === 0){
        $('#interviews-playlist-container').css('display', 'none');
    }
    //default settings
    initPlaylistHorizontalScroll();
    //showEpisodes();
    //$('#song-art').css('display', 'none');
    $('.song-title').html('<p>Press Play</p>');
    //$('#weekly-playlist-container').hide();
    //$('#videos-playlist-container').hide();
    //check for query params to skip to a specific song
    let urlParams = new URLSearchParams(window.location.search);
    if(urlParams.has('p')){
        skipTo = decodeURIComponent(urlParams.get('p'));
    }
    /*
    if(skipTo){
        var stp = findPostById(skipTo);
        alert(JSON.stringify(stp));
        if(stp.list === "youtube"){
            for(var v=0;v<videos.length;v++){
                if(videos[v].postid == skipTo){
                    currentSong = videos[v];
                    break;
                }
            }
           //showVideos();
        } else if (stp.list === "playlist"){ 
            for(var s=0;s<playlist.length;s++){
                if(playlist[s].postid == skipTo){
                    currentSong = playlist[s];
                    break;
                }
            }
            //currentSong = playlist.find(s => s.id == skipTo);
            //showPlaylist();
        } else if (stp.list === "episodes"){
            for(var ep=0;ep<episodes.length;ep++){
                if(episodes[ep].postid == skipTo){
                    currentSong = episodes[ep];
                    break;
                }
            }
            //currentSong = episodes.find(s => s.id == skipTo);
            //showEpisodes();
        }
    }
    */
    // Native controls and programmatic playback must update both sets of buttons.
    [audio, video, interviewsAudio, interviewsVideo].forEach(function(media) {
        if (!media) return;
        media.addEventListener('play', function() {
            if (media !== getCurrentMedia()) return;
            stopOtherPlayers(currentSong.type);
            syncPlaybackControls();
            if (media === audio) updateDurationBar();
        });
        ['pause', 'ended', 'error'].forEach(function(eventName) {
            media.addEventListener(eventName, function() {
                if (media === getCurrentMedia()) syncPlaybackControls();
            });
        });
        media.addEventListener('ended', function() {
            if (media === getCurrentMedia()) nextSong();
        });
    });
    if (audio) {
        audio.addEventListener('loadedmetadata', updateDurationBar);
        audio.addEventListener('timeupdate', updateDurationBar);
        audio.addEventListener('ended', resetDurationBar);
    }

    $('#audio-progress').on('input change', function() {
        if (!audio || !isFinite(audio.duration)) return;
        audio.currentTime = parseFloat($(this).val()) || 0;
        updateDurationBar();
    });

    $('#prevTimestampBtn').on('click', function() {
        prevTimeStamp();
    });

    $('#nextTimestampBtn').on('click', function() {
        nextTimeStamp();
    });

    $('#episode-timestamps-button').on('click', function() {
        openEpisodeTimestampsModal();
    });

    $('#close-episode-timestamps-modal').on('click', function() {
        closeEpisodeTimestampsModal();
    });

    $(document).on('click', '.episode-timestamp-link', function() {
        var seconds = parseFloat($(this).data('seconds'));
        jumpToTimestampSeconds(seconds);
        closeEpisodeTimestampsModal();
    });

    $('#volume-toggle-button').on('click', function(e) {
        e.stopPropagation();
        $('#volume-slider-wrap').toggle();
    });

    $('#volume-slider').on('input change', function() {
        applyVolume((parseFloat($(this).val()) || 0) / 100);
    });

    $('#volume-control').on('click', function(e) {
        e.stopPropagation();
    });

    $(document).on('click', function() {
        $('#volume-slider-wrap').hide();
    });
    
    $(document).on('click', '.song-item', function() {
        if (isProcessing) return;
        const songpostid = $(this).data('postid');
        var stp = findPostById(songpostid);
        if (!stp) return;
        currentSong = stp;
        $(this).closest('.list-modal').hide();
        checkCurrentSong(currentSong);
        playCurrentSong(true);
    });
    $('#episodes-button').on('click', function() {
        if(!isProcessing) showEpisodes();
    });
    $('#playlist-button').on('click', function() {
        if(!isProcessing) showPlaylist();
    });
    $('#videos-button').on('click', function() {
        if(!isProcessing) showVideos();
    });
    $('#live-button').on('click', function() {
        if(!isProcessing) showLive();
    });
    $('#shuffle-button').on('click', function() {
        if(shuffle === true){
            $('#shuffle-button').removeClass('btn-on').addClass('btn-off');
            shuffle = false;
        } else {
            $('#shuffle-button').removeClass('btn-off').addClass('btn-on');
            shuffle = true;
        }
    });
    $('#repeat-button').on('click', function() {
        if(repeat === true){
            $('#repeat-button').removeClass('btn-on').addClass('btn-off');
            repeat = false;
        } else {
            $('#repeat-button').removeClass('btn-off').addClass('btn-on');
            repeat = true;
        }
    });
    //more default settings
    playpause('play');
    resetPlayerControls();
    updateEpisodeTimestampButtons();
})
function checkCurrentSong(cs){
    if(!cs){
        cs = currentSong;
    }
    if (!cs) return;
    if(cs.format === "youtube"){
        currentSong.type = "youtube";
    } else if(cs.format === 'mp3' || cs.format === 'wav' || cs.format === 'ogg'){
        currentSong.type = "audio";
    } else if(cs.format === 'mp4'){
        currentSong.type = "video";
    }
}
function getCurrentMedia() {
    if (!currentSong) return null;
    var type = currentSong.type || (currentSong.format === 'mp4' ? 'video' : 'audio');
    if (type === 'youtube' || currentSong.format === 'youtube') return null;
    if (currentSong.list === 'interviews') return type === 'video' ? interviewsVideo : interviewsAudio;
    return type === 'video' ? video : audio;
}

function syncPlaybackControls() {
    var playing = false;
    var media = getCurrentMedia();
    if (media) {
        playing = !media.paused && !media.ended;
    } else if (currentSong && currentSong.type === 'youtube' && window.ytPlayer &&
               typeof window.ytPlayer.getPlayerState === 'function') {
        try { playing = window.ytPlayer.getPlayerState() === 1; } catch (e) {}
    }
    playpause(playing ? 'pause' : 'play');
}

function resumeMedia(media) {
    var result = media.play();
    if (result && typeof result.catch === 'function') {
        result.catch(function(error) {
            console.error('Playback failed:', error);
            syncPlaybackControls();
        });
    }
}

function playbackFailed(error) {
    isProcessing = false;
    console.error('Playback failed:', error);
    syncPlaybackControls();
}

function playCurrentSong(anyway){
    if(isProcessing === true || !currentSong) return;
    checkCurrentSong(currentSong);
    if (currentSong.type !== 'youtube') pendingYouTubePostId = null;
    //$('#song-visualizer').css('display','none');
    if(currentSong.list === "interviews"){
        if(currentSong.type === "audio"){
            if(!interviewsAudio) return;
            if(!anyway && interviewsAudio.dataset.postid === String(currentSong.postid)){
                resumeMedia(interviewsAudio);
                return;
            }
            interviewsAudio.src = PublicSafety.safeUrl(currentSong.path);
            interviewsAudio.dataset.postid = String(currentSong.postid);
            interviewsAudio.load(); 
            isProcessing = true;
            interviewsAudio.play().then(() => {
                stopOtherPlayers(currentSong.type);
                whatsPlaying = currentSong.list;
                isProcessing = false;
                //commentFooter();
                //loadComments(currentSong.postid);
                resetPlayerControls();
                syncPlaybackControls();
                checkFavorites(); // Check if the current song is in favorites and update buttons
                setPlayerArtwork(currentSong.cover_art, currentSong.name);
                $('#player-banner').css('display', 'flex');
            }).catch(playbackFailed);
        } else if(currentSong.type === "video"){
            if(!interviewsVideo) return;
            if(!anyway && interviewsVideo.dataset.postid === String(currentSong.postid)){
                resumeMedia(interviewsVideo);
                return;
            }
            interviewsVideo.src = PublicSafety.safeUrl(currentSong.path);
            interviewsVideo.dataset.postid = String(currentSong.postid);
            interviewsVideo.load(); 
            isProcessing = true;
            interviewsVideo.play().then(() => {
                stopOtherPlayers(currentSong.type);
                whatsPlaying = currentSong.list;
                isProcessing = false;
                //commentFooter();
                //loadComments(currentSong.postid);
                resetPlayerControls();
                syncPlaybackControls();
                checkFavorites(); // Check if the current song is in favorites and update buttons
                 setPlayerArtwork(currentSong.cover_art, currentSong.name);
                 setPlayerTitle('#song-title', currentSong.name);
                 $('#player-banner').css('display', 'none');
            }).catch(playbackFailed);
        }
    }
    if(currentSong.type === "audio" && currentSong.list !== "interviews"){
        if(!audio) return;
        if(!anyway && audio.dataset.postid === String(currentSong.postid)){
            resumeMedia(audio);
            if (typeof checkforTimestamps === 'function') checkforTimestamps();
            return;
        }
        audio.src = PublicSafety.safeUrl(currentSong.path);
        audio.dataset.postid = String(currentSong.postid);
        audio.load(); 
        // start visualizer only for episode audio
        //if (whatsPlaying === 'episodes') startVisualizer(); else stopVisualizer();
        isProcessing = true;
        audio.play().then(() => {
            stopOtherPlayers(currentSong.type);
            whatsPlaying = currentSong.list;
            isProcessing = false;
            //commentFooter();
            //loadComments(currentSong.postid);
            resetPlayerControls();
            syncPlaybackControls();
            checkFavorites(); // Check if the current song is in favorites and update buttons
            //startVisualizer(); // Start visualizer for episode audio
            if(whatsPlaying === 'episodes' || whatsPlaying === 'mixtapes' || whatsPlaying === 'interviews'){
                resetDescriptions();
                $(`#${whatsPlaying}-description`).text(currentSong.description);
                setPlayerTitle('.song-title', currentSong.name);
                setPlayerArtwork(currentSong.cover_art, currentSong.name);
            } else if(whatsPlaying === 'playlist'){
                resetDescriptions();
                setPlayerArtwork(currentSong.picturepath, currentSong.name);
                setPlayerTitle('.song-title', currentSong.artist + ' - ' + currentSong.name);
            }
            $('#main-comment-button').attr('data-postid', currentSong.postid);
            $('#main-comment-button').hide();
            $('#player-banner').css('display', 'flex');
            if (typeof checkforTimestamps === 'function') checkforTimestamps();
            //located on radio-banner.php
            updateDurationBar();
        }).catch(playbackFailed);
    } else if(currentSong.type === "video" && currentSong.list !== "interviews"){
        resetDurationBar();
        if(!video) return;
        if(!anyway && video.dataset.postid === String(currentSong.postid)){
            resumeMedia(video);
            return;
        }
        video.src = PublicSafety.safeUrl(currentSong.path);
        video.dataset.postid = String(currentSong.postid);
        video.load();
        isProcessing = true;
        video.play().then(() => {
            stopOtherPlayers(currentSong.type);
            whatsPlaying = currentSong.list;
            isProcessing = false;
            //commentFooter();
            //loadComments(currentSong.postid);
            resetPlayerControls();
            syncPlaybackControls();
            checkFavorites(); // Check if the current song is in favorites and update buttons
             if(whatsPlaying === 'episodes' || whatsPlaying === 'mixtapes' || whatsPlaying === 'interviews'){
                resetDescriptions();
                $(`#${whatsPlaying}-description`).text(currentSong.description);
                setPlayerTitle('.song-title', currentSong.name);
                setPlayerArtwork(currentSong.cover_art, currentSong.name);
            } else if(whatsPlaying === 'playlist'){
                resetDescriptions();
                setPlayerArtwork(currentSong.picturepath, currentSong.name);
                setPlayerTitle('.song-title', currentSong.artist + ' - ' + currentSong.name);
            }
            $('#main-comment-button').attr('data-postid', currentSong.postid);
            $('#main-comment-button').hide();
            $('#player-banner').css('display', 'none');
            if (typeof checkforTimestamps === 'function') checkforTimestamps();
            resetDurationBar();
            //located on radio-banner.php
        }).catch(playbackFailed);
    } else if(currentSong.type === "youtube"){
        resetDurationBar();
        whatsPlaying = 'videos';
                if (!ytPlayerReady) {
                        pendingYouTubePostId = String(currentSong.postid);
                        stopOtherPlayers('youtube');
                }
        if(window.ytPlayer && typeof window.ytPlayer.playVideo === 'function' &&
                     ytPlayerReady && !anyway && loadedYouTubePostId === String(currentSong.postid)){
            window.ytPlayer.playVideo();
            return;
        }
        if(ytPlayerReady && window.ytPlayer && typeof window.ytPlayer.loadVideoById === 'function' && currentSong.youtube_id){
            resetDescriptions();
            stopOtherPlayers(currentSong.type);
            isProcessing = true;
            loadedYouTubePostId = String(currentSong.postid);
            //commentFooter();
            $('#main-comment-button').hide();
            //loadComments(currentSong.postid);
            window.ytPlayer.loadVideoById(currentSong.youtube_id);
            resetPlayerControls();
            checkFavorites(); // Check if the current song is in favorites and update buttons
            setPlayerArtwork('https://img.youtube.com/vi/' + encodeURIComponent(currentSong.youtube_id) + '/hqdefault.jpg', currentSong.title);
        }
        setPlayerTitle('.song-title', currentSong.title);
    }
    // ensure visualizer is off for non-episode-audio playback
    //if (!(whatsPlaying === 'episodes' && currentSong.type === 'audio')) stopVisualizer();
    $('.song-item').removeClass('active');
    if(whatsPlaying === "videos"){
        $('#videos-playlist .song-item').filter(function() { return $(this).attr('data-postid') === String(currentSong.postid); }).addClass('active');
        setPlayerTitle('.song-title', currentSong.artist + ' - ' + currentSong.title);
    } else {
        $('.song-item').filter(function() { return $(this).attr('data-postid') === String(currentSong.postid); }).addClass('active');
    }
    //$('#song-art').css('display', 'none');
    //$('.song-description').css('display', 'none');
    /*
    if(whatsPlaying === "episodes"){
        $(`#${whatsPlaying}-description`).css('display', 'block');
        $(`#${whatsPlaying}-description`).text(currentSong.description);
        $('.song-title').html('<p>'+currentSong.name+'</p>');
    }
    if(whatsPlaying === "playlist"){
        $('#song-art').css('display', 'block');
        $('#song-art').html(`<img class="song-art" src="${currentSong.picturepath}" alt="${currentSong.name}">`);
        $('.song-title').html(`<p>${currentSong.artist} - ${currentSong.name}</p>`);
    }*/
    updateEpisodeTimestampButtons();
    renderTimestampMarkers();
    enforceEpisodeTimestampModalState();
    updateShareModalForCurrentPost();
    if (typeof updateSinglePostPage === 'function') updateSinglePostPage();
    $('#share-button').off('click').on('click', function() {
        showShareModal();
    })
    const currentUrl = new URL(window.location.href);
    // 2. Add or update your GET parameter
    currentUrl.searchParams.set('p', currentSong.postid);
    //currentUrl.searchParams.set('t', encodeURIComponent(whatsPlaying));
    // 3. Update the address bar safely without reloading
    window.history.pushState({}, '', currentUrl.toString());
}
// YouTube buffering/playing state management
if(window.ytPlayer && typeof window.ytPlayer.addedProcessingListeners === 'undefined'){
    window.ytPlayer.addedProcessingListeners = true;
    window.onYouTubePlayerStateChange = function(event) {
        if(currentSong && currentSong.type === "youtube"){
            if(event.data === 3){
                isProcessing = true;
            } else if(event.data === 1){
                isProcessing = false;
            }
        }
    };
    window.ytPlayer.addEventListener('onStateChange', window.onYouTubePlayerStateChange);
}

//resetPlayerControls();
// Show or hide Live button depending on global `liveIsOn` (injected by PHP loader)
try {
    if (typeof liveIsOn !== 'undefined' && liveIsOn) {
        $('#live-button').show();
        // Make live default when it's on
        $('.control-btn').removeClass('control-btn-on');
        $('#live-button').addClass('control-btn-on');
        showLive();
    } else {
        $('#live-button').hide();
        $('#live-container').hide();
    }
} catch (e) {}
function pauseCurrentSong(){
    pendingYouTubePostId = null;
    var media = getCurrentMedia();
    if (media) media.pause();
    else if (currentSong && currentSong.type === 'youtube' && window.ytPlayer &&
             typeof window.ytPlayer.pauseVideo === 'function') window.ytPlayer.pauseVideo();
}
function stopCurrentSong(){
    pendingYouTubePostId = null;
    var media = getCurrentMedia();
    if (media) {
        media.pause();
        media.currentTime = 0;
    } else if (currentSong && currentSong.type === 'youtube' && window.ytPlayer &&
               typeof window.ytPlayer.stopVideo === 'function') {
        window.ytPlayer.stopVideo();
    }
    playpause('play');
    resetDurationBar();
    updateEpisodeTimestampButtons();
    closeEpisodeTimestampsModal();
    $('#player-banner').css('display', 'none');
}
// Keep the selected element, not every player of the same media type.
function stopOtherPlayers(exceptType){
    var activeMedia = (exceptType === 'audio' || exceptType === 'video') ? getCurrentMedia() : null;
    [audio, video, interviewsAudio, interviewsVideo].forEach(function(media) {
        if (!media || media === activeMedia) return;
        try {
            if (!media.paused) media.pause();
            media.currentTime = 0;
        } catch (e) {
            console.warn('Error stopping media player:', e);
        }
    });
    if (exceptType !== 'youtube' && window.ytPlayer && typeof window.ytPlayer.stopVideo === 'function') {
        try { window.ytPlayer.stopVideo(); } catch (e) {}
    }
    if (activeMedia !== audio) resetDurationBar();
    updateEpisodeTimestampButtons();
    enforceEpisodeTimestampModalState();
}
function nextSong(){
    if($('#nextBtn').hasClass('btn-off')) return;
    if(whatsPlaying === "videos"){
        var arr = videos;
    } else if(whatsPlaying === "playlist"){
        var arr = playlist;
    } else if(whatsPlaying === "episodes"){
        var arr = episodes;
    } else if(whatsPlaying === "mixtapes"){
        var arr = mixtapes;
    } else if(whatsPlaying === "interviews"){
        var arr = interviews;
    } else {
        return;
    }
    if (!arr.length || !currentSong) return;
    var nextIndex;
    var currentIndex = arr.findIndex(s => s.postid === currentSong.postid);
    if(shuffle === true){
        nextIndex  = Math.floor(Math.random() * arr.length);
    }else if(repeat === true){
        nextIndex = currentIndex;
    } else {
        nextIndex = (currentIndex + 1) % arr.length;
    }
    lastPlayedSongId = currentSong.id;
    currentSong = arr[nextIndex];
    checkCurrentSong(currentSong);
    playCurrentSong(true);
}

function prevSong(){
    if($('#prevBtn').hasClass('btn-off')) return;
    if(whatsPlaying === "videos"){
        var arr = videos;
    } else if(whatsPlaying === "playlist"){
        var arr = playlist;
    } else if(whatsPlaying === "episodes"){
        var arr = episodes;
    } else if(whatsPlaying === "mixtapes"){
        var arr = mixtapes;
    } else if(whatsPlaying === "interviews"){
        var arr = interviews;
    } else {
        return;
    }
    if (!arr.length || !currentSong) return;
    var currentIndex = arr.findIndex(s => s.postid === currentSong.postid);
    var prevIndex;
    var media = getCurrentMedia();
    if(media && media.currentTime > 5){
        prevIndex = currentIndex;
    }else if(shuffle === true){
        if(lastPlayedSongId !== null){
            prevIndex = arr.findIndex(s => s.id === lastPlayedSongId);
        } else {
            prevIndex = Math.floor(Math.random() * arr.length);
        }
    }else if(repeat === true){
        if(lastPlayedSongId !== null){
            prevIndex = arr.findIndex(s => s.id === lastPlayedSongId);
        } else {
            prevIndex = (currentIndex - 1 + arr.length) % arr.length;
        };
    } else {
        prevIndex = (currentIndex - 1 + arr.length) % arr.length;
    }
    currentSong = arr[prevIndex];
    checkCurrentSong(currentSong);
    playCurrentSong(true);
}
// Visualizer functions
function createVisualizerCanvas(){
    if(!visualizer.canvas){
        var container = document.getElementById('song-visualizer');
        if(!container) return;
        var c = document.createElement('canvas');
        c.style.width = '100%';
        c.style.height = '100%';
        container.appendChild(c);
        visualizer.canvas = c;
        visualizer.ctx = c.getContext('2d');
        resizeVisualizer();
    }
}
function resizeVisualizer(){
    try{
        var big = document.getElementById('song-visualizer-container');
        if(!big || !visualizer.canvas) return;
        var width = big.clientWidth;
        var height = Math.round(width * 0.4);
        var dpr = window.devicePixelRatio || 1;
        visualizer.canvas.width = Math.round(width * dpr);
        visualizer.canvas.height = Math.round(height * dpr);
        visualizer.canvas.style.height = height + 'px';
        visualizer.ctx.scale(dpr, dpr);
    }catch(e){}
}
function startVisualizer(){
    try{
        createVisualizerCanvas();
        if(!visualizer.canvas) return;
        if(visualizer.active) return;
        if(!audio) return;
        if(!audioContext){
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }
        // resume if suspended
        if(audioContext.state === 'suspended') audioContext.resume();
        // create analyser if needed
        if(!visualizer.analyser){
            visualizer.analyser = audioContext.createAnalyser();
            visualizer.analyser.fftSize = 1024;
        }
        // create source only once per audio element
        if(!visualizer.source){
            try{
                visualizer.source = audioContext.createMediaElementSource(audio);
            }catch(e){
                console.warn('Could not create MediaElementSource:', e);
                visualizer.source = null;
            }
        }
        if(visualizer.source){
            // connect source -> analyser -> destination
            try{ visualizer.source.disconnect(); }catch(e){}
            visualizer.source.connect(visualizer.analyser);
            try{ visualizer.analyser.disconnect(); }catch(e){}
            visualizer.analyser.connect(audioContext.destination);
        }
        visualizer.active = true;
        $('#song-visualizer').css('display','block');
        // animation loop
        var bufferLength = visualizer.analyser ? visualizer.analyser.frequencyBinCount : 0;
        var dataArray = new Uint8Array(bufferLength);
        var canvas = visualizer.canvas;
        var ctx = visualizer.ctx;
        function draw(){
            visualizer.rafId = requestAnimationFrame(draw);
            if(!visualizer.analyser) return;
            visualizer.analyser.getByteFrequencyData(dataArray);
            var width = canvas.clientWidth;
            var height = canvas.clientHeight;
            // clear
            ctx.clearRect(0,0,canvas.width, canvas.height);
            // draw bars
            var barCount = Math.floor(width / 6) || 32;
            var step = Math.max(1, Math.floor(dataArray.length / barCount));
            // gradient using site purple
            var grad = ctx.createLinearGradient(0,0,width,0);
            grad.addColorStop(0,'rgba(149,30,240,0.9)');
            grad.addColorStop(0.5,'rgba(200,120,240,0.7)');
            grad.addColorStop(1,'rgba(255,255,255,0.2)');
            ctx.fillStyle = grad;
            for(var i=0;i<barCount;i++){
                var v = dataArray[i*step] / 255.0 || 0;
                var bh = v * height;
                var x = i * (width / barCount);
                ctx.fillRect(x, height - bh, Math.max(2, width / barCount - 2), bh);
            }
        }
        draw();
        // handle resize
        window.addEventListener('resize', resizeVisualizer);
        resizeVisualizer();
    }catch(e){ console.error('Visualizer start error', e); }
}
function stopVisualizer(){
    try{
        if(visualizer.rafId) cancelAnimationFrame(visualizer.rafId);
        visualizer.rafId = null;
        // disconnect source from analyser but keep source for reuse
        if (visualizer.source) {
            try { visualizer.source.disconnect(); } catch (e) {}
            // ensure source is still connected to the audio output so playback is audible
            if (audioContext && typeof audioContext.destination !== 'undefined') {
                try { visualizer.source.connect(audioContext.destination); } catch (e) {}
            }
        }
        if (visualizer.analyser) {
            try { visualizer.analyser.disconnect(audioContext.destination); } catch (e) {}
        }
        visualizer.active = false;
        if(visualizer.ctx && visualizer.canvas){ visualizer.ctx.clearRect(0,0,visualizer.canvas.width, visualizer.canvas.height); }
        $('#song-visualizer').css('display','none');
        window.removeEventListener('resize', resizeVisualizer);
    }catch(e){}
}
function resetPlayerControls(){
    /*
    checkCurrentSong(currentSong);
    if(currentSong.type === "audio"){
        $('#audioPlayer').css('display', 'block');
        $('#videoPlayer').css('display', 'none');
        $('#video-screen').css('display', 'none');
    } else if(currentSong.type === "video"){
        $('#videoPlayer').css('display', 'block');
        $('#audioPlayer').css('display', 'none');
        $('#video-screen').css('display', 'none');
    } else if(currentSong.type === "youtube"){
        $('#audioPlayer').css('display', 'none');
        $('#videoPlayer').css('display', 'none');
        $('#video-screen').css('display', 'block');
    }
    */
    $('#playBtn').off('click').click(() => playCurrentSong());
    $('#pauseBtn').off('click').click(() => pauseCurrentSong());
    $('#single-post-play').off('click').click(() => playCurrentSong());
    $('#single-post-pause').off('click').click(() => pauseCurrentSong());
    $('#stopBtn').off('click').click(() =>  stopCurrentSong());
    $('#nextBtn').off('click').click(() => nextSong());
    $('#prevBtn').off('click').click(() => prevSong());   
}
function resetDescriptions(){
    $('#episodes-description').html('Click an episode to play');
    $('#mixtapes-description').html('Click a mixtape to play');
    $('#interviews-description').html('Click an interview to play');
}
function showRadio(){
    $('.page').hide();
    $('#radio-page').show();
}
// show/hide playlists
function showEpisodes(){
    showRadio();
    songs = episodes;
    whatsPlaying = "episodes";
    $('#weekly-playlist-container').hide();
    $('#episodes-playlist-container').show();
    $('#videos-playlist-container').hide();
    $('.control-btn').removeClass('control-btn-on');
    $('#episodes-button').addClass('control-btn-on');
    enforceEpisodeTimestampModalState();
}
function showPlaylist(){
    showRadio();
    songs = playlist;
    whatsPlaying = "playlist";
    $('#episodes-playlist-container').hide();
    $('#weekly-playlist-container').show();
    $('#videos-playlist-container').hide();
    $('.control-btn').removeClass('control-btn-on');
    $('#playlist-button').addClass('control-btn-on');
    closeEpisodeTimestampsModal();
};
function showVideos(){
    showRadio();
    whatsPlaying = "videos";
    $('#episodes-playlist-container').hide();
    $('#weekly-playlist-container').hide();
    $('#videos-playlist-container').show();
    $('.control-btn').removeClass('control-btn-on');
    $('#videos-button').addClass('control-btn-on');
    closeEpisodeTimestampsModal();
}
function showLive(){
    showRadio();
    whatsPlaying = "live";
    $('#episodes-playlist-container').hide();
    $('#weekly-playlist-container').hide();
    $('#videos-playlist-container').hide();
    // stop any playing media
    try { stopOtherPlayers('none'); } catch(e){}
    playpause('play');
    $('#player-banner').css('display', 'none');
    // inject embed if available
    try {
        if (typeof liveIsOn !== 'undefined' && liveIsOn && typeof liveEmbed !== 'undefined' && liveEmbed) {
            var frame = PublicSafety.livestreamFrame(liveEmbed);
            $('#live-container').empty().show();
            if (frame) $('#live-container').append(frame);
            else $('#live-container').text('Live stream unavailable.');
        } else {
            $('#live-container').html('<div class="form-message">Live stream is not currently on.</div>').show();
        }
    } catch(e){
        $('#live-container').html('<div class="form-message">Live stream unavailable.</div>').show();
    }
    $('.control-btn').removeClass('control-btn-on');
    $('#live-button').addClass('control-btn-on');
    closeEpisodeTimestampsModal();
}
//fucntion to switch between play and pause button
function playpause(p){
    if(p==='play'){
        $('#pauseBtn').hide();
        $('#playBtn').show();
        $('#single-post-pause').hide();
        $('#single-post-play').show();
    }else if(p==='pause'){
        $('#playBtn').hide();
        $('#pauseBtn').show();
        $('#single-post-play').hide();
        $('#single-post-pause').show();
    }
}
//show share modal
function showShareModal(){
    updateShareModalForCurrentPost();
    $('#share-modal').show();
}
function buildSinglePostShareUrl(postid){
    if(!postid) return window.location.href;
    var shareUrl = new URL(window.location.href);
    shareUrl.searchParams.set('share', '1');
    shareUrl.searchParams.set('p', postid);
    shareUrl.searchParams.delete('s');
    shareUrl.searchParams.delete('t');
    return shareUrl.toString();
}
function buildSinglePostIframe(url){
    var frame = document.createElement('iframe');
    frame.setAttribute('src', PublicSafety.safeUrl(url));
    frame.setAttribute('width', '560');
    frame.setAttribute('height', '560');
    frame.setAttribute('frameborder', '0');
    frame.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
    frame.setAttribute('allowfullscreen', '');
    return frame.outerHTML;
}
function updateShareModalForCurrentPost(){
    if(!currentSong || !currentSong.postid) return;
    var url = buildSinglePostShareUrl(currentSong.postid);
    var iframe = buildSinglePostIframe(url);
    refreshShareModal(url, iframe);
}
function refreshShareModal(url, iframe){
    //$('#share-modal .modal-content').html('Copy this URL to share this post:\n' + url + '\n\nCopy this embed code to embed this post:\n' + iframe);
    $('#share-url').val(url);
    $('#share-iframe').val(iframe);
    $('#social-share-buttons').html(`
            <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}" target="_blank"><img style="width: 3em; height: 3em;" src="images/buttons/facebook-button.png" alt="Share on Facebook"></a>
            <a href="https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}" target="_blank"><img style="width: 3em; height: 3em;" src="images/buttons/twitter-button.png" alt="Share on Twitter"></a>
        `);
    $('#close-share-modal').off('click').click(function(){
        $('#share-modal').hide();
    });
}
function findPostById(postId) {
    // Search in episodes
    let post = episodes.find(ep => ep.postid == postId);
    if (post) return post;

    // Search in playlist
    post = playlist.find(pl => pl.postid == postId);
    if (post) return post;

    // Search in videos
    post = videos.find(v => v.postid == postId);
    if (post) return post;

    post = interviews.find(iv => iv.postid == postId);
    if (post) return post;

    post = mixtapes.find(mt => mt.postid == postId);
    if (post) return post;

    return null; // Not found
}
</script>