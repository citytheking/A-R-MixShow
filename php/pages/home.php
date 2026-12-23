<style>
    #home-container {
        width: 100%;
        margin: 0 auto;
        text-align: center;
        overflow-x: auto;
    }
    #home-tab {
        font-size: 1em;
        font-weight: bold;
        color: #fff;
        background-color: red;
        padding: .3em;
    }
    #latest-episode {
        background-color: rgba(0, 0, 0, 0.7);
        min-height: 50em;
    }
    #latest-episode h2 {
        margin-top: 0;
        color: #fff;
        background-color: rgba(0, 0, 0, 0.5);
    }
    #latest-episode p{
        color: #fff;
        background-color: rgba(0, 0, 0, 0.5);
        padding: 0.2em;
    }
    #play-latest-episode {
        margin-top: 10px;
        padding: 10px 20px;
        font-size: 16px;
        cursor: pointer;
    }
</style>
<div id="home-tab"></div>
<div id="home-container">
    
</div>
<script>
    var liveEmbed = '';
    var liveIsOn = false;
    var latestEpisode;
    $(document).ready(function() {
        $.ajax({
            url: 'php/functions/home-loadlivestream.php',
            method: 'GET',
            dataType: 'json',
            beforeSend: function() {
                $('#home-tab').html('Loading...');
            },
            success: function(response) {
                if(typeof response === 'object'){
                    liveIsOn = response.is_live;
                    liveEmbed = response.embed_code;
                    setupHomePage();
                } else {
                    var data = JSON.parse(response);
                    liveIsOn = data.is_live;
                    liveEmbed = data.embed_code;
                    setupHomePage();
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading livestream:', error);
            }
        });
    });
    function setupHomePage() {
        latestEpisode = (Array.isArray(episodes) && episodes.length)
            ? episodes.reduce(function(maxEpisode, episode) {
                return Number(episode.position) > Number(maxEpisode.position) ? episode : maxEpisode;
            }, episodes[0])
            : null;
        if (liveIsOn) {
            $('#home-tab').html('Live Now');
            var frame = PublicSafety.livestreamFrame(liveEmbed);
            $('#home-container').empty();
            if (frame) $('#home-container').append(frame);
            else $('#home-container').text('Live stream unavailable.');
        } else {
            $('#home-tab').html('Latest Episode');
            var $home = $('#home-container').empty();
            if (!latestEpisode) {
                $home.text('No episodes available.');
                return;
            }
            var $episode = $('<div id="latest-episode"></div>').attr({'data-id': latestEpisode.id, 'data-postid': latestEpisode.postid})
                .css({backgroundSize: 'cover', backgroundPosition: 'center', color: 'white'});
            var art = PublicSafety.safeUrl(latestEpisode.cover_art);
            if (art) $episode.css('background-image', 'url(' + JSON.stringify(art) + ')');
            $episode.append($('<h2 id="latest-episode-title"></h2>').text(latestEpisode.name));
            $episode.append($('<p id="latest-episode-description"></p>').text(latestEpisode.description));
            $episode.append($('<button id="play-latest-episode">Play Now</button>').attr({'data-id': latestEpisode.id, 'data-postid': latestEpisode.postid}));
            $home.append($episode);
        }
    }
    $(document).on('click', '#play-latest-episode', function() {
        songs = episodes;
        currentSong = latestEpisode;
        checkCurrentSong(currentSong);
        playCurrentSong(true);
    });

</script>