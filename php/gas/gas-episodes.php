<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<div id="edit-episode-modal" class="modal edit-modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <h2>Edit Episode</h2>
        <div id="edit-episode-form-container">
            <form id="edit-episode-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editepisode"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" id="episode_edit_id" value="">
                <label>New Episode Title <input type="text" name="new_name" id="new_name" placeholder="New Episode Title"></label><br/>
                <label>New Episode Description <textarea maxlength="1000" name="new_description" id="new_description" placeholder="New Episode Description"></textarea></label><br/>
                <button name="edit_episode" type="submit">Submit Edit</button>
                <span class="form-message" id="edit-episode-message"></span>
            </form>
        </div>
    </div>
</div>

<div id="episode-timestamp-modal" class="modal edit-modal">
    <div class="modal-content">
        <div id="episode-timestamp-list-container">
            <h3>Episode Timestamps</h3>
            <ul id="episode-timestamp-list">
                <?php
                try {
                    $timestampStmt = $pdo->query('SELECT id, postid, timestamp, note FROM timestamps ORDER BY postid ASC, timestamp ASC, id ASC');
                    $timestampRows = $timestampStmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($timestampRows) {
                        foreach ($timestampRows as $tsRow) {
                            echo '<li class="episode-timestamp-item" data-id="' . (int)($tsRow['id'] ?? 0) . '" data-postid="' . htmlspecialchars($tsRow['postid'] ?? '', ENT_QUOTES) . '" data-timestamp="' . htmlspecialchars($tsRow['timestamp'] ?? '', ENT_QUOTES) . '" data-note="' . htmlspecialchars($tsRow['note'] ?? '', ENT_QUOTES) . '"><strong>' . htmlspecialchars($tsRow['timestamp'] ?? '') . '</strong> - ' . htmlspecialchars($tsRow['note'] ?? '') . ' <img class="edit-time-stamp-button edit-timestamp-button" data-id="' . (int)($tsRow['id'] ?? 0) . '" src="images/buttons/edit-button.png" alt="Edit Timestamp Button"> <img class="delete-timestamp-button" data-id="' . (int)($tsRow['id'] ?? 0) . '" src="images/buttons/trash-button.png" alt="Delete Timestamp Button"></li>';
                        }
                    } else {
                        echo '<li class="episode-timestamp-empty">No timestamps saved.</li>';
                    }
                } catch (Exception $e) {
                    echo '<li class="episode-timestamp-empty">Unable to load timestamps.</li>';
                }
                ?>
            </ul>
            
        </div>
        <span class="close-button" id="close-episode-timestamp-modal">&times;</span>
        <h2>Add Episode Timestamp</h2>
        <div id="episode-timestamp-form-container">
            <form id="episode-timestamp-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=episodetimestamp"; ?>">
                <input type="hidden" name="timestamp_id" id="episode_timestamp_id" value="">
                <input type="hidden" name="timestamp_form_mode" id="episode_timestamp_form_mode" value="add">
                <input type="hidden" name="episode_postid" id="episode_timestamp_postid" value="">
                <label for="episode_timestamp_hours">Timestamp hours:</label>
                <input type="number" name="episode_timestamp_hours" id="episode_timestamp_hours" min="0" max="60" step="1" placeholder="HH" required>
                <span>:</span>
                <label for="episode_timestamp_minutes">Minutes:</label>
                <input type="number" name="episode_timestamp_minutes" id="episode_timestamp_minutes" min="0" max="60" step="1" placeholder="MM" required>
                <span>:</span>
                <label for="episode_timestamp_seconds">Seconds:</label>
                <input type="number" name="episode_timestamp_seconds" id="episode_timestamp_seconds" min="0" max="60" step="1" placeholder="SS" required><br/>
                <label for="episode_timestamp_note">Timestamp note:</label>
                <textarea maxlength="1000" name="episode_timestamp_note" id="episode_timestamp_note" placeholder="Note" required></textarea><br/>
                <button id="save-episode-timestamp-button" name="save_episode_timestamp" type="submit">Save Timestamp</button>
                <button type="button" id="cancel-episode-timestamp-edit" style="display:none;">Cancel Edit</button>
                <span class="form-message" id="episode-timestamp-message"></span>
            </form>
        </div>
    </div>
</div>
<script>
    function parseTimestampParts(rawTimestamp) {
        var parts = String(rawTimestamp || '').split(':');
        if (parts.length !== 3) {
            return { h: '', m: '', s: '' };
        }
        return {
            h: parseInt(parts[0], 10) || 0,
            m: parseInt(parts[1], 10) || 0,
            s: parseInt(parts[2], 10) || 0
        };
    }

    function resetTimestampFormMode() {
        $('#episode_timestamp_id').val('');
        $('#episode_timestamp_form_mode').val('add');
        $('#save-episode-timestamp-button').text('Save Timestamp');
        $('#cancel-episode-timestamp-edit').hide();
    }

    function createepisodeeditForm(episodeId, currentTitle, currentDescription) {
        $('#edit-episode-form-container').html(
            '<form method="POST" class="edit-form" id="edit-form-' + episodeId + '">' +
            //'<button type="button" class="cancel-episode-edit-button" data-id="' + episodeId + '">x</button>' +
            '<label>New Episode Title <input type="text" name="new_episode_title" placeholder="New Title"></label><br/>' +
            '<label>New Episode Description <textarea maxlength="1000" name="new_episode_description" placeholder="New Description"></textarea></label><br/>' +
            '<span>New Episode Art:</span><br/>' +
            '<div id="new-episode-art-dropzone-' + episodeId + '" class="dropzone"></div><br/>' +
            '<span>New Episode File:</span><br/>' +
            '<div id="new-episode-file-dropzone-' + episodeId + '" class="dropzone"></div><br/>' +
            '<input type="hidden" name="edit_id" id="episode_edit_id" value="' + episodeId + '">' +
            '<button class="submit-edit-button" name="edit_episode" data-id="' + episodeId + '">Submit Edit</button>' +
            '<span class="form-message" id="edit-episode-message"></span>' +
            '</form>'
        )
        $('#edit-episode-form-container [name="new_episode_title"]').val(currentTitle);
        $('#edit-episode-form-container [name="new_episode_description"]').val(currentDescription);
        if (typeof Dropzone !== 'undefined') {
            Dropzone.autoDiscover = false;
            var newEpisodeArtDZ = new Dropzone('#new-episode-art-dropzone-' + episodeId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'image/*' });
            var newEpisodeFileDZ = new Dropzone('#new-episode-file-dropzone-' + episodeId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'audio/*' });
            labelEpisodeDropzoneInput(newEpisodeArtDZ, 'New episode artwork');
            labelEpisodeDropzoneInput(newEpisodeFileDZ, 'New episode file');
            if (typeof setupEpisodeArtCropperForDropzone === 'function') {
                setupEpisodeArtCropperForDropzone(newEpisodeArtDZ);
            }
        }
    };
    function labelEpisodeDropzoneInput(dz, name) {
        function labelInput() {
            var input = dz.hiddenFileInput;
            if (!input) return;
            input.setAttribute('aria-label', name);
            input.addEventListener('change', function() { setTimeout(labelInput, 0); }, { once: true });
        }
        labelInput();
    }
    $(document).ready(function() {
        if (typeof episodeDZ !== 'undefined') labelEpisodeDropzoneInput(episodeDZ, 'Episode file');
        if (typeof episodeArtDZ !== 'undefined') labelEpisodeDropzoneInput(episodeArtDZ, 'Episode artwork');
        $(document).on('click', '.edit-episode-button', function() {
            var episodeId = $(this).data('id');
            var currentTitle = $('.episode-item-title[data-id="' + episodeId + '"]').text().trim();
            var currentDescription = $('.episode-item-description[data-id="' + episodeId + '"]').text().trim();
            createepisodeeditForm(episodeId, currentTitle, currentDescription);
            $('#edit-episode-modal').css('display', 'flex');
        });
        $(document).on('click', '.cancel-episode-edit-button', function() {
             var thisId = $(this).data('id');
            $('#edit-form-' + thisId).remove();
            $(this).remove();
            $('#edit-episode-modal').css('display', 'none');
        });
        $(document).on('submit', '#edit-episode-form', function(e) {
            e.preventDefault();
            var formData = $(this).serialize();
            $.ajax({
                type: 'POST',
                url: 'php/gas/gas-episodes-functions.php',
                data: formData,
                success: function(response) {
                    // Handle success, maybe update the episode list or show a message
                    urlParams.set('a', '#episodes');
                    urlParams.set('i', '#episode-edit-message');
                    urlParams.set('m', response);
                    // 3. Assign it back to window.location to reload the page
                    window.location.search = urlParams.toString();
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: " + status + " - " + error);
                    console.error("Response Text: " + xhr.responseText);
                    $('#edit-episode-message').html(xhr.responseText + '<br/>' + error);
                }
            });
        });

        $(document).on('click', '.add-episode-timestamp-button', function() {
            var postid = $(this).data('postid') || '';
            var episodeTitle = $(this).data('title') || '';
            resetTimestampFormMode();
            $('#episode_timestamp_postid').val(postid);
            $('#episode_timestamp_hours').val('');
            $('#episode_timestamp_minutes').val('');
            $('#episode_timestamp_seconds').val('');
            $('#episode_timestamp_note').val('');
            $('#episode-timestamp-message').html('');

            var shownCount = 0;
            $('#episode-timestamp-list .episode-timestamp-item').each(function() {
                if ($(this).data('postid') == postid) {
                    $(this).show();
                    shownCount++;
                } else {
                    $(this).hide();
                }
            });
            if (shownCount === 0) {
                if (!$('#episode-timestamp-list .episode-timestamp-empty').length) {
                    $('#episode-timestamp-list').append('<li class="episode-timestamp-empty">No timestamps saved for this episode.</li>');
                }
                $('#episode-timestamp-list .episode-timestamp-empty').show();
            } else {
                $('#episode-timestamp-list .episode-timestamp-empty').hide();
            }

            $('#episode-timestamp-modal h2').text('Add Episode Timestamp' + (episodeTitle ? ' - ' + episodeTitle : ''));
            $('#episode-timestamp-modal').css('display', 'flex');
        });

        $(document).on('click', '.edit-timestamp-button', function() {
            var timestampId = $(this).data('id');
            var $row = $('#episode-timestamp-list .episode-timestamp-item[data-id="' + timestampId + '"]');
            if (!$row.length) return;

            var rowPostid = $row.data('postid') || '';
            var ts = parseTimestampParts($row.data('timestamp'));

            $('#episode_timestamp_form_mode').val('edit');
            $('#episode_timestamp_id').val(timestampId);
            $('#episode_timestamp_postid').val(rowPostid);
            $('#episode_timestamp_hours').val(ts.h);
            $('#episode_timestamp_minutes').val(ts.m);
            $('#episode_timestamp_seconds').val(ts.s);
            $('#episode_timestamp_note').val($row.data('note') || '');
            $('#episode-timestamp-message').html('');
            $('#save-episode-timestamp-button').text('Save Edit');
            $('#cancel-episode-timestamp-edit').show();
            $('#episode-timestamp-modal h2').text('Edit Episode Timestamp');
        });

        $(document).on('click', '#cancel-episode-timestamp-edit', function() {
            resetTimestampFormMode();
            $('#episode_timestamp_hours').val('');
            $('#episode_timestamp_minutes').val('');
            $('#episode_timestamp_seconds').val('');
            $('#episode_timestamp_note').val('');
            $('#episode-timestamp-message').html('');
        });

        $(document).on('click', '.delete-timestamp-button', function() {
            var timestampId = $(this).data('id');
            if (!confirm('Delete this timestamp?')) {
                return;
            }
            $.ajax({
                type: 'POST',
                url: 'php/gas/gas-episodes-functions.php',
                data: { timestamp_id: timestampId, delete_episode_timestamp: 1 },
                success: function(response) {
                    urlParams.set('a', '#episodes');
                    urlParams.set('i', '#episode-timestamp-message');
                    urlParams.set('m', response);
                    window.location.search = urlParams.toString();
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: " + status + " - " + error);
                    console.error("Response Text: " + xhr.responseText);
                    $('#episode-timestamp-message').html(xhr.responseText + '<br/>' + error);
                }
            });
        });

        $(document).on('click', '#close-episode-timestamp-modal', function() {
            $('#episode-timestamp-modal').css('display', 'none');
        });

        $(document).on('submit', '#episode-timestamp-form', function(e) {
            e.preventDefault();
            var formData = $(this).serialize();
            $.ajax({
                type: 'POST',
                url: 'php/gas/gas-episodes-functions.php',
                data: formData + ( ($('#episode_timestamp_form_mode').val() === 'edit') ? '&edit_episode_timestamp=1' : '&save_episode_timestamp=1' ),
                success: function(response) {
                    // Handle success, maybe update the episode list or show a message
                    urlParams.set('a', '#episodes');
                    urlParams.set('i', '#episode-timestamp-message');
                    urlParams.set('m', response);
                    // 3. Assign it back to window.location to reload the page
                    window.location.search = urlParams.toString();
                    $('#episode-timestamp-message').html(response);
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: " + status + " - " + error);
                    console.error("Response Text: " + xhr.responseText);
                    $('#episode-timestamp-message').html(xhr.responseText + '<br/>' + error);
                }
            });
        });
    });

</script>

<!-- Episode Management Page -->
<div class="page" id="episodes-management-page">             
    <form class="edit-section upload-form" id="episode-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=uploadepisode"; ?>" enctype="multipart/form-data">
        <h2>Episodes</h2>
        <label>Episode Title <input class="form-text-input upload-form-input" type="text" name="title" placeholder="Episode Title" required></label><br/>
        <label>Episode Description <textarea class="form-text-input upload-form-input" maxlength="1000" name="description" placeholder="Episode Description" required></textarea></label><br/>
        <div id="episode-upload-timestamps-section">
            <div class="upload-form-label" style="display:block; margin-bottom:.35rem;">Timestamps (optional)</div>
            <div class="episode-upload-timestamp-row upload-form-timestamps" style="display:flex; gap:.35rem; align-items:center; flex-wrap:wrap; margin-bottom:.5rem;">
                <label>Hours <input type="number" name="upload_timestamp_hours[]" min="0" max="60" step="1" placeholder="HH" style="width:72px;"></label>
                <span>:</span>
                <label>Minutes <input type="number" name="upload_timestamp_minutes[]" min="0" max="60" step="1" placeholder="MM" style="width:72px;"></label>
                <span>:</span>
                <label>Seconds <input type="number" name="upload_timestamp_seconds[]" min="0" max="60" step="1" placeholder="SS" style="width:72px;"></label>
                <label style="flex:1; min-width:220px;">Timestamp note <input class="form-text-input" type="text" name="upload_timestamp_note[]" maxlength="1000" placeholder="Timestamp note" style="width:100%;"></label>
                <button type="button" class="remove-upload-timestamp-row" style="display:none;">Remove</button>
            </div>
            <button type="button" id="add-episode-upload-timestamp-row">+ Add Timestamp</button>
        </div><br/>
        Episode File: <br/>
        <div id="episode-dropzone" class="dropzone upload-form-dropzone"></div>
        Episode Art: <br/>
        <div id="episode-art-dropzone" class="dropzone upload-form-dropzone"></div>
        <button name="episodes_upload" type="submit">Upload Episode</button>
        <span class="form-message upload-form-message" id="epsisode-upload-message"></span>
    </form>

    <div id="episode-art-cropper-modal" class="cropper-modal-overlay" style="display:none;">
        <div class="cropper-wrapper">
            <img id="episode-art-image-to-crop" src="" alt="Episode Art Source">
        </div>
        <div style="display:flex; gap:.5rem; align-items:center; justify-content:center;">
            <button type="button" id="episode-art-crop-cancel" class="crop-btn" style="background:#666;">Cancel</button>
            <button type="button" id="episode-art-crop-confirm" class="crop-btn">Confirm Square Crop</button>
        </div>
    </div>

    <form class="edit-section edit-form" id="episode-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editepisode"; ?>" enctype="multipart/form-data">
        <?php
        $stmt = $pdo->query('SELECT id, title, description, filepath, cover_art, position, postid FROM episodes ORDER BY position ASC, id ASC');
        $episodes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($episodes) {
            foreach ($episodes as $episode) {
                echo '<div data-id="' . $episode['id'] . '" data-postid="' . htmlspecialchars($episode['postid'] ) . '" class="gas-episode-item gas-list-item"><img data-id="' . $episode['id'] . '" class="episode-item-art gas-item-art" src="' . htmlspecialchars($episode['cover_art'] ?? 'images/logo.png') . '" alt="Episode Art"><span data-id="' . $episode['id'] . '" class="episode-item-title gas-item-title">' . htmlspecialchars($episode['title']) . '</span><input aria-label="Select episode: ' . htmlspecialchars($episode['title'], ENT_QUOTES, 'UTF-8') . '" class="gas-item-checkbox" data-id="' . $episode['id'] . '" type="checkbox" name="episode_ids[]" value="' . $episode['id'] . '"><img type="button" class="edit-episode-button gas-item-button gas-edit-button" data-id="' . $episode['id'] . '" src="images/buttons/edit-button.png" alt="Edit Button"><img type="button" class="add-episode-timestamp-button gas-item-button gas-timestamp-button" data-id="' . $episode['id'] . '" data-postid="' . htmlspecialchars($episode['postid']) . '" data-title="' . htmlspecialchars($episode['title']) . '" src="images/buttons/timestamp-button.png" alt="Timestamps Button">';
                if (!empty($episode['filepath'])) {
                    echo '<a class="gas-download-button" href="' . htmlspecialchars($episode['filepath'], ENT_QUOTES, 'UTF-8') . '" download title="Download episode"><img src="images/buttons/download-button.png" onerror="this.onerror=null;this.src=&quot;images/buttons/download-fallback.svg&quot;" alt="Download episode"></a>';
                }
                echo '<br/><span class="episode-item-description" data-id="' . $episode['id'] . '">' . htmlspecialchars($episode['description'] ?? '') . '</span></div>';
            }
        } else {
            echo 'No episodes found.<br/>';
        }
        ?>
        <input type="hidden" id="edit_id" name="edit_id" value="">
        <input type="hidden" id="episode-order" name="episode_order">
            <?php if (isset($episodereorderMessage)) {
            echo '<span class="form-message">' . $episodereorderMessage . '</span><br/>';
        } ?>
        <img id="deleteepisodes" class="delete-button" name="deleteepisodes" value="1" type="submit" src="images/buttons/trash-button.png" alt="Delete Button">
        <!--<button id="catalogepisodes" name="catalogepisodes" value="1" type="submit">Catalog Selected Episodes</button>-->
        <!--<button name="episodes_edit" type="submit">Edit Episode</button>-->
        <span class="form-message" id="episode-edit-message"></span>
    </form>
</div>

<style>
    #episode-art-cropper-modal.cropper-modal-overlay{
        display:none;
        position:fixed;
        inset:0;
        background:rgba(0,0,0,0.82);
        z-index:10050;
        align-items:center;
        justify-content:center;
        flex-direction:column;
        padding:1rem;
    }
    #episode-art-cropper-modal .cropper-wrapper{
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
    #episode-art-cropper-modal .cropper-wrapper img{
        display:block;
        max-width:100%;
        max-height:70vh;
    }
    #episode-art-cropper-modal .crop-btn{
        display:inline-block;
        border:none;
        color:#fff;
        background:#2b6cb0;
        padding:.6rem 1rem;
        border-radius:6px;
        cursor:pointer;
        font-weight:600;
    }
    #episode-art-cropper-modal .cropper-wrapper + div{ flex-shrink:0; flex-wrap:wrap; }
</style>

<script>
    var episodeArtCropper = null;
    var activeEpisodeArtCrop = null;

    function destroyEpisodeArtCropper(){
        if (episodeArtCropper) {
            try { episodeArtCropper.destroy(); } catch (e) {}
            episodeArtCropper = null;
        }
    }

    function hideEpisodeArtCropperModal(){
        activeEpisodeArtCrop = null;
        destroyEpisodeArtCropper();
        $('#episode-art-cropper-modal').hide();
        $('#episode-art-crop-confirm').prop('disabled', false);
    }

    function cancelEpisodeArtCrop(){
        var active = activeEpisodeArtCrop;
        hideEpisodeArtCropperModal();
        if (active && active.dz.files.indexOf(active.file) !== -1) {
            active.dz.removeFile(active.file);
        }
    }

    function setupEpisodeArtCropperForDropzone(dz){
        if (!dz || dz._episodeArtCropSetup) return;
        if (typeof Cropper === 'undefined') {
            console.warn('Cropper.js not available; skipping square crop for episode art.');
            return;
        }
        dz._episodeArtCropSetup = true;

        dz.on('addedfile', function(file){
            if (dz._suppressEpisodeArtCrop) {
                dz._suppressEpisodeArtCrop = false;
                return;
            }

            if (activeEpisodeArtCrop) cancelEpisodeArtCrop();
            var active = activeEpisodeArtCrop = { dz: dz, file: file };
            $('#episode-art-crop-confirm').prop('disabled', true);
            $('#episode-art-cropper-modal').css('display', 'flex');
            var reader = new FileReader();
            reader.onload = function(evt){
                if (activeEpisodeArtCrop !== active) return;
                if (!document.documentElement.contains(dz.element) || dz.files.indexOf(file) === -1) {
                    cancelEpisodeArtCrop();
                    return;
                }
                $('#episode-art-image-to-crop').attr('src', evt.target.result);
                destroyEpisodeArtCropper();
                episodeArtCropper = new Cropper(document.getElementById('episode-art-image-to-crop'), {
                    aspectRatio: 1,
                    viewMode: 1,
                    autoCropArea: 1,
                    responsive: true,
                    background: false
                });
                $('#episode-art-crop-confirm').prop('disabled', false);
            };
            reader.onerror = function(){
                if (activeEpisodeArtCrop === active) console.error('Unable to read episode artwork. Cancel and try again.');
            };
            reader.readAsDataURL(file);
        });
        dz.on('removedfile', function(file){
            if (activeEpisodeArtCrop && activeEpisodeArtCrop.dz === dz && activeEpisodeArtCrop.file === file) {
                hideEpisodeArtCropperModal();
            }
        });
    }

    $(document).on('click', '#episode-art-crop-cancel', cancelEpisodeArtCrop);
    $(document).on('click', '#episode-art-crop-confirm', function(){
        var active = activeEpisodeArtCrop;
        if (!active || !episodeArtCropper) return;
        var $btn = $(this).prop('disabled', true);

        try {
            var canvas = episodeArtCropper.getCroppedCanvas({ width: 1200, height: 1200 });
            if (!canvas) {
                $btn.prop('disabled', false);
                return;
            }
            canvas.toBlob(function(blob){
                if (activeEpisodeArtCrop !== active) return;
                if (!document.documentElement.contains(active.dz.element) || active.dz.files.indexOf(active.file) === -1) {
                    cancelEpisodeArtCrop();
                    return;
                }
                if (!blob) {
                    $btn.prop('disabled', false);
                    return;
                }
                var croppedFile = new File([blob], 'episode_art_' + Date.now() + '.png', { type: 'image/png' });
                hideEpisodeArtCropperModal();
                active.dz.removeFile(active.file);
                active.dz._suppressEpisodeArtCrop = true;
                try {
                    active.dz.addFile(croppedFile);
                } finally {
                    active.dz._suppressEpisodeArtCrop = false;
                }
            }, 'image/png');
        } catch (e) {
            console.error('Episode art crop failed:', e);
            $btn.prop('disabled', false);
        }
    });

    $(document).on('submit', '#episode-edit-form', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        $.ajax({
            type: 'POST',
            url: 'php/gas/gas-episodes-functions.php',
            data: formData,
            success: function(response) {
                // Handle success, maybe update the episode list or show a message
                urlParams.set('a', '#episodes');
                urlParams.set('i', '#episode-edit-message');
                urlParams.set('m', response);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + status + " - " + error);
                console.error("Response Text: " + xhr.responseText);
                $('#episode-edit-message').html(xhr.responseText + '<br/>' + error);
            }
        });
    });
    $('#episode-upload-form').on('submit', function(e){
        e.preventDefault();
        var form = this;
        var fd = new FormData(form);
        if (episodeDZ.getAcceptedFiles().length > 0) {
            fd.append('episodes_upload', episodeDZ.getAcceptedFiles()[0], episodeDZ.getAcceptedFiles()[0].name);
        }
        if (episodeArtDZ.getAcceptedFiles().length > 0) {
            fd.append('episode_art', episodeArtDZ.getAcceptedFiles()[0], episodeArtDZ.getAcceptedFiles()[0].name);
        }
        // show progress UI for episode file
        ensureProgressBar('#episode-dropzone');
        ensureProgressBar('#episode-art-dropzone');

        // Submit via jQuery AJAX to episodes-functions.php and surface server response in-place
        $.ajax({
            url: 'php/gas/gas-episodes-functions.php',
            type: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(evt){
                    if (evt.lengthComputable) {
                        var percent = (evt.loaded / evt.total) * 100;
                        updateProgressBar('#episode-dropzone', percent);
                        updateProgressBar('#episode-art-dropzone', percent);
                    }
                }, false);
                return xhr;
            },
            beforeSend: function(){
                updateProgressBar('#episode-dropzone', 1);
                updateProgressBar('#episode-art-dropzone', 1);
            },
            success: function(responseText){
                updateProgressBar('#episode-dropzone', 100);
                updateProgressBar('#episode-art-dropzone', 100);
                // replace the form with the server-rendered response so admin validation/messages appear
                urlParams.set('a', '#episodes');
                urlParams.set('i', '#epsisode-upload-message');
                urlParams.set('m', responseText);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            },
            error: function(xhr, status, err){
                console.error('Upload error:', status, err, xhr.responseText);
                $('#epsisode-upload-message').html(xhr.responseText + '<br/>' + err);
            }
        });
    });
    $(document).on('click', '#add-episode-upload-timestamp-row', function(){
        var $first = $('#episode-upload-timestamps-section .episode-upload-timestamp-row').first();
        var $clone = $first.clone();
        $clone.find('input').val('');
        $clone.find('.remove-upload-timestamp-row').show();
        $(this).before($clone);
    });

    $(document).on('click', '.remove-upload-timestamp-row', function(){
        $(this).closest('.episode-upload-timestamp-row').remove();
    });
    $('#episodes-management-page').on('click', '#deleteepisodes', function(e){
        e.preventDefault();
        /*
        if (!confirm('Are you sure you want to delete the selected episodes? This action cannot be undone.')) {
            return;
        }*/
        var formData = $('#episode-edit-form').serialize();
        $.ajax({
            type: 'POST',
            url: 'php/gas/gas-episodes-functions.php',
            data: formData + '&deleteepisodes=1',
            success: function(response) {
                // Handle success, maybe update the episode list or show a message
                alert('Selected episodes deleted successfully.');
                urlParams.set('a', '#episodes');
                urlParams.set('i', '#episode-edit-message');
                urlParams.set('m', response);
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + status + " - " + error);
                console.error("Response Text: " + xhr.responseText);
                $('#episode-edit-message').html(xhr.responseText + '<br/>' + error);
            }
        });
    });
    $('#episodes-management-page').on('click', '#catalogepisodes', function(e){
        e.preventDefault();
        if (!confirm('Are you sure you want to catalog the selected episodes?')) {
            return;
        }
        var formData = $('#episode-edit-form').serialize();
        $.ajax({
            type: 'POST',
            url: 'php/gas/gas-episodes-functions.php',
            data: formData + '&catalogepisodes=1',
            success: function(response) {
                // Handle success, maybe update the episode list or show a message
                urlParams.set('a', '#catalog');
                urlParams.set('i', '#episode-edit-message');
                urlParams.set('m', 'response');
                // 3. Assign it back to window.location to reload the page
                window.location.search = urlParams.toString();
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + status + " - " + error);
                console.error("Response Text: " + xhr.responseText);
                $('#episode-edit-message').html(xhr.responseText + '<br/>' + error);   
            }
        });
    });
</script>