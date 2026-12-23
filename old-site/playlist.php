<?php
require_once __DIR__ . '/../php/functions/public-errors.php';
// Rest of your code
?>
<?php include 'php/databasetables.php'; ?>
<?php include 'php/userservices.php'; ?>
<!DOCTYPE html>
<html lang="en">
    <?php include 'php/loadelivestream.php'; ?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Street A&R Mixshow</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/player.css">
    <link rel="icon" href="images/logo.png" type="image/png">
    <script src="https://code.jquery.com/jquery-4.0.0.slim.min.js" integrity="sha256-8DGpv13HIm+5iDNWw1XqxgFB4mj+yOKFNb+tHBZOowc=" crossorigin="anonymous"></script>
</head>
<body>
    <header>
        <div class="site-title">The Street A&R Mixshow</div>
        <div class="header-logo-container">
            <img class="header-logo" src="images/logo.png" alt="The Street A&R Mixshow Logo">
        </div>
        <button class="nav-button">Menu</button>
        <section id="navigation" class="page-section">
        
        </section>
    </header>
    
    <?php include 'php/user-modals.php' ?>

    <main>
        <section id = "homepage-body" class="page-section">
            <div class="container">
                <!--<img src="images/logo.png" alt="Street A&R Mixshow" class="homepage-center-logo"> -->
                <div class="player" id="player">
                <h1>The Street A&R Mixshow</h1>
        
                <div class="song-info">
                    <div class="song-title">This Week's Playlist</div>
                    <!--<div class="song-artist">Artist name</div>-->
                </div>

                <video id="videoPlayer" controls></video>
                <audio id="audioPlayer" controls></audio>

                <div class="controls">
                    <button class="control-btn" id="prevBtn">Prev</button>
                    <button class="control-btn" id="playBtn">Play</button>
                    <button class="control-btn" id="pauseBtn">Pause</button>
                    <button class="control-btn" id="stopBtn">Stop</button>
                    <button class="control-btn" id="nextBtn">Next</button>
                </div>

                <div class="playlist" id="playlist"></div>
            </div>
            </div>
        </section>
        <footer>
            <section id="socials" class="page-section"></section>
                
                <div class="social soical-links"> 
                    <a href="https://instagram.com/streetaandrmixshow" title="Instagram">IG</a>
                    <!--<a href="https://twitter.com/streetaandrmixshow" title="Twitter">𝕏</a>
                    <a href="#" title="YouTube">YT</a>-->
                </div>
               
                
            </section>
            <section id="copyright" class="page-section">
                <p>&copy; 2026 The Street A&R Mixshow. All rights reserved.</p>
            </section>
            
        </footer>
    </main>
    <?php include 'php/loadplaylist.php'; ?>
    
    <script>
        var loggedIn = false;
        <?php if ($loggedIn) { echo 'loggedIn = true;'; } ?>
    </script>

    <script src="js/nav.js"></script>
    <script src="js/playlist-player.js"></script>
    <script src="js/user-services.js"></script>
    <script src="js/livestream.js"></script>
    <script src="js/app.js"></script>
</body>
</html>