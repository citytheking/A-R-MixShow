<?php require_once __DIR__ . '/../structure/admin-auth.php'; requireAdmin(); ?>
<div id="edit-video-modal" class="modal edit-modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <h2>Edit Video</h2>
        <form id="edit-video-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editvideo"; ?>" enctype="multipart/form-data">
            <input type="hidden" name="edit_id" id="edit_id" value="">
            <label for="new_video_title">New Video Title</label> <input type="text" name="new_video_title" id="new_video_title" placeholder="New Video Title"><br/>
            <label for="new_video_artist">New Artist Name</label> <input type="text" name="new_video_artist" id="new_video_artist" placeholder="New Artist Name"><br/>
            <label for="new_youtube_id">New YouTube Video ID</label> <input type="text" name="new_youtube_id" id="new_youtube_id" placeholder="New YouTube Video ID"><br/>
            <button name="submit_edit" type="submit">Submit Edit</button>
            <span class="form-message" id="edit-video-message"></span>
        </form>
    </div>
</div>
<script>
    function createVideoEditForm(videoId, currentTitle, currentArtist, currentYoutubeId) {
        $('#video_edit_id').val(videoId);
        $('#new_video_title').val(currentTitle);
        $('#new_video_artist').val(currentArtist);
        $('#new_youtube_id').val(currentYoutubeId);
        $('#edit-video-modal').show();
    }
    $(document).on('click', '.edit-video-button', function() {
        var videoId = $(this).data('id');
        var videoItem = $(this).closest('.gas-video-item');
        var currentTitle = videoItem.find('.video-item-title[data-id="' +videoId+'"]').text().trim();
        var currentArtist = videoItem.find('.video-item-artist[data-id="' + videoId + '"]').text().trim();
        var currentYoutubeId = videoItem.find('.video-item-youtube-id[data-id="' + videoId + '"]').text().replace('(', '').replace(')', '').replace('YouTube ID: ', '').trim();
        createVideoEditForm(videoId, currentTitle, currentArtist, currentYoutubeId);
    });
    $(document).on('submit','#edit-video-form', function(e) {
        e.preventDefault();
        var editId = $('#video_edit_id').val();
        var newTitle = $('#new_video_title').val();
        var newArtist = $('#new_video_artist').val();
        var newYoutubeId = $('#new_youtube_id').val();
        if (!editId || !newTitle || !newArtist || !newYoutubeId) {
            alert('Please fill in all fields.');
            return false;
        }
        var formData = $(this).serialize();
        $.ajax({
            url: 'php/gas/gas-youtube-functions.php',
            type: 'POST',
            data: formData + '&edit_video=1',
            beforeSend: function() {
                $('#edit-video-message').html('Submitting edit...');
            },
            success: function(r) {
                if(typeof r === 'object') {
                   r = r;
                }else {
                    try {
                        r = JSON.parse(r);
                    } catch(e) {
                        $('#edit-video-message').html('Error parsing server response.');
                        return;
                    }
                }
                if (r.status === 'success') {
                    urlParams.set('a', '#catalog');
                    urlParams.set('i', '#edit-video-message');
                    urlParams.set('m', r.message);
                    window.location.search = urlParams.toString();
                } else if (r.status === 'error') {
                    if(Array.isArray(r.message)) {
                        $('#edit-video-message').html(r.message.join('<br/>'));
                    } else {
                        $('#edit-video-message').html(r.message);
                    }

                } else if (r.status === 'server_error') {
                    $('#edit-video-message').html(r.message);
                } else {
                    $('#edit-video-message').html('Unexpected response from server.');
                }
            },
            error: function() {
                $('#edit-video-message').html('Error processing request.')
            }
        });
    });
</script>
<div class="page" id="youtube-management-page"> 
    <form class="edit-section" id="video-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=uploadvideo'; ?>">
        <h2>YouTube Videos</h2>
        <label>Video Title <input class="form-text-input" type="text" name="youtube_title" placeholder="Video Title" required></label><br/>
        <label>Artist Name <input class="form-text-input" type="text" name="youtube_artist" placeholder="Artist Name" required></label><br/>
        <label>YouTube Video ID <input class="form-text-input" type="text" name="youtube_id" placeholder="YouTube Video ID (e.g. dQw4w9WgXcQ)" required></label><br/>
        <button name="video_upload" type="submit">Add Video</button>
        <span class="form-message" id="video-upload-message"></span>
    </form>

    <form class="edit-section gas-item-list" id="video-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editvideo'; ?>">
        <?php
        $stmt = $pdo->query('SELECT id, title, artist, youtube_id, position, postid FROM videos ORDER BY position ASC, id ASC');
        $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($videos) {
            foreach ($videos as $video) {
                echo '<div data-id="' . $video['id'] . '" class="gas-video-item gas-list-item"><input aria-label="Select video: ' . htmlspecialchars($video['title'] . ' by ' . $video['artist'], ENT_QUOTES, 'UTF-8') . '" type="checkbox" name="video_ids[]" value="' . $video['postid'] . '"> <span data-id="' . $video['id'] . '"  class="video-item-title">' . htmlspecialchars($video['title']) . ' </span> by <span data-id="' . $video['id'] . '"  class="video-item-artist">' . htmlspecialchars($video['artist']) . '</span> <span data-id="' . $video['id'] . '"  class="video-item-youtube-id">(YouTube ID: ' . htmlspecialchars($video['youtube_id']) . ')</span> <img type="button" class="edit-video-button" data-id="' . $video['id'] . '" src="images/buttons/edit-button.png" alt="Edit Button"><br/></div>';
            }
        } else {
            echo 'No videos found.<br/>';
        }
        ?>
        <input type="hidden" id="video_edit_id" name="edit_id" value="">
        <input type="hidden" id="video-order" name="video_order">
        <img id="delete-selected-videos" name="deletevideos" type="button" src="images/buttons/trash-button.png" alt="Delete Button">
        <!--<button id="catalog-selected-videos" name="catalogvideos" type="submit">Catalog Selected Videos</button>-->
        <span class="form-message" id="video-edit-message"></span>
    </form>
    <script>
        $(document).on('submit','#video-upload-form', function(e) {
            e.preventDefault();
            var title = $('input[name="youtube_title"]').val();
            var artist = $('input[name="youtube_artist"]').val();
            var youtubeId = $('input[name="youtube_id"]').val();
            if (!title || !artist || !youtubeId) {
                alert('Please fill in all fields.');
                return false;
            }
            $.ajax({
                url: 'php/gas/gas-youtube-functions.php',
                type: 'POST',
                data: $(this).serialize(),
                beforeSend: function() {
                    $('#video-upload-message').html('Uploading...');
                },
                success: function(r) {
                    if(typeof r === 'object') {
                       r = r;
                    }else {
                        try {
                            r = JSON.parse(r);
                        } catch(e) {
                            $('#video-upload-message').html('Error parsing server response.');
                            return;
                        }
                    }
                    if (r.status === 'success') {
                        urlParams.set('a', '#youtube');
                        urlParams.set('i', '#video-upload-message');
                        urlParams.set('m', r.message);
                        // 3. Assign it back to window.location to reload the page
                        window.location.search = urlParams.toString();
                    } else if (r.status === 'error') {
                        if (Array.isArray(r.message)) {
                            $('#video-upload-message').html(r.message.join('<br/>'));
                        } else {
                            $('#video-upload-message').html(r.message);
                        }
                    } else if (r.status === 'server_error') {
                        $('#video-upload-message').html(r.message);
                    } else {
                        $('#video-upload-message').html('Unexpected response from server.');
                    }
                    
                },
                error: function(r) {
                    if(Array.isArray(r.message)) {
                        $('#video-upload-message').html(r.message.join('<br/>'));
                    } else {
                        $('#video-upload-message').html(r.message);
                    }
                }
            });
        });
        $(document).on('click','#delete-selected-videos', function(e) {
            e.preventDefault();
            var selectedVideos = $('input[name="video_ids[]"]:checked');
            if (selectedVideos.length === 0) {
                alert('Please select at least one video to delete or catalog.');
                return false;
            }
            var formData = $('#video-edit-form').serialize() + '&deletevideos=1';
            //var actionType = $(document.activeElement).attr('name');
            /*
            if (actionType === 'deletevideos') {
                
                if (!confirm('Are you sure you want to delete the selected videos? This action cannot be undone.')) {
                    return false;
                }
            }
            if (actionType === 'catalogvideos') {
                if (!confirm('Are you sure you want to catalog the selected videos?')) {
                    return false;
                }
            }*/
            $.ajax({
                url: 'php/gas/gas-youtube-functions.php',
                type: 'POST',
                data: formData,
                beforeSend: function() {
                    $('#video-edit-message').html('Processing...');
                },
                success: function(r) {
                    if(typeof r === 'object') {
                       r = r;
                    }else {
                        try {
                            r = JSON.parse(r);
                        } catch(e) {
                            $('#video-edit-message').html('Error parsing server response.');
                            return;
                        }
                    }
                    if (r.status === 'success') {
                        $('#video-edit-message').html(r.message);
                        urlParams.set('a', '#youtube');
                        urlParams.set('i', '#video-edit-message');
                        /*
                        if(actionType === 'deletevideos') {
                            urlParams.set('a', '#youtube');
                            urlParams.set('i', '#video-edit-message');
                        } else if(actionType === 'catalogvideos') {
                        urlParams.set('a', '#catalog');
                        //set catalog message if cataloging
                        }*/
                        urlParams.set('m', r.message);
                        // 3. Assign it back to window.location to reload the page
                        window.location.search = urlParams.toString();
                    } else if (r.status === 'error') {
                        if (Array.isArray(r.message)) {
                            $('#video-edit-message').html(r.message.join('<br/>'));
                        } else {
                            $('#video-edit-message').html(r.message);
                        }
                    } else if (r.status === 'server_error') {
                        $('#video-edit-message').html(r.message);
                    } else {
                        $('#video-edit-message').html('Unexpected response from server.');
                    }
                    
                },
                error: function(response) {
                    $('#video-edit-message').html(response);
                }
            });
        });
        /*
        $(document).on('click', '#delete-selected-videos', function(e) {
            e.preventDefault();
            $('#video-edit-form').trigger('submit');
        });
        $(document).on('click', '#catalog-selected-videos', function(e) {
            e.preventDefault();
            $('#video-edit-form').trigger('submit');
        });*/
    </script>
    </div>