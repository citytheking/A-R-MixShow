var isProcessing = false;
var songs = playlist; // This will be set by the PHP script that loads the playlist
function initPlayer() {
    //const songs = episodes;
    let currentSong = songs[0];
    const audio = $('#audioPlayer')[0];
    const video = $('#videoPlayer')[0];
    //const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    // Load playlist
    songs.forEach(song => {
        var thissongId = song.id;
        var thissongname = song.name;
        var thissongartist = song.artist;
        var thissongpostid = song.postid
        $('#playlist').append(`
            <div class="song-item" data-id="${thissongId}">
                <span>${thissongartist} - ${thissongname}</span>
            </div>
        `);
    });
    $('#player').append(`
        <div id="song-art"><img class="song-art" src="${currentSong.picturepath}" alt="${currentSong.name}"></div>
        </div>
    `);
    $('.song-item:first').addClass('active');
    $('.song-title').text(currentSong.artist+' - '+currentSong.name);
    // Add event listeners for when song ends
    audio.addEventListener('ended', nextSong);
    video.addEventListener('ended', nextSong);
    // Select song
    $(document).on('click', '.song-item', function() {
        const songId = $(this).data('id');
        currentSong = songs.find(s => s.id === songId);
        checkCurrentSong(currentSong);
        playCurrentSong(true);
    });

        
        // Visualizer
        /*
        const canvas = $('#visualizer')[0];
        const ctx = canvas.getContext('2d');
        const analyser = audioContext.createAnalyser();
        const source = audioContext.createMediaElementSource(audio);
        source.connect(analyser);
        analyser.connect(audioContext.destination);
        analyser.fftSize = 256;
        const bufferLength = analyser.frequencyBinCount;
        const dataArray = new Uint8Array(bufferLength);

        function draw() {
            requestAnimationFrame(draw);
            analyser.getByteFrequencyData(dataArray);
            ctx.fillStyle = '#000';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            const barWidth = (canvas.width / bufferLength) * 2.5;
            let x = 0;
            for (let i = 0; i < bufferLength; i++) {
                const barHeight = dataArray[i] / 2;
                ctx.fillStyle = `rgb(${barHeight + 100},50,50)`;
                ctx.fillRect(x, canvas.height - barHeight, barWidth, barHeight);
                x += barWidth + 1;
            }
        }
        draw();*/
    
    function checkCurrentSong(cs){
        if(cs.format === 'mp3'){
            currentSong.type = "audio";
        } else if(cs.format === 'mp4'){
            currentSong.type = "video";
        }
    }
    function playCurrentSong(anyway){
        if(isProcessing === true) return;
        if(currentSong.type === "audio"){
            if (!audio.paused && !anyway) return;
            audio.src = currentSong.path;
            audio.load();
            isProcessing = true;
            audio.play().finally(() => {
                // Audio is playing
                isProcessing = false;
                //resetPlayerControls();
            })
        } else if(currentSong.type === "video"){
            if (!video.paused && !anyway) return;
            video.src = currentSong.path;
            video.load();
            isProcessing = true;
            video.play().finally(() => {
                // Video is playing
                isProcessing = false;
                //resetPlayerControls();
            })
        }
        $('.song-item').removeClass('active');
        $(`.song-item[data-id="${currentSong.id}"]`).addClass('active');
        $('.song-title').text(currentSong.name);
        $('#song-art').html(`<img class="song-art" src="${currentSong.picturepath}" alt="${currentSong.name}">`);
    }
    resetPlayerControls();
    function pauseCurrentSong(){
        if(currentSong.type === "audio"){
            if (!audio.paused) {
                audio.pause();
            } else {
                audio.play();
            }
            //audio.pause();
        } else if(currentSong.type === "video"){
            video.pause();
        }
    }
    function stopCurrentSong(){
        if(currentSong.type === "audio"){
            audio.pause();
            audio.currentTime = 0;
        } else if(currentSong.type === "video"){
            video.pause();
            video.currentTime = 0;
        }
    }
    function nextSong(){
        let currentIndex = songs.findIndex(s => s.id === currentSong.id);
        let nextIndex = (currentIndex + 1) % songs.length;
        currentSong = songs[nextIndex];
        playCurrentSong(true);
    }
    function prevSong(){
        let currentIndex = songs.findIndex(s => s.id === currentSong.id);
        let prevIndex = (currentIndex - 1 + songs.length) % songs.length;
        currentSong = songs[prevIndex];
        playCurrentSong(true);
    }
    function resetPlayerControls(){
        // Controls
        checkCurrentSong(currentSong);
        if(currentSong.type === "audio"){
            $('#audioPlayer').show();
            $('#videoPlayer').hide();
        } else if(currentSong.type === "video"){
            $('#videoPlayer').show();
            $('#audioPlayer').hide();
        }
        $('#playBtn').off('click').click(() => playCurrentSong());
        $('#pauseBtn').off('click').click(() => pauseCurrentSong());
        $('#stopBtn').off('click').click(() =>  stopCurrentSong());
        $('#nextBtn').off('click').click(() => nextSong());
        $('#prevBtn').off('click').click(() => prevSong());   
    }
}