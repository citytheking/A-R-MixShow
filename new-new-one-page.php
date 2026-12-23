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
    <!--<link rel="stylesheet" href="css/page.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/comments.css">-->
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
    <?php include 'main-css.php'; ?>
    <style>
        /* Header styles */
        header {
            background: black;
            color: #fff;
            padding: 1rem;
            padding-bottom: 0;
            justify-content: space-between;
            align-items: center;
        }
        #header-banner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding:1rem;
        }
        .site-title {
            font-size: 1.5rem;
            font-weight: bold;
            display: inline-block;
            color: white;
        }
        .header-logo {
            width: 10em;
            display: inline-block;
            cursor: pointer;
        }
        .header-logo-container {
            width: 100%;
            height: auto;
        }
        a#call-in-button {
            display: inline-block;
            padding: 0.5rem 1rem;
            background-color: rgb(243, 32, 49);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        /* Responsive styles */
        @media only screen and (max-width: 768px) {
            .edit-section{
                padding: .5rem;
                width:100%;
                margin: 0;
            }
            #header-banner {
                padding: 1em 0.1em;
            }
            #site-title {
                font-size: .6rem;
            }
            .header-logo{
                width: 15%;
            }
            a#call-in-button {
                margin: 0 .1em;
                padding: 0.3rem 0.5rem;
                font-size: 0.8rem;
            }
        }

    </style>
    <header>
        <div id="header-banner">
        <img class="header-logo" src="images/logo.png" alt="The Street A&R Mixshow Logo">
        <div class="site-title">The Street A&R Mixshow</div>
        <a id="call-in-button" href="tel:+13474632841">Call In</a>
        <img class="nav-button" src="images/buttons/menu-button.png" alt="Menu">
        </div>
        <section id="navigation" class="page-section">
        
        </section>
    </header>
    <!-- Modal overlay for modals -->
    <div id="modal-overlay" class="modal-overlay" style="display:none;"></div>
    <script>
        function syncModalOverlay(){
            var hasVisibleModal = $('.modal:visible').length > 0;
            var display = hasVisibleModal ? 'flex' : 'none';
            if ($('#modal-overlay').css('display') !== display) $('#modal-overlay').css('display', display);
        }

        $(document).ready(function(){
            syncModalOverlay();

            // Close modals when clicking overlay
            $('#modal-overlay').click(function(){
                var $modal = $('.modal:visible').last();
                var $close = $modal.find('.close-button').first();
                if ($close.length) $close.trigger('click');
                syncModalOverlay();
            });

            // Keep overlay in sync whenever modal visibility changes
            var modalObserver = new MutationObserver(function(){
                syncModalOverlay();
            });
            modalObserver.observe(document.body, {
                subtree: true,
                childList: true,
                attributes: true,
                attributeFilter: ['style', 'class']
            });

            // Fallback for any direct show/hide calls
            $(document).on('click', '.close-button', function(){
                setTimeout(syncModalOverlay, 0);
            });
        });
    </script>
    <?php include 'php/structure/user-modals.php' ?>
    <div id="share-modal" class="modal" style="overflow-y:auto;">
        <div class="modal-content">
            <!--<button id="close-share-modal" class="close-button">&times;</button>-->
            <span style="color:rgb(243, 32, 49)" id="close-share-modal" class="close-button">&times;</span>
            <h2 style="color:#fff;">Share This Post</h2>
            <p style="color:#fff;">Copy the URL to share this post:</p>
            <input type="text" id="share-url" readonly>
            <p style="color:#fff;">Copy the embed code to embed this post:</p>
            <textarea id="share-iframe" readonly></textarea>
            <p style="color:#fff;">Share this post on social media:</p><div id="social-share-buttons"></div>
        </div>
    </div>
    <main>
        <style>
            .page { 
                background: #f5f5f5; 
                color: #333;
                padding: 4em; 
                width: 100%; 
                box-shadow: 0 8px 16px rgba(0,0,0,0.3); 
                margin: 0 auto;
                display: flex;
                flex-direction: column;
            }
            .page-title{
                font-family: "Audiowide", sans-serif;
            }
            @media only screen and (max-width: 768px) {
                .page { padding: .4em; }
            }
        </style>
        <script>
            function showhompage(){
                $('.page').css('display', 'none');
                $('.page.ii-home').css('display', 'flex');
            }
            $(document).ready(function(){
                showhompage();
                $('.header-logo').click(function(){
                    showhompage();
                });
            });
        </script>
        <section id = "homepage-body" class="page-section">
            <div class="container">
                <div id = "home-page" class="page ii-home">
                    <?php include 'php/pages/home.php'; ?>
                </div>
                <!--end of home page-->
                <?php include 'php/structure/radio-modals.php'; ?>
                <div id="radio-page" class="page ii-home">
                    <?php include 'php/pages/radio-new.php'; ?>
                </div>
                <?php include 'php/structure/radio-banner.php'; ?>
                <!--end of radio player--> 
                <div id = "interviews-page" class="page">
                    <?php include 'php/pages/interviews.php'; ?>
                </div>
                <div id = "profile-page" class="page">
                    <?php include 'php/pages/profile.php'; ?>
                </div>
                <div id = "submissions-page" class="page ii-home">
                    <?php include 'php/pages/submissions.php'; ?>
                </div>
                <div id = "submissions-brand-partnerships-page" class="page">
                    <?php include 'php/pages/submissions-brand-partnerships.php'; ?>
                </div> 
                <div id = "submissions-content-creators-page" class="page">
                    <?php include 'php/pages/submissions-content-creators.php'; ?>
                </div>
                <div id = "submissions-short-films-page" class="page">
                    <?php include 'php/pages/submissions-short-films.php'; ?>
                </div>               
                <div id= "subscribe-page" class="page ii-home">
                    <?php include 'php/pages/subscribe.php'; ?>
                </div>
                <div id = "about-page" class="page ii-home">
                    <?php include 'php/pages/about.php'; ?>
                </div>
                <div id = "single-post-page" class="page">
                    <?php include 'php/pages/single-post.php'; ?> 
                </div>
            </div>
        </section>
        <style>
            /* Footer styles */
            footer {
                background-color: black;
                color: #fff;
                text-align: center;
                padding-top: .5em;
            }
            #tribute{
                background-color: #333;
                border: .05em solid lightgray;
                border-left: .5em solid rgb(243, 32, 49);
                padding: 1em;
                text-align: left;
                text-transform: uppercase;
                margin: .8em auto;
                width: 90%;
            }
            #tribute-rip{
                font-size: .9em;
                font-weight: bold;
                color: rgb(243, 32, 49);
                display: block;
            }
            .tribute-names{
                font-size: 1.2em;
                font-weight: bold;
                color: #fff;
                display: block;
            }
            .tribute-footer{
                font-size: .8em;
                font-weight: bold;
                color: lightgray;
                display: block;
                padding-top: .5em;
            }
            #socials {
                background-color: black;
                text-align: center;
            }
            #copyright {
                background-color:#333;
                padding: 1rem;
                text-align: center;
            }
            #copyright p {
                color: #fff;
            }
            .social {
                display: flex;
                gap: 20px;
                justify-content: center;
                background-color: black;
                padding: 3.5rem;
                text-align: center;
            }

            .social a {
                display: inline-block;
                width: 40px;
                height: 40px;
                border: 2px solid #AC1818;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #AC1818;
                text-decoration: none;
                transition: all 0.3s ease;
            }

            .social a:hover {
                background: #AC1818;
                color: white;
            }
        </style>
        <footer>
            <section id="tribute" class="page-section">
                <span id="tribute-rip">REST IN PEACE</span>
                <span class="tribute-names">IFARI &bull; 2L MELL &bull; MARZ MONEY &bull; KING CASH &bull; ZEQWAY</span>
                <span class="tribute-footer">KEEPING THEIR LIGHT SHINING</span>
            </section>
            <section id="socials" class="page-section"></section>
                
                <div class="social soical-links"> 
                    <a href="https://instagram.com/streetaandrmixshow" title="Instagram">IG</a>
                    <!--<a href="https://twitter.com/streetaandrmixshow" title="Twitter">𝕏</a>
                    <a href="#" title="YouTube">YT</a>-->
                </div>
               
                
            </section>
            <section id="copyright" class="page-section">
                <p>Young Amsterdam's Street A&R Mixshow  &bull;  Brooklyn, NY  &bull; Call In: +1 (347) - 463 - 2841  &bull; Submissions: streetaandrmixshow&zwnj;@gmail.com </p>
            </section>
            
        </footer>
    </main>
    <!--videos loaded in youtube-player.php -->
    <?php include 'php/structure/nav.php'; ?>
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