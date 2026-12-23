<style>
    #interviews-container {
        width: 100%;
        margin: 0 auto;
        background-color: #333;
        color: #fff;
        padding: 1em;
        text-align: left;
    }
    h2.interviews-page-title {
        font-size: 3em;
        text-align:left;
        color: rgb(243, 32, 49);

    }
    h4.interviews-page-subtitle {
        width: 100%;
        margin: 0.5em 0;
        font-family: "Pliant", sans-serif;
        color: #fff;
        font-size: 1em;
        font-weight: 600;
        text-align: left;

    }
    #interviews-video, #interviews-audio {
        width: 100%;
        margin-bottom: 1em;
    }
    #interviews-playlist-container {
        width: 90%;
        margin: 0 auto;
        background: none;
        color: #fff;
    }
</style>
<div id="interviews-container" class="content-section">
    <h2 class="interviews-page-title">In Their Own Words</h2>
    <h4 class="interviews-page-subtitle">Interviews with Artists, DJs, and Music Industry Professionals</h4>
    <video id="interviews-video" controls></video>
    <audio id="interviews-audio"></audio>
    <div id="interviews-playlist-container" class="playlist-section">
        <!--<h2 class="playlist-title">Interviews</h2>-->
        <div id="interviews-playlist" class=" playlist"></div>
        <p class="song-description" id="interviews-description">Click an interview to play</p>
    </div>
</div>