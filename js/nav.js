const urlParams = new URLSearchParams(window.location.search);
var selectedPage = "#radio";
$(document).ready(function(){
    const urlParams = new URLSearchParams(window.location.search);
    setUpNav();
    $('#home-page').css('display', 'flex');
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
    if (loggedIn === true) {
        links[links.length - 1] = { text: 'My Profile', url: '#myprofile' };
        links[links.length] = { text: 'Logout', url: '#logout' };
    }
    // Generate navigation
    const $nav = $('<nav></nav>');
    const $ul = $('<ul></ul>');
    links.forEach(link => {
        var $li = $('<li></li>');
        if(selectedPage === link.url){
            $li = $('<li class="active-page"></li>');
        }else{
            $li = $('<li></li>');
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
        const target = $(this).attr('href');
        if (target === '#login') {
            $('#login-modal').css('display', 'flex');
        } else if (target === '#logout') {
            $.ajax({
                url: 'php/user-logout.php',
                method: 'POST',
                success: function(response) {
                    loggedIn = false;
                    loggedInUser = null;
                    userProfile = null;
                    setUpNav();
                    resetComments();
                    loadComments(currentSong.postid);
                }
            });
        }
        selectedPage=target;
        if (target === '#radio' || target === '#playlist') {
            $('.page').css('display', 'none');
            $('#radio-page').css('display', 'flex');
            if(target === '#radio'){
                showEpisodes();
            } else {
                showPlaylist();
            }
            setUpNav();
        } else if (target === '#myprofile') {
            showProfile();
            setUpNav();
        } else if (target === '#submit') {
            $('.page').css('display', 'none');
            $('#submissions-page').css('display', 'flex');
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
    $('header').off('click').on('click', '.nav-button', function() {
        if($('nav ul').css('display') === 'flex'){
            $('nav ul').css('display', 'none');
        }else{
            $('nav ul').css('display', 'flex');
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