const urlParams = new URLSearchParams(window.location.search);
var selectedPage = "#dashboard";
$(document).ready(function() {
    setUpNav();
    $('#dashboard-page').css('display', 'flex');
    $('.page').css('display', 'none');
    $('#dashboard-page').css('display', 'flex');
});
  
function setUpNav(){
    //$('.modal').css('display', 'none');
    $('#navigation').empty();
    const links = [
        { text: 'Episodes', url: '#episodes' },
        { text: 'Mixtapes', url: '#mixtapes' },
        { text: 'Interviews', url: '#interviews' },
        { text: 'Playlist', url: '#playlist' },
        { text: 'Youtube', url: '#youtube' },
        { text: 'Live', url: '#live' },
        { text: 'Submissions', url: '#submissions' },
        { text: 'Mailing', url: '#mailing' },
        { text: 'Player', url: '#radio' },
        { text: 'Users', url: '#users' },
        { text: 'Catalog', url: '#catalog' }
    ];
    if (loggedIn === true) {
        //links[links.length - 1] = { text: 'My Profile', url: '#myprofile' };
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
        if (target === '#playlist') {
            $('.page').css('display', 'none');
            $('#playlist-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#mixtapes') {
            $('.page').css('display', 'none');
            $('#mixtapes-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#interviews') {
            $('.page').css('display', 'none');
            $('#interviews-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#episodes') {
            $('.page').css('display', 'none');
            $('#episodes-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#youtube') {
            $('.page').css('display', 'none');
            $('#youtube-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#live') {
            $('.page').css('display', 'none');
            $('#live-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#submissions') {
            $('.page').css('display', 'none');
            $('#submissions-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#mailing') {
            $('.page').css('display', 'none');
            $('#mailing-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#users') {
            $('.page').css('display', 'none');
            $('#users-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#radio') {
            $('.page').css('display', 'none');
            $('#player-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#catalog') {
            $('.page').css('display', 'none');
            $('#catalog-management-page').css('display', 'flex');
            setUpNav();
        } else if (target === '#dashboard') {
            $('.page').css('display', 'none');
            $('#dashboard-page').css('display', 'flex');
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
    if(!loggedInUser || itpaa < 4){
        $('#navigation').remove();
        $('#admin-login-form').css('display', 'flex');
    } else {
        $('#navigation').css('display', 'flex');
        $('#admin-login-form').css('display', 'none');
    }
}