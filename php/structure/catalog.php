<?php
require_once __DIR__ . '/admin-auth.php';
requireAdmin();
?>
    <div id="catalog-controls" class="controls">
        <button class="control-btn" id="toggle-episodes">Show Episodes</button>
        <button class="control-btn" id="toggle-playlist">Show Playlist</button>
        <button class="control-btn" id="toggle-videos">Show Videos</button>
    </div>

    <div id="episodes-catalog" class="catalog-section">
        <h2>Cataloged Episodes</h2>
        <ul>
            <?php
            $stmt = $pdo->query('SELECT id, title FROM episodes WHERE cataloged = 1');
            $episodes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($episodes as $episode) {
                echo '<li>' . htmlspecialchars($episode['title']) . 
                        ' <button class="uncatalog-episode" data-id="' . $episode['postid'] . '">Uncatalog</button>' . 
                        ' <button class="delete-episode" data-id="' . $episode['postid'] . '">Delete</button></li>';
            }
            ?>
        </ul>
    </div>

    <div id="playlist-catalog" class="catalog-section" style="display:none;">
        <h2>Cataloged Playlist Songs</h2>
        <ul>
            <?php
            $stmt = $pdo->query('SELECT id, title FROM playlist WHERE cataloged = 1');
            $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($songs as $song) {
                echo '<li>' . htmlspecialchars($song['title']) . 
                        ' <button class="uncatalog-song" data-id="' . $song['postid'] . '">Uncatalog</button>' . 
                        ' <button class="delete-song" data-id="' . $song['postid'] . '">Delete</button></li>';
            }
            ?>
        </ul>
    </div>

    <div id="videos-catalog" class="catalog-section" style="display:none;">
        <h2>Cataloged YouTube Videos</h2>
        <ul>
            <?php
            $stmt = $pdo->query('SELECT id, title FROM videos WHERE cataloged = 1');
            $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($videos as $video) {
                echo '<li>' . htmlspecialchars($video['title']) . 
                    ' <button class="uncatalog-video" data-id="' . $video['postid'] . '">Uncatalog</button>' . 
                    ' <button class="delete-video" data-id="' . $video['postid'] . '">Delete</button></li>';
            }
            ?>
        </ul>
</div>

<script>
    $(document).ready(function() {
        $('#toggle-episodes').click(function() {
            $('.catalog-section').hide();
            $('#episodes-catalog').show();
        });
        $('#toggle-playlist').click(function() {
            $('.catalog-section').hide();
            $('#playlist-catalog').show();
        });
        $('#toggle-videos').click(function() {
            $('.catalog-section').hide();
            $('#videos-catalog').show();
        });

        $(document).on('click', '.uncatalog-episode', function() {
            var episodeId = $(this).data('id');
            $.post('php/functions/uncatalog.php', { id: episodeId, type: 'episodes' }, function(response) {
                urlParams.set('a', '#episodes');
                urlParams.set('i', '#episode-edit-message');
                urlParams.set('m', response);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            });
        });

        $(document).on('click', '.delete-episode', function() {
            var episodeId = $(this).data('postid');
            if (confirm('Are you sure you want to delete this episode? This action cannot be undone.')) {
                $.post('php/functions/delete.php', { id: episodeId, type: 'episodes' }, function(response) {
                    urlParams.set('a', '#catalog');
                    urlParams.set('i', '#catalog-message');
                    urlParams.set('m', response);
                    // 3. Assign it back to window.location to reload the page
                    window.location.search = urlParams.toString();
                });
            }
        });

        $(document).on('click', '.uncatalog-song', function() {
            var songId = $(this).data('postid');
            $.post('php/functions/catalog-uncatalog.php', { id: songId, type: 'playlist' }, function(response) {
                urlParams.set('a', '#playlist');
                urlParams.set('i', '#song-edit-message');
                urlParams.set('m', response);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            });
        });

        $(document).on('click', '.delete-song', function() {
            var songId = $(this).data('postid');
            if (confirm('Are you sure you want to delete this song? This action cannot be undone.')) {
                $.post('php/functions/delete.php', { id: songId, type: 'playlist' }, function(response) {
                    urlParams.set('a', '#playlist');
                    urlParams.set('i', '#song-edit-message');
                    urlParams.set('m', response);
                    // 3. Assign it back to window.location to reload the page
                    window.location.search = urlParams.toString();
                });
            }
        });

        $(document).on('click', '.uncatalog-video', function() {
            var videoId = $(this).data('postid');
            $.post('php/functions/catalog-uncatalog.php', { id: videoId, type: 'videos' }, function(response) {
                urlParams.set('a', '#catalog');
                urlParams.set('i', '#video-edit-message');
                urlParams.set('m', response);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            });
        });

        $(document).on('click', '.delete-video', function() {
            var videoId = $(this).data('postid');
            if (confirm('Are you sure you want to delete this video? This action cannot be undone.')) {
                $.post('php/functions/delete.php', { id: videoId, type: 'videos' }, function(response) {
                    urlParams.set('a', '#youtube');
                    urlParams.set('i', '#video-edit-message');
                    urlParams.set('m', response);
                    // 3. Assign it back to window.location to reload the page
                    window.location.search = urlParams.toString();
                });
            }
        });
    });
</script>