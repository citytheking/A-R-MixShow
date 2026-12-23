<style>
    .song-info { 
        text-align: center; 
        display: flex;
        flex-direction: row;
        align-items: center;
        border: rgb(243, 32, 49) solid 2px;
        border-radius: 10px;
        padding: .1em 1em;
        padding-right: .1em;
        background-color: #333;
        justify-content: space-between;
        width: 60%;
    }
    .song-title { 
        font-size: 18px; 
        font-weight: bold; 
        color: rgb(243, 32, 49); 
        float: left;
        overflow: hidden;
        white-space: nowrap;
    }
    .song-title p {
        color: rgb(243, 32, 49); 
        display: inline-block;
        font-family: "Press Start 2P", system-ui;
        /*font-weight: 400;
        font-style: normal;*/
        margin-left: 50%;
        animation: simple-marquee 12s linear infinite;
    }
    .song-button{
        width:3em;
        height: auto;
        cursor: pointer;
    }


    @keyframes simple-marquee {
    0% {
        transform: translateX(0%);
    }
    100% {
        transform: translateX(-100%); /* Stop when text completely clears left edge */
    }
    }
    /*
    .song-artist { 
        font-size: 14px; 
        color: #666; 
        margin-top: 5px; 
    }*/
    #audioPlayer { 
        width: 100%; 
        margin: 1em auto; 
        display: none;
    }
    #videoPlayer {
        width: 100%;
        object-fit: cover;
        display: none;
    }
    /*
    #video-screen {
        position: relative;
        width: 100%;
        object-fit: cover;
        /*padding-bottom:  56.25%; */ /* 16:9 aspect ratio */
        /*overflow: hidden;
        display: none;
    }*/

    #live-container {
        width: 100%;
        height: auto;
        margin: 1em auto;
        display: none;
    }
    #song-visualizer {
        width: 100%;
        height: auto;
        margin: 0 auto;
        display: none;
        z-index: 6;
        pointer-events: none;
    }
    #song-visualizer-container {
        position: relative;
        /*
        width:400px;
        height: 225px;
        */
        width:100%;
        height: auto;
        aspect-ratio: 16 / 9;;
        overflow: hidden;
        background-color: lightslategray;
        border: rgb(243, 32, 49) solid 2px;
    }
    #radio-page{
        display: flex;
        flex-direction: column;
    }

    #radio-container{
        width: 100%;
        display:flex;
        flex-direction: column;
        margin: 1em auto;
    }
    .playlist-title{
        text-transform: uppercase;
        font-family: "Audiowide", sans-serif;
    }
    #the-big-screen {
        position: relative;
        /*
        width:400px;
        height: 225px;
        */
        width:60%;
        height: auto;
        aspect-ratio: 16 / 9;;
        min-height: 225px;
        min-width: 400px;
        overflow: hidden;
        background-color: lightslategray;
        border: rgb(243, 32, 49) solid 2px;
        margin: 0 auto;
    }
    #the-big-screen iframe {
        width: 100%;
        aspect-ratio: 16 / 9;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%); /* Centers the iframe perfectly */
    }
    #playlist{
        flex:1;
    }
    #controls-flexbox{
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .controls { 
        display: flex; 
        gap: 10px; 
        justify-content: center;
    }

    .control-btn { 
        flex: 1; 
        padding: 10px; 
        border: none; 
        border-radius: 5px; 
        background: #333; 
        color: white; 
        cursor: pointer; 
        font-weight: bold;
        text-transform: uppercase; 
        font-family: "Audiowide", sans-serif;
    }
    .control-btn-on{
        background-color: rgb(243, 32, 49);
    }

    .control-btn:hover { 
        /*background: rgb(149, 30, 240); */
    }

    .img-btn { 
        background:none;
        border:none;
        cursor:pointer;
        padding: 0;
    }
    .img-btn img {
        display: block;
        margin: 0 auto;
        width: 80%;
        height: auto;
    }

    .btn-off {
        /*background: gray;*/
        filter: grayscale(100%);
    }
    .btn-on:hover {
        /*background: gray;*/
    }
    .song-art { 
        width: 100%;
        height: auto;
    }
    #share-button{
        width:3em;
        height: auto;
        cursor: pointer;
    }
    #volume-control {
        position: relative;
        display: flex;
        align-items: center;
    }
    #volume-toggle-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15em;
        background: #333;
        color: #fff;
        border: none;
        border-radius: 8px;
        width: 2.2em;
        height: 2.2em;
        padding: 0;
    }
    #volume-slider-wrap {
        position: absolute;
        bottom: calc(100% + 8px);
        right: 0;
        background: rgba(0, 0, 0, 0.9);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 10px;
        padding: 0.5em 0.75em;
        z-index: 30;
        min-width: 140px;
    }
    #volume-slider {
        width: 100%;
        margin: 0;
        accent-color: rgb(243, 32, 49);
    }
    .song-description {
        color: #333;
        font-weight: 600;
        padding-bottom: 1em;
    }
    .playlist {
        max-width: 100%;
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 1em;
        overflow-x: auto;
        overflow-y: hidden;
        scroll-behavior: smooth;
        margin-bottom: 20px;
        padding: 0.5em 2.75em 1em;
    }
    .playlist-scroll-shell {
        position: relative;
    }
    .playlist-scroll-arrow {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 5;
        width: 2em;
        height: 2em;
        border: none;
        border-radius: 999px;
        background: rgba(51, 51, 51, 0.9);
        color: white;
        cursor: pointer;
        font-size: 1.3em;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .playlist-scroll-arrow.left {
        left: 0.3em;
    }
    .playlist-scroll-arrow.right {
        right: 0.3em;
    }
    .playlist-scroll-arrow:disabled {
        opacity: 0.35;
        cursor: default;
    }
    .song-item, .episode-item, .video-item { 
        font-family: "Handjet", sans-serif;
        color:white; 
        padding: .5em; 
        margin: 0;
        background: #333; 
        width: 12%;
        min-width: 180px;
        flex: 0 0 180px;
        cursor: pointer; 
        display: flex; 
        flex-direction: column;
        justify-content: center;
        align-items: center;
        color:white;
        border-radius: 10px;
    }
    .song-item:hover, .episode-item:hover { color: rgb(243, 32, 49); }
    .song-item.active, .episode-item.active { background: rgb(243, 32, 49); color: white; }
    .song-item span{
        text-align: center;
    }
    .song-item-art{
        width: 80%;
        height: auto;
    }
    .song-item-title{
        font-size: 0.8em;
        text-align: center;
    }
    #player-banner{
        width: 100%;
        display: none;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        background-color: rgb(243, 32, 49);
        padding: 0.5em 1em;
        border-top: .8em solid #333;
    }
    #player-banner .song-info{
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
    #player-banner .song-info span{
        margin: 0 0.5em;
    }
    #audio-duration-bar {
        width: 85%;
        display: flex;
        align-items: center;
        gap: 0.75em;
        color: #fff;
        margin-top: 0.35em;
        font-family: "Audiowide", sans-serif;
        font-size: 0.85em;
    }
    #audio-duration-bar #audio-progress {
        flex: 1;
        width: auto;
        margin: 0;
        accent-color: #333;
    }
    #audio-current-time,
    #audio-total-time {
        min-width: 2.7em;
        text-align: center;
    }

    /*.download-btn { background: #28a745; padding: 8px 15px; font-size: 12px; }
    .download-btn:hover { background: #218838; }*/
    .progress { margin: 10px 0; }
    input[type="range"] { width: 100%; }
    /* Comments */
    #share-iframe {
        width: 100%;
        height: 100px;
    }
    #share-url {
        width: 100%;
        height: 30px;
    }
    #close-share-modal {
        color: lightgray;
    }

    #social-share-buttons {
        display: flex;
        gap: 0.5em;
    }
    #audio-progress-wrap {
        position: relative;
        display: inline-block;
        width: 100%;
    }

    #audio-progress-wrap #audio-progress {
        width: 100%;
    }

    #timestamp-markers {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
    }

    .timestamp-marker {
        position: absolute;
        top: 15%;
        width: 2px;
        height: 70%;
        background: #ffd84a;
        box-shadow: 0 0 3px rgba(255, 216, 74, 0.85);
    }

    #episode-timestamps-list {
        max-height: 50vh;
        overflow-y: auto;
    }

    .episode-timestamp-row {
        margin-bottom: 8px;
    }

    .episode-timestamp-link {
        width: 100%;
        text-align: left;
        cursor: pointer;
    }

    @media only screen and (max-width: 768px) {
        #player-banner{
            gap:.15em;
            padding:.5em;
            flex-wrap: wrap;

        }
        .song-info{
            width: 100%;
        }
        .controls{
            margin:0;
            gap:.1em;
        }
        #controls-flexbox{
            width:70%;
        }
        .img-btn { 
            background:none;
            border:none;
            cursor:pointer;
            padding: 0;
        }
        .img-btn img {
            width: 100%;
        }
        .song-button, #add-to-favorites-button, #main-comment-button, #remove-from-favorites-button, #share-button {
            width: 10%;
        }
        #volume-toggle-button {
            width: 2em;
            height: 2em;
            font-size: 1em;
        }
        #volume-slider-wrap {
            right: -10px;
            min-width: 120px;
        }
        #audio-duration-bar {
            width: 90%;
            font-size: 0.75em;
            gap: 0.5em;
        }

        #the-big-screen {
            width: 100%;
            height: auto;
            aspect-ratio: 16 / 9;
            min-height: 0;
            min-width: 0;
        }
        .playlist { max-height: unset; }
        .song-title { font-size: 1em; flex-grow: 1; }
        #song-art { width: 15%; }
        .song-art { width: 100%; height: auto; }
        /*
        .control-btn { padding: 8px; font-size: 14px; width: 15%; }
        */
        .container { padding: 0; }
        .controls{
            gap: auto;
        }
        .control-btn{
            padding:1em;
            width: 100%;
        }
        #top-menu{
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .playlist {
            padding-left: 2.25em;
            padding-right: 2.25em;
        }
        .playlist-scroll-arrow {
            width: 1.75em;
            height: 1.75em;
            font-size: 1.1em;
        }
    }

    /* Textarea character counter */
    .char-count {
        font-size: 12px;
        color: #ddd;
        margin-top: 6px;
    }
    .char-count.over { color: #ff6b6b; font-weight: bold; }

</style>