<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<script>
const urlParams = new URLSearchParams(window.location.search);
var selectedPage = '#dashboard';

$(document).ready(function() {
    setUpNav();
    $('.page').css('display', 'none');
    $('#dashboard-page').css('display', 'flex');
});

function setUpNav() {
    var isAdmin = !!loggedInUser && Number(itpaa) >= 4;
    var links = [
        { text: 'Episodes', url: '#episodes', page: '#episodes-management-page' },
        { text: 'Mixtapes', url: '#mixtapes', page: '#mixtapes-management-page' },
        { text: 'Interviews', url: '#interviews', page: '#interviews-management-page' },
        { text: 'Playlist', url: '#playlist', page: '#playlist-management-page' },
        { text: 'Youtube', url: '#youtube', page: '#youtube-management-page' },
        { text: 'Live', url: '#live', page: '#live-management-page' },
        { text: 'Submissions', url: '#submissions', page: '#submissions-management-page' },
        { text: 'Mailing', url: '#mailing', page: '#mailing-management-page' },
        { text: 'Player', url: '#radio', page: '#player-page' },
        { text: 'Users', url: '#users', page: '#users-management-page' }
        //{ text: 'Catalog', url: '#catalog', page: '#catalog-management-page' }
    ];
    if (isAdmin) links.push({ text: 'Logout', url: '#logout' });

    var $nav = $('<nav></nav>');
    var $ul = $('<ul></ul>');
    links.forEach(function(link) {
        var $li = $('<li></li>');
        if (selectedPage === link.url) $li.addClass('active-page');
        $li.append($('<a></a>').text(link.text).attr('href', link.url));
        $ul.append($li);
    });
    $nav.append($ul);
    $('#navigation').empty().append($nav);

    $nav.on('click', 'a', function(e) {
        e.preventDefault();
        var target = $(this).attr('href');
        if (target === '#logout') {
            $.ajax({
                url: 'php/functions/user-logout.php',
                method: 'POST',
                success: function() { window.location.replace(window.location.pathname); }
            });
            return;
        }
        if (target === '#login') {
            $('#login-modal').css('display', 'flex');
            return;
        }
        var link = links.find(function(item) { return item.url === target; });
        var page = target === '#dashboard' ? '#dashboard-page' : link && link.page;
        if (page) {
            selectedPage = target;
            $('.page').css('display', 'none');
            $(page).css('display', 'flex');
            setUpNav();
        } else {
            window.location.href = target;
        }
    });

    $('header').off('click.adminNav', '.nav-button').on('click.adminNav', '.nav-button', function() {
        var $menu = $('#navigation nav > ul');
        var opening = $menu.css('display') !== 'flex';
        $menu.css('display', opening ? 'flex' : 'none');
        $(this).attr('aria-expanded', opening ? 'true' : 'false');
    });
    $('header .nav-button').attr('aria-expanded', 'false');
    $('#navigation').css('display', isAdmin ? 'flex' : 'none');
    $('#admin-login-form').css('display', isAdmin ? 'none' : 'flex');
}
</script>