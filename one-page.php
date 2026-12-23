<?php
require_once __DIR__ . '/php/functions/public-errors.php';
session_start();
require_once __DIR__ . '/php/functions/public-csrf.php';
header('Cache-Control: no-store');
// Rest of your code
?>
<?php include 'php/structure/databasetables.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="public-csrf-token" content="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>The Street A&R Mixshow</title>
    <link rel="stylesheet" href="css/page.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/player.css">
    <link rel="stylesheet" href="css/comments.css">
    <link rel="stylesheet" href="https://cloudflare.com">
    <style>
  /* Cropper container dimensions */
        .cropper-modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.85); z-index: 9999; display: none;
            align-items: center; justify-content: center; flex-direction: column;
        }
        .cropper-wrapper { max-width: 600px; max-height: 450px; margin-bottom: 15px; }
        .cropper-wrapper img { max-width: 100%; max-height: 100%; display: block; }
        .crop-btn { padding: 10px 20px; background: #28a745; color: #fff; border: none; cursor: pointer; font-size: 16px; }
    </style>
    <link rel="icon" href="images/logo.png" type="image/png">
    <script src="https://unpkg.com/dropzone@5/dist/min/dropzone.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/dropzone@5/dist/min/dropzone.min.css" type="text/css" />
    <script src="https://code.jquery.com/jquery-4.0.0.min.js" integrity="sha256-OaVG6prZf4v69dPg6PhVattBXkcOWQB62pdZ3ORyrao=" crossorigin="anonymous"></script>
    <script src="js/public-csrf.js"></script>
</head>
<body>
    <script src="https://cloudflare.com"></script>
    <header>
        <div class="site-title">The Street A&R Mixshow</div>
        <div class="header-logo-container">
            <img class="header-logo" src="images/logo-purple.png" alt="The Street A&R Mixshow Logo">
        </div>
        <img class="nav-button" src="images/buttons/menu-button.png" alt="Menu">
        <section id="navigation" class="page-section">
        
        </section>
    </header>
    <?php include 'php/structure/user-modals.php' ?>
    <div id="share-modal" class="modal">
        <div class="modal-content">
            <!--<button id="close-share-modal" class="close-button">&times;</button>-->
            <span id="close-share-modal" class="close-button">&times;</span>
            <h2>Share This Post</h2>
            <p>Copy the URL to share this post:</p>
            <input type="text" id="share-url" readonly>
            <p>Copy the embed code to embed this post:</p>
            <textarea id="share-iframe" readonly></textarea>
            <p>Share this post on social media:</p><div id="social-share-buttons"></div>
        </div>
    </div>
    <main>
        <section id = "homepage-body" class="page-section">
            <div class="container">
                <!--<img src="images/logo.png" alt="Street A&R Mixshow" class="homepage-center-logo"> -->
                <div id="radio-page" class="page">
                    <?php include 'php/pages/radio.php'; ?>
                </div>
                <!--end of radio player--> 
                <div id = "about-page" class="page">
                    <?php include 'php/pages/about.php'; ?>
                </div>
                <div id = "profile-page" class="page">
                    <?php include 'php/pages/profile.php'; ?>
                </div>
                <div id = "submissions-page" class="page">
                    <?php include 'php/pages/submissions.php'; ?>
                </div>
                <div id= "subscribe-page" class="page">
                    <?php include 'php/pages/subscribe.php'; ?>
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
    <!--videos loaded in youtube-player.php -->
    <?php $legacyPublicNav = true; include 'php/structure/nav.php'; unset($legacyPublicNav); ?>
    <script>
        function userModal(){
            if(urlParams.get('a') === 'login'){
                $('#login-modal').show();
            }else if(urlParams.get('a') === 'register'){
                $('#signup-modal').show();
            }else if(urlParams.get('a') === 'registered'){
                $('#signup-modal').show();
                $('signup-form').hide();
            }
        }
    </script>
    <?php include 'php/structure/comments.php'; ?>
    <script src="js/app.js"></script>
</body>
</html>