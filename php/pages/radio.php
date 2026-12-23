<?php include 'php/functions/radio-loadepisodes.php'; ?>
<?php include 'php/structure/radio-favorites.php'; ?>
<?php include 'php/structure/style-radio-css.php' ?>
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
<div id="episode-playlist-modal" class="modal">
    <div class="modal-content">
        <span id="close-episode-playlist-modal" class="close-button">&times;</span>
        <h2>Episodes</h2>
        <div id="episode-playlist-list"></div>
    </div>
</div>
<div id="weekly-playlist-modal" class="modal">
    <div class="modal-content">
        <span id="close-weekly-playlist-modal" class="close-button">&times;</span>
        <h2>This Week's Playlist</h2>
        <div id="weekly-playlist-list"></div>
    </div>
</div>
<div id="videos-playlist-modal" class="modal">
    <div class="modal-content">
        <span id="close-videos-playlist-modal" class="close-button">&times;</span>
        <h2>Video Countdown</h2>
        <div id="videos-playlist-list"></div>
    </div>
</div>
<div id="radio-container">
    <!-- Playlist items will be dynamically loaded here -->
    <div id="episodes-playlist-container" class="playlist-section">
        <h2 class="playlist-title">Episodes</h2>
        <div id="episodes-playlist" class=" playlist"></div>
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
        <?php include 'php/structure/youtube-player.php'; ?>
    </div>
</div>
<div id="player-banner">
    <div id="song-art"></div>
    <div id="song-visualizer"></div>
    <audio id="audioPlayer"></audio>
    <div id="player-controls" class="controls">
        <button class="img-btn btn-off" id="repeat-button"><img src="images/buttons/repeat-button.png" alt="Repeat"></button>
        <button class="img-btn" id="prevBtn"><img src="images/buttons/back-button.png" alt="Previous"></button>
        <button class="img-btn" id="playBtn"><img src="images/buttons/play-button.png" alt="Play"></button>
        <button class="img-btn" id="pauseBtn"><img src="images/buttons/pause-button.png" alt="Pause"></button>
        <button class="img-btn" id="stopBtn"><img src="images/buttons/stop-button.png" alt="Stop"></button>
        <button class="img-btn" id="nextBtn"><img src="images/buttons/forward-button.png" alt="Next"></button>
        <button class="img-btn btn-off" id="shuffle-button"><img src="images/buttons/shuffle-button.png" alt="Shuffle"></button>
    </div>
    <div class="song-info">
    <div class="song-title">Press Play</div>
    <img id="add-to-favorites-button" src="images/buttons/like-button.png" alt="Like Button">
    <img id="remove-from-favorites-button" src="images/buttons/like-button.png" alt="Unlike Button">
    <!-- Comments are temporarily unavailable.
    <img id="main-comment-button" src="images/buttons/c-button.png" alt="Comment Button">
    -->
    <img id="share-button" src="images/buttons/share-button.png" alt="Share Button">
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
$(document).ready(function() {  
    audio = $('#audioPlayer')[0];
    video = $('#videoPlayer')[0];
    //populateplaylists
    playlist.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        var thissongartist = song.artist;
        var thissongpostid = song.postid;
        var thisongart = 
        if(song.cataloged == 0){
            $('#weekly-playlist').append(`
                <div class="song-item" data-id="${thissongId}" data-postid="${thissongpostid}">
                    <img class="song-item-art" data-id="${thissongId}" data-postid="${thissongpostid}" src="${song.picturepath}" alt="${thissongname}">
                    <div class="song-item-title" data-id="${thissongId}" data-postid="${thissongpostid}">${thissongartist} - ${thissongname}</div>
                </div>
            `);
        }
    });
    playlist.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        var thissongartist = song.artist;
        var thissongpostid = song.postid;
        if(song.cataloged == 0){
            $('#weekly-playlist-list').append(`
                <div class="song-item" data-id="${thissongId}" data-postid="${thissongpostid}">
                    <span>${thissongartist} - ${thissongname}</span>
                </div>
            `);
        }
    });
    episodes.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        currentsongDescription = song.description;
        if(song.cataloged == 0){
            $('#episodes-playlist').append(`
                <div class="song-item" data-id="${thissongId}" data-postid="${thissongpostid}">
                    <img class="song-item-art" data-id="${thissongId}" data-postid="${thissongpostid}" src="${song.picturepath}" alt="${thissongname}">
                    <div class="song-item-title" data-id="${thissongId}" data-postid="${thissongpostid}">${thissongartist} - ${thissongname}</div>
                </div>
            `);
        }
    });
    episodes.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        currentsongDescription = song.description;
        if(song.cataloged == 0){
            $('#episodes-playlist-list').append(`
                <div class="song-item" data-id="${thissongId}" data-postid="${thissongpostid}">
                    <span>${thissongname}</span>
                </div>
            `);
        }
    });
    //default settings
    showEpisodes();
    $('#radio-page').append(`<div class="song-description">Press Play</div>`);
    $('#song-art').html(`
        <img class="song-art" src="${playlist[0].picturepath}" alt="${playlist[0].name}">
    `);
    $('#song-art').css('display', 'none');
    $('.song-title').html('<p>Press Play</p>');
    $('#weekly-playlist-container').hide();
    $('#videos-playlist-container').hide();
    //check for query params to skip to a specific song
    let urlParams = new URLSearchParams(window.location.search);
    if(urlParams.has('p')){
        skipTo = decodeURIComponent(urlParams.get('p'));
    }
    if(skipTo){
        var stp = findPostById(skipTo);
        if(stp.list === "youtube"){
            for(var v=0;v<videos.length;v++){
                if(videos[v].postid == skipTo){
                    currentSong = videos[v];
                    break;
                }
            }
            showVideos();
        } else if (stp.list === "playlist"){ 
            for(var s=0;s<playlist.length;s++){
                if(playlist[s].postid == skipTo){
                    currentSong = playlist[s];
                    break;
                }
            }
            //currentSong = playlist.find(s => s.id == skipTo);
            showPlaylist();
        } else if (stp.list === "episodes"){
            for(var ep=0;ep<episodes.length;ep++){
                if(episodes[ep].postid == skipTo){
                    currentSong = episodes[ep];
                    break;
                }
            }
            //currentSong = episodes.find(s => s.id == skipTo);
            showEpisodes();
        }
    }
    // Event listeners that stay
    audio.addEventListener('ended', nextSong);
    video.addEventListener('ended', nextSong);
    audio.addEventListener('play', () => {
        playpause('pause');
    });
    audio.addEventListener('pause', () => {
        playpause('play');
    });
    
    $(document).on('click', '.song-item', function() {
        const songId = $(this).data('id');
        if(whatsPlaying === "videos"){
            currentSong = videos.find(v => v.id === songId);
        } else {
            currentSong = songs.find(s => s.id === songId);
        }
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
    $('#playBtn').on('click', function(e){
        playCurrentSong(true)
    })
})
function checkCurrentSong(cs){
    //alert('Checking current song: ' + currentSong.id + ', type: ' + currentSong.type);
    if(whatsPlaying === "videos"){
        currentSong.type = "youtube";
    } else if(cs.format === 'mp3'){
        currentSong.type = "audio";
    } else if(cs.format === 'mp4'){
        currentSong.type = "video";
    }
}
function playCurrentSong(anyway){
    if(isProcessing === true) return;
    //alert('whatsPlaying: ' + whatsPlaying + 'Name: ' + currentSong.name + ', type: ' + currentSong.type + ', postid: ' + currentSong.postid);
    //$('#song-visualizer').css('display','none');
    if(currentSong.type === "audio"){
        if(!anyway && audio.currentTime > 1){
            audio.play();
            playpause('pause');
            return;
        }
        if (!audio.paused && !anyway) return;
        audio.src = currentSong.path;
        audio.load(); 
        // start visualizer only for episode audio
        //if (whatsPlaying === 'episodes') startVisualizer(); else stopVisualizer();
        isProcessing = true;
        audio.play().finally(() => {
            stopOtherPlayers(currentSong.type);
            isProcessing = false;
            commentFooter();
            loadComments(currentSong.postid);
            resetPlayerControls();
            playpause('pause');
            var pid = currentSong.postid;
            var url = window.location.origin + window.location.pathname + '?p=' + encodeURIComponent(pid);
            var iframe = '<iframe src="' + url + '" width="560" height="560" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
            refreshShareModal(url, iframe);  
            checkFavorites(); // Check if the current song is in favorites and update buttons
            $('#player-banner').css('display', 'flex');
        })
    } else if(currentSong.type === "video"){
        if(video.paused && !anyway && video.currentTime > 1){
            video.play();
            playpause('pause');
            return;
        }
        if (!video.paused && !anyway) return;
        video.src = currentSong.path;
        video.load();
        isProcessing = true;
        video.play().finally(() => {
            stopOtherPlayers(currentSong.type);
            isProcessing = false;
            commentFooter();
            loadComments(currentSong.postid);
            resetPlayerControls();
            playpause('pause');
            checkFavorites(); // Check if the current song is in favorites and update buttons
        })
    } else if(currentSong.type === "youtube"){
        if(window.ytPlayer && !anyway && window.ytPlayer.getCurrentTime() > 1){
            window.ytPlayer.playVideo();
            playpause('pause');
            return;
        }
        if(window.ytPlayer && currentSong.youtube_id){
            stopOtherPlayers(currentSong.type);
            isProcessing = true;
            commentFooter();
            $('#main-comment-button').hide();
            //loadComments(currentSong.postid);
            window.ytPlayer.loadVideoById(currentSong.youtube_id);
            resetPlayerControls();
            playpause('pause');
            checkFavorites(); // Check if the current song is in favorites and update buttons
        }
        $('.song-title').html('<p>'+currentSong.title+'</p>');
    }
    // ensure visualizer is off for non-episode-audio playback
    //if (!(whatsPlaying === 'episodes' && currentSong.type === 'audio')) stopVisualizer();
    $('.song-item').removeClass('active');
    if(whatsPlaying === "videos"){
        $(`#videos-playlist .song-item[data-id="${currentSong.id}"]`).addClass('active');
        $('.song-title').html(`<p>${currentSong.artist} - ${currentSong.title}</p>`);
    } else {
        $(`.song-item[data-id="${currentSong.id}"]`).addClass('active');
    }
    $('#song-art').css('display', 'none');
    $('.song-description').css('display', 'none');
    if(whatsPlaying === "episodes"){
        $('.song-description').css('display', 'block');
        $('.song-description').text(currentSong.description);
        $('.song-title').html('<p>'+currentSong.name+'</p>');
    }
    if(whatsPlaying === "playlist"){
        $('#song-art').css('display', 'block');
        $('#song-art').html(`<img class="song-art" src="${currentSong.picturepath}" alt="${currentSong.name}">`);
        $('.song-title').html(`<p>${currentSong.artist} - ${currentSong.name}</p>`);
    }
    $('#share-button').off('click').on('click', function() {
        showShareModal();
    })
    const currentUrl = new URL(window.location.href);
    // 2. Add or update your GET parameter
    currentUrl.searchParams.set('p', encodeURIComponent(currentSong.postid));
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
    if(currentSong.type === "audio"){
        if (!audio.paused) {
            audio.pause();
            playpause('play');
        } else {
            audio.play();
            playpause('pause')
        }
    } else if(currentSong.type === "video"){
        video.pause();
    } else if(currentSong.type === "youtube"){
        if(window.ytPlayer) window.ytPlayer.pauseVideo();
    }
}
function stopCurrentSong(){
    //if($('#stopBtn').hasClass('btn-off')) return;
    if(currentSong.type === "audio"){
        audio.pause();
        audio.currentTime = 0;
        playpause('play');
    } else if(currentSong.type === "video"){
        video.pause();
        video.currentTime = 0;
        playpause('play');
    } else if(currentSong.type === "youtube"){
        if(window.ytPlayer) window.ytPlayer.stopVideo();
        playpause('play');
    }

}
// Stop other players except the provided type
function stopOtherPlayers(exceptType){
    try{
        if(exceptType !== 'audio'){
            if(!audio.paused){
                audio.pause();
                playpause('play');
            }
            audio.currentTime = 0;
        }
    }catch(e){}
    try{
        if(exceptType !== 'video'){
            if(!video.paused){
                video.pause();
                playpause('play');
            }
            video.currentTime = 0;
        }
    }catch(e){}
    try{
        if(exceptType !== 'youtube'){
            if(window.ytPlayer){
                try{ window.ytPlayer.stopVideo(); playpause('play'); }catch(e){}
            }
        }
    }catch(e){}
    $('#player-banner').css('display', 'none');
}
function nextSong(){
    if($('#nextBtn').hasClass('btn-off')) return;
    if(whatsPlaying === "videos"){
        var arr = videos;
    } else if(whatsPlaying === "playlist"){
        var arr = playlist;
    } else if(whatsPlaying === "episodes"){
        var arr = episodes;
    } else {
        return;
    }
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
    } else {
        return;
    }
    var currentIndex = arr.findIndex(s => s.postid === currentSong.postid);
    var prevIndex;
    if((currentSong.type === "audio" && audio.currentTime > 5) || (currentSong.type === "video" && video.currentTime > 5)){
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
        var big = document.getElementById('the-big-screen');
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
    $('#playBtn').off('click').click(() => playCurrentSong());
    $('#pauseBtn').off('click').click(() => pauseCurrentSong());
    $('#stopBtn').off('click').click(() =>  stopCurrentSong());
    $('#nextBtn').off('click').click(() => nextSong());
    $('#prevBtn').off('click').click(() => prevSong());   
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
};
function showVideos(){
    showRadio();
    whatsPlaying = "videos";
    $('#episodes-playlist-container').hide();
    $('#weekly-playlist-container').hide();
    $('#videos-playlist-container').show();
    $('.control-btn').removeClass('control-btn-on');
    $('#videos-button').addClass('control-btn-on');
}
function showLive(){
    showRadio();
    whatsPlaying = "live";
    $('#episodes-playlist-container').hide();
    $('#weekly-playlist-container').hide();
    $('#videos-playlist-container').hide();
    // stop any playing media
    try { stopOtherPlayers('none'); } catch(e){}
    // inject embed if available
    try {
        if (typeof liveIsOn !== 'undefined' && liveIsOn && typeof liveEmbed !== 'undefined' && liveEmbed) {
            $('#live-container').html(liveEmbed).show();
        } else {
            $('#live-container').html('<div class="form-message">Live stream is not currently on.</div>').show();
        }
    } catch(e){
        $('#live-container').html('<div class="form-message">Live stream unavailable.</div>').show();
    }
    $('.control-btn').removeClass('control-btn-on');
    $('#live-button').addClass('control-btn-on');
}
//fucntion to switch between play and pause button
function playpause(p){
    if(p==='play'){
        $('#pauseBtn').hide();
        $('#playBtn').show();
    }else if(p==='pause'){
        $('#playBtn').hide();
        $('#pauseBtn').show();
    }
}
//show share modal
function showShareModal(){
    $('#share-modal').show();
}
function refreshShareModal(url, iframe){
    //$('#share-modal .modal-content').html('Copy this URL to share this post:\n' + url + '\n\nCopy this embed code to embed this post:\n' + iframe);
    $('#share-url').val(url);
    $('#share-iframe').val(iframe);
    $('#social-share-buttons').html(`
            <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}" target="_blank">Share on Facebook</a>
            <a href="https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}" target="_blank">Share on Twitter</a>
            <a href="https://www.linkedin.com/shareArticle?mini=true&url=${encodeURIComponent(url)}" target="_blank">Share on LinkedIn</a>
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

    return null; // Not found
}
</script>