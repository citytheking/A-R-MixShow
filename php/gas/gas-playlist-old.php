<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<div id="edit-song-modal" class="modal edit-modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <h2>Edit Song</h2>
        <form id="edit-song-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editsong"; ?>" enctype="multipart/form-data">
            <input type="hidden" name="edit_id" id="edit_id" value="">
            <input type="text" name="new_name" id="new_name" placeholder="New Song Title"><br/>
            <button name="editplaylist" type="submit">Submit Edit</button>
        </form>
    </div>
</div>
<script>
    function createsongeditForm(songId, currentTitle, currentArtist) {
        $('#song_edit_id').val(songId);
        $('#new_name').val(currentTitle);
        $('#edit-song-modal').show();
        // Initialize Dropzone for cover art and song file
        new Dropzone('#songart-dropzone', { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'image/*' });
        new Dropzone('#songfile-dropzone', { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'audio/*' });
    }
    $(document).ready(function() {
        $(document).on('click', '.edit-song-button', function() {
            $('#edit-song-modal').show();
            var songId = $(this).data('id');
            var currentTitle = playlist.find(s => s.id == songId).name;
            var currentArtist = playlist.find(s => s.id == songId).artist;
            $('#edit_id').val(songId);
            $('#new_name').val(currentTitle);
        });
        $(document).on('click', '.close-button', function() {
            $('#edit-song-modal').hide();
        });
    });
    $(document).on('click', '.edit-song-button', function() {
        $('#edit-song-modal').show();
        var songId = $(this).data('id');
        var currentTitle = playlist.find(s => s.id == songId).name;
        var currentArtist = playlist.find(s => s.id == songId).artist;
        createsongeditForm(songId, currentTitle, currentArtist);
    });
    $(document).on('click', '.cancel-song-edit-button', function() {
        var thisId = $(this).data('id');
        $('#edit-form-' + thisId).remove();
        $(this).remove();
        $('#edit-song-modal').hide();
    });
    $(document).on('submit', '#edit-song-form', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        $.ajax({
            type: 'POST',
            url: 'php/gas/gas-episodes-functions.php',
            data: formData,
            success: function(response) {
                // Handle success, maybe update the episode list or show a message
                location.reload(); // Reload to reflect changes
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + status + " - " + error);
                console.error("Response Text: " + xhr.responseText);
            }
        });
    });
</script>
<div class="page" id="playlist-management-page">
    <form class="edit-section" id="song-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=uploadsong"; ?>" enctype="multipart/form-data">
        <h2>Edit Playlist</h2>
        <input class="form-text-input" type="text" name="title" placeholder="Song Title" required><br/>
        <input class="form-text-input" type="text" name="artist" placeholder="Artist Name" required><br/>
        Cover Art: <br/>
        <div id="songart-dropzone" class="dropzone"></div>
        Song File: <br/>
        <div id="songfile-dropzone" class="dropzone"></div>
        <button name="playlist_upload" type="submit">Upload Song</button>
        <?php if (isset($playlistuploadMessage)) {
            echo '<span class="form-message">' . $playlistuploadMessage . '</span><br/>';
        } ?>
    </form>

    <form class="edit-section gas-item-list" id="song-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editsong"; ?>" enctype="multipart/form-data">
        <?php
        $stmt = $pdo->query('SELECT id, title, artist, position, postid FROM playlist ORDER BY position DESC');
        $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($songs) {
            foreach ($songs as $song) {
                echo '<div data-id="' . $song['id'] . '" class="playlist-item gas-list-item"><input type="checkbox" name="song_ids[]" value="' . $song['postid'] . '"> ' . htmlspecialchars($song['title']) . ' by ' . htmlspecialchars($song['artist']) . '<button type="button" class="edit-song-button" data-id="' . $song['id'] . '">Edit</button><br/></div>';
            }
        } else {
            echo 'No songs found in the playlist.<br/>';
        }
        ?>
        <input type="hidden" id="song_edit_id" name="edit_id" value="">
        <input type="hidden" id="song-order" name="song_order">
        <button name="deletesongs" type="submit">Delete Selected Songs</button>
        <button name="catalogsongs" type="submit">Catalog Selected Songs</button>
            <?php if (isset($playlistreorderMessage)) {
            echo '<span class="form-message">' . $playlistreorderMessage . '</span><br/>';
        } ?>
        <!--<button name="playlist_edit" type="submit">Edit Song</button>-->
        <?php if (isset($playlisteditmessage)) {
            echo '<span class="form-message">' . $playlisteditmessage . '</span><br/>';
        } ?>
    </form>   
</div>
<script>
    
    var currentSongOrder = playlist.map(s => s.position);
    var songSortable = new Sortable(document.getElementById('song-edit-form'), { 
        draggable: '.playlist-item',
        animation: 150, 
        onEnd: function (evt) {
            var newOrder = [];
            $('.playlist-item').each(function() {
                var songInfo = {
                    id: $(this).data('id'),
                    position: $(this).index()
                };
                newOrder.push(songInfo);
            });
            var jsonNewOrder = JSON.stringify(newOrder);
            if (JSON.stringify(newOrder) !== JSON.stringify(currentSongOrder)) {
                $('#song-order').val(JSON.stringify(newOrder));
            }
            var whichtable = "playlist";
            $.ajax({
                type: "POST",
                url: "php/functions/radio-reorder.php",
                contentType: 'application/json; charset=utf-8',
                data: JSON.stringify({ table: whichtable, order: newOrder }), // Wrap the array in a key
                success: function(response) {
                    console.log("Server Response:", response);
                }
            });
        }
    });
        // Intercept song upload form submit
    $('#song-upload-form').on('submit', function(e){
        e.preventDefault();
        var form = this;
        var fd = new FormData(form);
        if (songArtDZ.getAcceptedFiles().length > 0) {
            fd.append('songart', songArtDZ.getAcceptedFiles()[0], songArtDZ.getAcceptedFiles()[0].name);
        }
        if (songFileDZ.getAcceptedFiles().length > 0) {
            fd.append('songfile', songFileDZ.getAcceptedFiles()[0], songFileDZ.getAcceptedFiles()[0].name);
        }
        // show progress UI for song file
        ensureProgressBar('#songart-dropzone');
        ensureProgressBar('#songfile-dropzone');
        $.ajax({
            url: 'php/gas/gas-playlist-functions.php',
            method: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(evt){
                    if (evt.lengthComputable) {
                        var percent = (evt.loaded / evt.total) * 100;
                        updateProgressBar('#songfile-dropzone', percent);
                        updateProgressBar('#songart-dropzone', percent);
                    }
                }, false);
                return xhr;
            },beforeSend: function() {
                updateProgressBar('#songfile-dropzone', 0);
                updateProgressBar('#songart-dropzone', 0);
            },
            success: function(resp){ updateProgressBar('#songfile-dropzone', 100); 
                alert(resp);
                try {
                    var jR = JSON.parse(resp);
                    alert(jR.message);
                } catch (err) {
                    console.error('Replace failed, reloading', err);
                    location.reload();
                }
            //setTimeout(function(){ location.reload(); }, 800); 
            // You can handle the response here, e.g., show a success message or update the UI without reloading.

            },
            error: function(){ alert('Upload failed'); }
        });
    });

    // Intercept episode upload form submit
    

    // Handle dynamic edit-form submissions (song edit with new_art dropzone)
    $(document).on('submit', 'form.edit-form', function(e){
        var $form = $(this);
        if ($form.find('button[name="edit_song"]').length) {
            e.preventDefault();
            var fd = new FormData(this);
            var id = $form.find('input[name="edit_id"]').val();
            var dzEl = document.getElementById('new-art-dropzone-' + id);
            if (dzEl && dzEl.dropzone && dzEl.dropzone.getAcceptedFiles().length > 0) {
                fd.append('new_art', dzEl.dropzone.getAcceptedFiles()[0], dzEl.dropzone.getAcceptedFiles()[0].name);
            }
            $.ajax({
                url: 'php/gas/gas-playlist-functions.php',
                method: 'POST',
                data: fd,
                contentType:false,
                processData:false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    var dzSelector = '#new-art-dropzone-' + id;
                    ensureProgressBar(dzSelector);
                    xhr.upload.addEventListener('progress', function(evt){
                        if (evt.lengthComputable) {
                            var percent = (evt.loaded / evt.total) * 100;
                            updateProgressBar(dzSelector, percent);
                        }
                    }, false);
                    return xhr;
                },
                success:function(){ updateProgressBar('#new-art-dropzone-' + id, 100); setTimeout(function(){ location.reload(); }, 500); },
                error:function(){ alert('Edit failed'); }
            });
        }
    });
</script>