<?php if (empty($legacyPublicNav)): ?>
<style>
    .active-page a{
        color: rgb(243, 32, 49);
    }

    nav {
        color: #fff;
        padding: 1rem;
    }

    nav ul {
        list-style: none;
        display: flex;
        justify-content: space-around;
    }

    nav ul li {
        margin: 0 1rem;
    }

    nav ul li a {
        color: #fff;
        text-decoration: none;
        padding: 0.5rem 0;
        transition: color 0.3s;
        text-transform: uppercase;
        font-family: "Audiowide", sans-serif;
    }

    nav ul li.nav-item-has-submenu {
        position: relative;
    }

    nav ul li .nav-submenu {
        list-style: none;
        display: none;
        position: absolute;
        left: 0;
        top: 100%;
        min-width: 220px;
        background: rgba(25, 25, 25, 0.98);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 6px;
        padding: .5rem .75rem;
        margin-top: .35rem;
        z-index: 1200;
        flex-direction: column;
        align-items: flex-start;
        justify-content: flex-start;
        gap: .15rem;
        box-shadow: 0 8px 18px rgba(0,0,0,.35);
    }

    nav ul li .nav-submenu li {
        margin: 0;
        padding: 0;
        width: 100%;
        text-align: left;
    }

    nav ul li .nav-submenu li a {
        display: block;
        width: 100%;
        padding: .35rem 0;
        font-size: .92em;
        text-transform: uppercase;

    }

    nav ul li.nav-item-has-submenu.open > .nav-submenu {
        display: flex;
    }

    nav ul li.nav-item-has-submenu > a.submenu-toggle::after {
        content: "▾";
        margin-left: .4rem;
        font-size: .9em;
    }

    nav ul li a:hover {
        color: #555;
    }

    nav ul li#active a {
        color: rgb(243, 32, 49);
    }
    .nav-button {
        display: none;
        width: 4em;
        height: auto;
        cursor: pointer;
    }
    @media only screen and (max-width: 768px) {
        .page { padding: .4em; }
        nav ul {
            flex-direction: column; 
            align-items: center;
            display: none;
            text-align: center;
            width: 100%;
        }

        nav ul li {
            margin: 0 auto;
            padding: 1em;
        }

        .nav-button {
            display: block;
            margin: 0 auto;
            border: none;
            cursor: pointer;
        }

        nav ul li .nav-submenu {
            position: static;
            min-width: 0;
            width: 100%;
            margin-top: .35rem;
            align-items: center;
            text-align: center;
        }

        nav ul li .nav-submenu li {
            text-align: center;
        }
    }
</style>
<?php endif; ?>
<script>
    const urlParams = new URLSearchParams(window.location.search);
    var selectedPage = "#radio";
    var legacyPublicNav = <?php echo !empty($legacyPublicNav) ? 'true' : 'false'; ?>;
    $(document).ready(function(){
        const urlParams = new URLSearchParams(window.location.search);
        setUpNav();
        if(!urlParams.has('share')){
            $('#home-page').css('display', 'flex');
        }
    });
    function setUpNav(){
        //$('.modal').css('display', 'none');
        $('#navigation').empty();
        const links = [
            { text: 'Radio', url: '#radio' },
            //{ text: 'Archives', url: 'archives.html' },
            //{ text: 'Upcoming', url: 'upcoming.html' },
            //{ text: 'News', url: 'news.html' },
            //{ text: 'Playlist', url: '#playlist' },
            //{ text: 'Platforms', url: 'platforms.html' },
            { text: 'About', url: '#about' },
            { text: 'Submit', url: '#submit' },
            { text: 'Subscribe', url: '#subscribe' },
            { text: 'Sign In', url: '#login'}
        ];
        if (!legacyPublicNav) links.splice(1, 0, { text: 'Interviews', url: '#interviews' });
        if (loggedIn === true) {
            links[links.length - 1] = { text: 'My Profile', url: '#myprofile' };
            links[links.length] = { text: 'Logout', url: '#logout' };
        }
        // Generate navigation
        const $nav = $('<nav></nav>');
        const $ul = $('<ul></ul>');
        links.forEach(link => {
            var $li = $('<li></li>');
            if(selectedPage === link.url || (link.url === '#submit' && selectedPage.indexOf('#submit') === 0)){
                $li = $('<li class="active-page"></li>');
            }else{
                $li = $('<li></li>');
            }
            if(link.url === '#submit' && !legacyPublicNav){
                $li.addClass('nav-item-has-submenu');
                const $subul = $('<ul class="nav-submenu"></ul>');
                $subul.append('<li><a href="#submit-music-artist">Music Artist</a></li>');
                $subul.append('<li><a href="#submit-content-creator">Content Creator</a></li>');
                $subul.append('<li><a href="#submit-brand-partnership">Brand Partnership</a></li>');
                $subul.append('<li><a href="#submit-short-film">Short Film</a></li>');
                const $a = $('<a class="submenu-toggle" aria-expanded="false"></a>').text(link.text).attr('href', link.url);
                $li.append($a);
                $li.append($subul);
                $ul.append($li);
                return;
            }
            const $a = $('<a></a>').text(link.text).attr('href', link.url);
            $li.append($a);
            $ul.append($li);
        });

        $nav.append($ul);
        $('#navigation').append($nav);
        // Handle navigation clicks
        $nav.off('click').on('click', 'a', function(e) {
            e.preventDefault();
            var $clicked = $(this);
            if ($clicked.hasClass('submenu-toggle')) {
                var $parentLi = $clicked.closest('.nav-item-has-submenu');
                var willOpen = !$parentLi.hasClass('open');
                $nav.find('.nav-item-has-submenu').removeClass('open').find('.submenu-toggle').attr('aria-expanded', 'false');
                if (willOpen) {
                    $parentLi.addClass('open');
                    $clicked.attr('aria-expanded', 'true');
                }
                return;
            }

            $nav.find('.nav-item-has-submenu').removeClass('open').find('.submenu-toggle').attr('aria-expanded', 'false');
            const target = $(this).attr('href');
            if (target === '#login') {
                $('#login-modal').css('display', 'flex');
                return;
            } else if (target === '#logout') {
                $.ajax({
                    url: 'php/functions/user-logout.php',
                    method: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        PublicCsrf.setToken(response.csrfToken);
                        loggedIn = false;
                        loggedInUser = null;
                        userProfile = null;
                        setUpNav();
                        if (typeof resetComments === 'function') resetComments();
                        if (typeof loadComments === 'function' && typeof currentSong !== 'undefined' && currentSong) loadComments(currentSong.postid);
                    },
                    error: function(xhr) {
                        alert((xhr.responseJSON && xhr.responseJSON.message) || 'Unable to log out. Please try again.');
                    }
                });
                return;
            }
            selectedPage=target;
            if (target === '#radio' || target === '#playlist') {
                $('.page').css('display', 'none');
                $('#radio-page').css('display', 'flex');
                if (legacyPublicNav && target === '#radio' && typeof showEpisodes === 'function') showEpisodes();
                if (legacyPublicNav && target === '#playlist' && typeof showPlaylist === 'function') showPlaylist();
                setUpNav();
            } else if (target === '#interviews') {
                $('.page').css('display', 'none');
                $('#interviews-page').css('display', 'flex');
                setUpNav();
            } else if (target === '#myprofile') {
                showProfile();
                setUpNav();
            } else if (target === '#submit') {
                $('.page').css('display', 'none');
                $('#submissions-page').css('display', 'flex');
                setUpNav();
            } else if (target === '#submit-music-artist') {
                $('.page').css('display', 'none');
                $('#submissions-page').css('display', 'flex');
                setUpNav();
            } else if (target === '#submit-short-film') {
                $('.page').css('display', 'none');
                $('#submissions-short-films-page').css('display', 'flex');
                setUpNav();
            } else if (target === '#submit-brand-partnership') {
                $('.page').css('display', 'none');
                $('#submissions-brand-partnerships-page').css('display', 'flex');
                setUpNav();
            } else if (target === '#submit-content-creator') {
                $('.page').css('display', 'none');
                $('#submissions-content-creators-page').css('display', 'flex');
                setUpNav();
            } else if (target === '#subscribe') {
                $('.page').css('display', 'none');
                $('#subscribe-page').css('display', 'flex');
                setUpNav();
            } else if (target === '#about') {
                $('.page').css('display', 'none');
                $('#about-page').css('display', 'flex');
                setUpNav();
            } else {
                window.location.href = target;
            }
        });
        $('header').off('click.publicNav', '.nav-button').on('click.publicNav', '.nav-button', function() {
            var $menu = $('#navigation nav > ul');
            if($menu.css('display') === 'flex'){
                $menu.css('display', 'none');
            }else{
                $menu.css('display', 'flex');
            }
        });
        function userModal(){
            if(urlParams.get('a') === 'login'){
                $('#login-modal').css('display', 'flex');
            }else if(urlParams.get('a') === 'register'){
                $('#signup-modal').css('display', 'flex');   
            }else if(urlParams.get('a') === 'forgot'){
                $('#forgot-password-modal').css('display', 'flex');   
            }else if(urlParams.get('a') === 'registered'){
                //$('#signup-modal').css('display', 'flex');
                //$('#signup-form').css('display', 'none');
            }
        }
        userModal();
    }
</script>