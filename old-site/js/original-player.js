function initPlayer() {
   const songs = [
    { id: 1, title: 'Summer Vibes', artist: 'Artist One', url: 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3' },
    { id: 2, title: 'Night Dreams', artist: 'Artist Two', url: 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3' },
    { id: 3, title: 'Electric Flow', artist: 'Artist Three', url: 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3' }
    ];

    let currentSong = null;
    const audio = $('#audioPlayer')[0];
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();

    // Load playlist
    songs.forEach(song => {
        $('#playlist').append(`
            <div class="song-item" data-id="${song.id}">
                <span>${song.title} - ${song.artist}</span>
                <button class="download-btn">Buy</button>
            </div>
        `);
    });

    // Select song
    $(document).on('click', '.song-item', function() {
        const id = $(this).data('id');
        currentSong = songs.find(s => s.id === id);
        audio.src = currentSong.url;
            $('.song-item').removeClass('active');
            $(this).addClass('active');
            $('.song-title').text(currentSong.title);
            $('.song-artist').text(currentSong.artist);
            audio.play();
        });

        // Controls
        $('#playBtn').click(() => audio.play());
        $('#pauseBtn').click(() => audio.pause());
        $('#stopBtn').click(() => { audio.pause(); audio.currentTime = 0; });

        // Download
        $('#downloadBtn').click(() => {
            if (currentSong) alert(`Purchase: ${currentSong.title} for $0.99`);
            else alert('Please select a song first');
        });
        // Visualizer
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
        draw();
}