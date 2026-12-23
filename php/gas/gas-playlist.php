<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<div id="edit-song-modal" class="modal edit-modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <h2>Edit Song</h2>
        <div id="edit-song-form-container">
            <form id="edit-song-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editsong"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" id="song_edit_id" value="">
                <label>New Song Title <input type="text" name="new_name" id="new_name" placeholder="New Song Title"></label><br/>
                <label>New Song Artist <input type="text" name="new_artist" id="new_artist" placeholder="New Song Artist"></label><br/>
                <button name="edit_song" type="submit">Submit Edit</button>
                <span class="form-message" id="edit-song-message"></span>
            </form>
        </div>
    </div>
</div>

<div id="song-art-cropper-modal" class="cropper-modal-overlay" style="display:none;">
    <div class="cropper-wrapper">
        <img id="song-art-image-to-crop" src="" alt="Song Art Source">
    </div>
    <div style="display:flex; gap:.5rem; align-items:center; justify-content:center;">
        <button type="button" id="song-art-crop-cancel" class="crop-btn" style="background:#666;">Cancel</button>
        <button type="button" id="song-art-crop-confirm" class="crop-btn">Confirm Square Crop</button>
    </div>
</div>
<style>
    #song-art-cropper-modal.cropper-modal-overlay{
        display:none;
        position:fixed;
        inset:0;
        background:rgba(0,0,0,0.82);
        z-index:10060;
        align-items:center;
        justify-content:center;
        flex-direction:column;
        padding:1rem;
    }
    #song-art-cropper-modal .cropper-wrapper{
        background:#fff;
        flex:0 1 auto;
        min-height:0;
        border-radius:8px;
        padding:.6rem;
        max-width:min(94vw, 820px);
        max-height:78vh;
        overflow:hidden;
        margin-bottom:.75rem;
    }
    #song-art-cropper-modal .cropper-wrapper img{
        display:block;
        max-width:100%;
        max-height:70vh;
    }
    #song-art-cropper-modal .crop-btn{
        display:inline-block;
        border:none;
        color:#fff;
        background:#2b6cb0;
        padding:.6rem 1rem;
        border-radius:6px;
        cursor:pointer;
        font-weight:600;
    }
    #song-art-cropper-modal .cropper-wrapper + div{ flex-shrink:0; flex-wrap:wrap; }
</style>
<script>
    var songArtCropper = null;
    var activeSongArtCrop = null;

    function destroySongArtCropper(){
        if (songArtCropper) {
            try { songArtCropper.destroy(); } catch (e) {}
            songArtCropper = null;
        }
    }

    function hideSongArtCropperModal(){
        activeSongArtCrop = null;
        destroySongArtCropper();
        $('#song-art-cropper-modal').hide();
        $('#song-art-crop-confirm').prop('disabled', false);
    }

    function cancelSongArtCrop(){
        var active = activeSongArtCrop;
        hideSongArtCropperModal();
        if (active && active.dz.files.indexOf(active.file) !== -1) {
            active.dz.removeFile(active.file);
        }
    }

    function setupSongArtCropperForDropzone(dz){
        if (!dz || dz._songArtCropSetup) return;
        if (typeof Cropper === 'undefined') {
            console.warn('Cropper.js not available; skipping square crop for song art.');
            return;
        }
        dz._songArtCropSetup = true;

        dz.on('addedfile', function(file){
            if (dz._suppressSongArtCrop) {
                dz._suppressSongArtCrop = false;
                return;
            }

            if (activeSongArtCrop) cancelSongArtCrop();
            var active = activeSongArtCrop = { dz: dz, file: file };
            $('#song-art-crop-confirm').prop('disabled', true);
            $('#song-art-cropper-modal').css('display', 'flex');
            var reader = new FileReader();
            reader.onload = function(evt){
                if (activeSongArtCrop !== active) return;
                if (!document.documentElement.contains(dz.element) || dz.files.indexOf(file) === -1) {
                    cancelSongArtCrop();
                    return;
                }
                $('#song-art-image-to-crop').attr('src', evt.target.result);
                destroySongArtCropper();
                songArtCropper = new Cropper(document.getElementById('song-art-image-to-crop'), {
                    aspectRatio: 1,
                    viewMode: 1,
                    autoCropArea: 1,
                    responsive: true,
                    background: false
                });
                $('#song-art-crop-confirm').prop('disabled', false);
            };
            reader.onerror = function(){
                if (activeSongArtCrop === active) console.error('Unable to read song artwork. Cancel and try again.');
            };
            reader.readAsDataURL(file);
        });
        dz.on('removedfile', function(file){
            if (activeSongArtCrop && activeSongArtCrop.dz === dz && activeSongArtCrop.file === file) {
                hideSongArtCropperModal();
            }
        });
    }

    $(document).on('click', '#song-art-crop-cancel', cancelSongArtCrop);
    $(document).on('click', '#song-art-crop-confirm', function(){
        var active = activeSongArtCrop;
        if (!active || !songArtCropper) return;
        var $btn = $(this).prop('disabled', true);

        try {
            var canvas = songArtCropper.getCroppedCanvas({ width: 1200, height: 1200 });
            if (!canvas) {
                $btn.prop('disabled', false);
                return;
            }
            canvas.toBlob(function(blob){
                if (activeSongArtCrop !== active) return;
                if (!document.documentElement.contains(active.dz.element) || active.dz.files.indexOf(active.file) === -1) {
                    cancelSongArtCrop();
                    return;
                }
                if (!blob) {
                    $btn.prop('disabled', false);
                    return;
                }
                var croppedFile = new File([blob], 'song_art_' + Date.now() + '.png', { type: 'image/png' });
                hideSongArtCropperModal();
                active.dz.removeFile(active.file);
                active.dz._suppressSongArtCrop = true;
                try {
                    active.dz.addFile(croppedFile);
                } finally {
                    active.dz._suppressSongArtCrop = false;
                }
            }, 'image/png');
        } catch (e) {
            console.error('Song art crop failed:', e);
            $btn.prop('disabled', false);
        }
    });

    function createsongeditForm(songId, currentTitle, currentArtist) {
        $('#edit-song-form-container').html(
            '<form method="POST" class="edit-form" id="edit-form-' + songId + '">' +
            //'<button type="button" class="cancel-song-edit-button" data-id="' + songId + '">x</button>' +
            '<label>New Song Title <input type="text" name="new_song_title" placeholder="New Title"></label><br/>' +
            '<label>New Song Artist <input type="text" name="new_song_artist" placeholder="New Artist"></label><br/>' +
            '<span>New Song Art:</span><br/>' +
            '<div id="new-song-art-dropzone-' + songId + '" class="dropzone"></div><br/>' +
            '<span>New Song File:</span><br/>' +
            '<div id="new-song-file-dropzone-' + songId + '" class="dropzone"></div><br/>' +
            '<input type="hidden" name="edit_id" id="song_edit_id" value="' + songId + '">' +
            '<button class="submit-edit-button" name="edit_song" data-id="' + songId + '">Submit Edit</button>' +
            '</form>'
        )
        $('#edit-song-form-container [name="new_song_title"]').val(currentTitle);
        $('#edit-song-form-container [name="new_song_artist"]').val(currentArtist);
        if (typeof Dropzone !== 'undefined') {
            Dropzone.autoDiscover = false;
            var newSongArtDZ = new Dropzone('#new-song-art-dropzone-' + songId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'image/*' });
            var newSongFileDZ = new Dropzone('#new-song-file-dropzone-' + songId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'audio/*' });
            labelSongDropzoneInput(newSongArtDZ, 'New song artwork');
            labelSongDropzoneInput(newSongFileDZ, 'New song file');
            setupSongArtCropperForDropzone(newSongArtDZ);
        }
    };
    function labelSongDropzoneInput(dz, name) {
        function labelInput() {
            var input = dz.hiddenFileInput;
            if (!input) return;
            input.setAttribute('aria-label', name);
            input.addEventListener('change', function() { setTimeout(labelInput, 0); }, { once: true });
        }
        labelInput();
    }
    $(document).ready(function() {
        if (typeof songFileDZ !== 'undefined') labelSongDropzoneInput(songFileDZ, 'Song file');
        if (typeof songArtDZ !== 'undefined') labelSongDropzoneInput(songArtDZ, 'Song artwork');
        $(document).on('click', '.edit-song-button', function() {
            var songId = $(this).data('id');
            var currentTitle = $('.song-item-title[data-id="' + songId + '"]').text().trim();
            var currentArtist = $('.song-item-artist[data-id="' + songId + '"]').text().trim();
            createsongeditForm(songId, currentTitle, currentArtist);
            $('#edit-song-modal').css('display', 'flex');
        });
        $(document).on('click', '.cancel-song-edit-button', function() {
             var thisId = $(this).data('id');
            $('#edit-form-' + thisId).remove();
            $(this).remove();
            $('#edit-song-modal').css('display', 'none');
        });
        $(document).on('submit', '#edit-song-form', function(e) {
            e.preventDefault();
            var formData = $(this).serialize();
            $.ajax({
                type: 'POST',
                url: 'php/gas/gas-playlist-functions.php',
                data: formData,
                success: function(response) {
                    // Handle success, maybe update the episode list or show a message
                    urlParams.set('a', '#playlist');
                    urlParams.set('i', '#edit-song-message');
                    urlParams.set('m', response);
                     // 3. Assign it back to window.location to reload the page
                    window.location.search = urlParams.toString();
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: " + status + " - " + error);
                    console.error("Response Text: " + xhr.responseText);
                    $('#edit-song-message').html(xhr.responseText + '<br/>' + error);
                }
            });
        });
    });
    
</script>

<!-- Playlist Management Page -->
<div class="page" id="playlist-management-page">             
    <form class="edit-section" id="song-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=uploadsong"; ?>" enctype="multipart/form-data">
        <h2>Songs</h2>
        <label>Song Title <input class="form-text-input" type="text" name="title" placeholder="Song Title" required></label><br/>
        <label>Song Artist <input class="form-text-input" type="text" name="artist" placeholder="Song Artist" required></label><br/>
        Song File: <br/>
        <div id="songfile-dropzone" class="dropzone"></div>
        Song Art: <br/>
        <div id="songart-dropzone" class="dropzone"></div>
        <button name="song_upload" type="submit">Upload Song</button>
        <span class="form-message" id="song-upload-message"></span>
    </form>

    <form class="edit-section" id="song-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editsong"; ?>" enctype="multipart/form-data">
        <?php
        $stmt = $pdo->query('SELECT id, title, artist, picturepath, songpath, position, postid FROM playlist ORDER BY position ASC, id ASC');
        $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($songs) {
            foreach ($songs as $song) {
                echo '<div data-id="' . $song['id'] . '" class="gas-song-item gas-list-item"><img data-id="' . $song['id'] . '" class="song-item-art" src="' . htmlspecialchars($song['picturepath'] ?? 'images/logo.png') . '" alt="Song Art"><span class="song-item-artist" data-id="' . $song['id'] . '">' . htmlspecialchars($song['artist'] ?? '') . '</span> - <span data-id="' . $song['id'] . '" class="song-item-title">' . htmlspecialchars($song['title']) . '</span><input aria-label="Select song: ' . htmlspecialchars($song['title'] . ' by ' . ($song['artist'] ?? ''), ENT_QUOTES, 'UTF-8') . '" data-id="' . $song['id'] . '" type="checkbox" name="song_ids[]" value="' . $song['id'] . '"><img type="button" class="edit-song-button" data-id="' . $song['id'] . '" src="images/buttons/edit-button.png" alt="Edit Button">';
                if (!empty($song['songpath'])) {
                    echo '<a class="gas-download-button" href="' . htmlspecialchars($song['songpath'], ENT_QUOTES, 'UTF-8') . '" download title="Download song"><img src="images/buttons/download-button.png" onerror="this.onerror=null;this.src=&quot;images/buttons/download-fallback.svg&quot;" alt="Download song"></a>';
                }
                echo '</div>';
            }
        } else {
            echo 'No songs found.<br/>';
        }
        ?>
        <input type="hidden" id="edit_id" name="edit_id" value="">
        <input type="hidden" id="song-order" name="song_order">
            <?php if (isset($songreorderMessage)) {
            echo '<span class="form-message">' . $songreorderMessage . '</span><br/>';
        } ?>
        <img id="deletesongs" name="deletesongs" value="1" type="submit" src="images/buttons/trash-button.png" alt="Delete Button">
        <!--<button id="catalogsongs" name="catalogsongs" value="1" type="submit">Catalog Selected Songs</button>-->
        <span id="song-edit-message" class="form-message"></span>
    </form>
</div>

<script>
    $(document).on('submit', '#song-edit-form', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        $.ajax({
            type: 'POST',
            url: 'php/gas/gas-playlist-functions.php',
            data: formData,
            success: function(response) {
                // Handle success, maybe update the song list or show a message
                urlParams.set('a', '#playlist');
                urlParams.set('m', response);
                urlParams.set('i', '#song-edit-message');
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + status + " - " + error);
                console.error("Response Text: " + xhr.responseText);
                $('#song-edit-message').html(xhr.responseText + '<br/>' + error);
            }
        });
    });
    $('#song-upload-form').on('submit', function(e){
        e.preventDefault();
        var form = this;
        var fd = new FormData(form);
        if (songFileDZ.getAcceptedFiles().length > 0) {
            fd.append('songfile', songFileDZ.getAcceptedFiles()[0], songFileDZ.getAcceptedFiles()[0].name);
        }
        if (songArtDZ.getAcceptedFiles().length > 0) {
            fd.append('songart', songArtDZ.getAcceptedFiles()[0], songArtDZ.getAcceptedFiles()[0].name);
        }
        // show progress UI for song file
        ensureProgressBar('#song-dropzone');
        ensureProgressBar('#song-art-dropzone');

        // Submit via jQuery AJAX to songs-functions.php and surface server response in-place
        $.ajax({
            url: 'php/gas/gas-playlist-functions.php',
            type: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(evt){
                    if (evt.lengthComputable) {
                        var percent = (evt.loaded / evt.total) * 100;
                        updateProgressBar('#song-dropzone', percent);
                        updateProgressBar('#song-art-dropzone', percent);
                    }
                }, false);
                return xhr;
            },
            beforeSend: function(){
                updateProgressBar('#song-dropzone', 1);
                updateProgressBar('#song-art-dropzone', 1);
            },
            success: function(responseText){
                updateProgressBar('#song-dropzone', 100);
                updateProgressBar('#song-art-dropzone', 100);
                // replace the form with the server-rendered response so admin validation/messages appear
               urlParams.set('a', '#playlist');
               urlParams.set('i', '#song-upload-message');
               urlParams.set('m', responseText);
               window.location.search = urlParams.toString();
            },
            error: function(xhr, status, err){
                console.error('Upload error:', status, err, xhr.responseText);
                $('#song-upload-message').html(xhr.responseText + '<br/>' + err);
            }
        });
    });
    $('#playlist-management-page').on('click', '#deletesongs', function(e){
        e.preventDefault();
        /*
        if (!confirm('Are you sure you want to delete the selected songs? This action cannot be undone.')) {
            return;
        }*/
        var formData = $('#song-edit-form').serialize();
        $.ajax({
            type: 'POST',
            url: 'php/gas/gas-playlist-functions.php',
            data: formData + '&deletesongs=1',
            success: function(response) {
                // Handle success, maybe update the song list or show a message
                // alert('Selected songs deleted successfully.');
                urlParams.set('a', '#playlist');
                urlParams.set('i', '#song-edit-message');
                urlParams.set('m', response);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + status + " - " + error);
                console.error("Response Text: " + xhr.responseText);
                $('#song-edit-message').html(xhr.responseText + '<br/>' + error);
            }
        });
    });
    $('#playlist-management-page').on('click', '#catalogsongs', function(e){
        e.preventDefault();
        if (!confirm('Are you sure you want to catalog the selected songs?')) {
            return;
        }
        var formData = $('#song-edit-form').serialize();
        $.ajax({
            type: 'POST',
            url: 'php/gas/gas-playlist-functions.php',
            data: formData + '&catalogsongs=1',
            success: function(response) {
                // Handle success, maybe update the song list or show a message
                urlParams.set('a', '#catalog');
                // set catalog message if cataloging
                urlParams.set('m', response);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + status + " - " + error);
                console.error("Response Text: " + xhr.responseText);
                $('#song-edit-message').html(xhr.responseText + '<br/>' + error);
            }
        });
    });
</script>