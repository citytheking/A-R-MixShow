<?php
require_once __DIR__ . '/php/functions/public-errors.php';
require_once __DIR__ . '/php/structure/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/php/functions/public-csrf.php';
header('Cache-Control: no-store');
// Rest of your code
?>
<?php include 'php/structure/databasetables.php'; ?>
<?php // include 'php/userservices.php'; ?>
<?php // include 'php/userservices-edit.php'; ?>
<?php include 'php/structure/adminservices.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Street A&R Mixshow</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/player.css">
    <link rel="icon" href="images/logo.png" type="image/png">
    <script src="https://code.jquery.com/jquery-4.0.0.min.js" integrity="sha256-OaVG6prZf4v69dPg6PhVattBXkcOWQB62pdZ3ORyrao=" crossorigin="anonymous"></script>
    <meta name="public-csrf-token" content="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <script src="js/public-csrf.js"></script>
    <meta name="admin-csrf-token" content="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <script src="js/admin-csrf.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js"></script>
</head>
<body>
    <header>
        <div class="site-title">The Street A&R Mixshow</div>
        <div class="header-logo-container">
            <img class="header-logo" src="images/logo.png" alt="The Street A&R Mixshow Logo">
        </div>
        <button class="nav-button">Menu</button>
        <section id="navigation" class="page-section">
        
        </section>
    </header>
    <?php include 'php/structure/user-modals.php'; ?>
    <div id="edit-song-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Song</h2>
            <form id="edit-song-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editsong"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <input type="text" name="new_name" id="new_name" placeholder="New Song Title"><br/>
                <button name="submit_edit" type="submit">Submit Edit</button>
            </form>
        </div>
    </div>
    <div id="edit-episode-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Episode</h2>
            <form id="edit-episode-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editepisode"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <input type="text" name="new_name" id="new_name" placeholder="New Episode Title"><br/>
                <button name="submit_edit" type="submit">Submit Edit</button>
            </form>
        </div>
    </div>
    <div id="edit-video-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Video</h2>
            <form id="edit-video-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editvideo"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <input type="text" name="new_video_title" id="new_video_title" placeholder="New Video Title"><br/>
                <input type="text" name="new_video_artist" id="new_video_artist" placeholder="New Artist Name"><br/>
                <input type="text" name="new_youtube_id" id="new_youtube_id" placeholder="New YouTube Video ID"><br/>
                <button name="submit_edit" type="submit">Submit Edit</button>
            </form>
        </div>
    </div>

    <div id="edit-subscription-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Subscription</h2>
            <form id="edit-subscription-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editmail'; ?>">
                <input type="hidden" name="edit_id" id="edit_subscription_id" value="">
                <input class="form-text-input" type="text" name="new_mail_name" id="edit_subscription_name" placeholder="Name"><br/>
                <input class="form-text-input" type="email" name="new_mail_email" id="edit_subscription_email" placeholder="Email address" required><br/>
                <button name="edit_mail" type="submit">Save</button>
            </form>
        </div>
    </div>
    <div id="edit-subscription-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Video</h2>
            <form id="edit-video-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editvideo"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <input type="text" name="new_subscriber_name"placeholder="New Name"><br/>
                <input type="text" name="new_subscriber_email" placeholder="New Email"><br/>
                <button name="submit_edit" type="submit">Submit Edit</button>
            </form>
        </div>
    </div>

    <!-- Send Email -->
    <form class="edit-section" id="send-email-form" method="post" action="#">
        <h2>Send Email</h2>
        <label for="email-recipient">To</label><br/>
        <input type="text" class="form-text-input" id="email-recipient" name="recipient" placeholder="Recipient Email" required><br/>
        <!--
        <label for="email-recipient">To</label><br/>
        <input type="checkbox" value="all">All Subscribers
        -->
        <?php
            /*
            $mstmt = $pdo->query('SELECT id, name, email FROM mailinglist ORDER BY created_at DESC');
            $mrows = $mstmt->fetchAll(PDO::FETCH_ASSOC);
            if ($mrows) {
                foreach ($mrows as $mr) {
                    echo '<input type="checkbox" name="recipients[]" value="' . htmlspecialchars($mr['email']) . '"> ' . htmlspecialchars($mr['name']) . ' &lt;' . htmlspecialchars($mr['email']) . '&gt;<br/>';
                }
            }*/
        ?>
        <input class="form-text-input" type="text" name="subject" placeholder="Subject" required><br/>
        <textarea class="form-text-input email-textarea" name="message" placeholder="Message body" required></textarea><br/>
        <button id="send-email-button" type="submit">Send Email</button>
        <span id="send-email-status" class="form-message"></span>
    </form>
    <!-- Mailing List Management -->
    <form class="edit-section" id="mailing-add-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=addmail'; ?>">
        <h2>Mailing List</h2>
        <input class="form-text-input" type="text" name="mail_name" placeholder="Name"><br/>
        <input class="form-text-input" type="email" name="mail_email" placeholder="Email address" required><br/>
        <button name="mailing_add" type="submit">Add Email</button>
        <?php if (isset($mailingMessage)) {
            echo '<span class="form-message">' . $mailingMessage . '</span><br/>';
        } ?>
    </form>
    <form class="edit-section" id="mailing-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editmail'; ?>">
        <?php
        $stmt = $pdo->query('SELECT id, name, email FROM mailinglist ORDER BY created_at DESC');
        $mailrows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($mailrows) {
            foreach ($mailrows as $m) {
                echo '<div data-id="' . $m['id'] . '" class="mail-item"><input type="checkbox" name="mail_ids[]" value="' . $m['id'] . '"> ' . htmlspecialchars($m['name']) . ' &lt;' . htmlspecialchars($m['email']) . '&gt; <button type="button" class="edit-mail-button" data-id="' . $m['id'] . '">Edit</button><br/></div>';
            }
        } else {
            echo 'No mailing-list entries found.<br/>';
        }
        ?>
        <input type="hidden" id="mailing-order" name="mailing_order">
        <button name="deletemailing" type="submit">Delete Selected Emails</button>
        <?php if (isset($mailingEditMessage)) {
            echo '<span class="form-message">' . $mailingEditMessage . '</span><br/>';
        } ?>
    </form>
    <!-- YouTube Videos Management -->
    <form class="edit-section" id="video-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=uploadvideo'; ?>">
        <h2>YouTube Videos</h2>
        <input class="form-text-input" type="text" name="youtube_title" placeholder="Video Title" required><br/>
        <input class="form-text-input" type="text" name="youtube_artist" placeholder="Artist Name" required><br/>
        <input class="form-text-input" type="text" name="youtube_id" placeholder="YouTube Video ID (e.g. dQw4w9WgXcQ)" required><br/>
        <button name="video_upload" type="submit">Add Video</button>
        <?php if (isset($videouploadMessage)) {
            echo '<span class="form-message">' . $videouploadMessage . '</span><br/>';
        } ?>
    </form>

    <form class="edit-section" id="video-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editvideo'; ?>">
        <?php
        $stmt = $pdo->query('SELECT id, title, artist, youtube_id, position, postid FROM videos ORDER BY position ASC');
        $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($videos) {
            foreach ($videos as $video) {
                echo '<div data-postid="' . $video['id'] . '" class="song-item"><input type="checkbox" name="video_ids[]" value="' . $video['id'] . '"> ' . htmlspecialchars($video['title']) . ' by ' . htmlspecialchars($video['artist']) . ' (YouTube ID: ' . htmlspecialchars($video['youtube_id']) . ') <button type="button" class="edit-video-button" data-id="' . $video['id'] . '">Edit</button><br/></div>';
            }
        } else {
            echo 'No videos found.<br/>';
        }
        ?>
        <input type="hidden" id="video-order" name="video_order">
        <button name="deletevideos" type="submit">Delete Selected Videos</button>
        <?php if (isset($videoreorderMessage)) {
            echo '<span class="form-message">' . $videoreorderMessage . '</span><br/>';
        } ?>
        <?php if (isset($videoeditMessage)) {
            echo '<span class="form-message">' . $videoeditMessage . '</span><br/>';
        } ?>
    </form>

                <!-- Live stream settings -->
                <form class="edit-section" id="livestream-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=savelive'; ?>">
                    <h2>Live Stream</h2>
                    <label for="live_embed">Embed Code (paste iframe embed):</label><br/>
                    <textarea class="form-text-input" id="live_embed" name="live_embed" rows="5" placeholder="&lt;iframe ...&gt;...&lt;/iframe&gt;"><?php echo htmlspecialchars($livestreamRow['embed_code'] ?? ''); ?></textarea><br/>
                    <label for="live_on">Live On</label>
                    <input type="checkbox" id="live_on" name="live_on" <?php if (!empty($livestreamRow['is_live'])) echo 'checked'; ?>><br/>
                    <button name="set_livestream" type="submit">Save Live Settings</button>
                    <?php if (isset($livestreamMessage)) { echo '<span class="form-message">' . $livestreamMessage . '</span><br/>'; } ?>
                </form>

                <!-- Submissions management -->
                <section class="edit-section" id="submissions-manage">
                    <h2>Submissions</h2>
                    <?php
                        $stmt = $pdo->query('SELECT id, name, email, title, artist, description, filepath, created_at FROM submissions ORDER BY created_at DESC');
                        $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        if ($submissions) {
                            echo '<table id="submissions-table" style="width:100%;border-collapse:collapse">';
                            echo '<thead><tr><th>Name</th><th>Email</th><th>Title</th><th>Artist</th><th>File</th><th>Submitted</th><th>Actions</th></tr></thead><tbody>';
                            foreach ($submissions as $s) {
                                $fileLink = htmlspecialchars($s['filepath']);
                                echo '<tr data-id="' . $s['id'] . '">';
                                echo '<td>' . htmlspecialchars($s['name']) . '</td>';
                                echo '<td>' . htmlspecialchars($s['email']) . '</td>';
                                echo '<td class="sub-title">' . htmlspecialchars($s['title']) . '</td>';
                                echo '<td class="sub-artist">' . htmlspecialchars($s['artist']) . '</td>';
                                echo '<td><a target="_blank" href="' . $fileLink . '">File</a></td>';
                                echo '<td>' . $s['created_at'] . '</td>';
                                echo '<td><button type="button" class="edit-submission-btn">Edit</button> <button type="button" class="delete-submission-btn">Delete</button></td>';
                                echo '</tr>';
                            }
                            echo '</tbody></table>';
                        } else {
                            echo 'No submissions found.';
                        }
                    ?>
                </section>

                <div id="edit-submission-modal" class="modal">
                    <div class="modal-content">
                        <span class="close-button">&times;</span>
                        <h2>Edit Submission</h2>
                        <form id="edit-submission-form">
                            <input type="hidden" name="id" id="edit-sub-id">
                            <label>Name</label><br/><input type="text" name="name" id="edit-sub-name"><br/>
                            <label>Email</label><br/><input type="email" name="email" id="edit-sub-email"><br/>
                            <label>Title</label><br/><input type="text" name="title" id="edit-sub-title"><br/>
                            <label>Artist</label><br/><input type="text" name="artist" id="edit-sub-artist"><br/>
                            <label>Description</label><br/><textarea name="description" id="edit-sub-desc" rows="4" maxlength="1000"></textarea><br/>
                            <button type="submit">Save</button>
                        </form>
                    </div>
                </div>

    <main>
        <section id = "gas-body" class="page-section">
            <div class="container">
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

                <form class="edit-section" id="song-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editsong"; ?>" enctype="multipart/form-data">
                    <?php
                    $stmt = $pdo->query('SELECT id, title, artist, position, postid FROM playlist ORDER BY position DESC');
                    $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($songs) {
                        foreach ($songs as $song) {
                            echo '<div data-id="' . $song['id'] . '" class="song-item"><input type="checkbox" name="song_ids[]" value="' . $song['id'] . '"> ' . htmlspecialchars($song['title']) . ' by ' . htmlspecialchars($song['artist']) . '<button type="button" class="edit-song-button" data-id="' . $song['id'] . '">Edit</button><br/></div>';
                        }
                    } else {
                        echo 'No songs found in the playlist.<br/>';
                    }
                    ?>
                    <input type="hidden" id="song-order" name="song_order">
                    <button name="deletesongs" type="submit">Delete Selected Songs</button>
                     <?php if (isset($playlistreorderMessage)) {
                        echo '<span class="form-message">' . $playlistreorderMessage . '</span><br/>';
                    } ?>
                    <!--<button name="playlist_edit" type="submit">Edit Song</button>-->
                    <?php if (isset($playlisteditmessage)) {
                        echo '<span class="form-message">' . $playlisteditmessage . '</span><br/>';
                    } ?>
                </form>                

                <form class="edit-section" id="episode-upload-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=uploadepisode"; ?>" enctype="multipart/form-data">
                    <h2>Episodes</h2>
                    <input class="form-text-input" type="text" name="title" placeholder="Episode Title" required><br/>
                    <textarea class="form-text-input" maxlength="1000" name="description" placeholder="Episode Description" required></textarea><br/>
                    Episode File: <br/>
                    <div id="episode-dropzone" class="dropzone"></div>
                    <button name="episodes_upload" type="submit">Upload Episode</button>
                    <?php if (isset($episodeuploadmessage)) {
                        echo '<span class="form-message">' . $episodeuploadmessage . '</span><br/>';
                    } ?>
                </form>

                <form class="edit-section" id="episode-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editepisode"; ?>" enctype="multipart/form-data">
                    <?php
                    $stmt = $pdo->query('SELECT id, title FROM episodes');
                    $episodes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($episodes) {
                        foreach ($episodes as $episode) {
                            echo '<div data-id="' . $episode['id'] . '" class="episode-item"><input type="checkbox" name="episode_ids[]" value="' . $episode['id'] . '"> ' . htmlspecialchars($episode['title']) . '<button type="button" class="edit-episode-button" data-id="' . $episode['id'] . '">Edit</button><br/></div>';
                        }
                    } else {
                        echo 'No episodes found.<br/>';
                    }
                    ?>
                    <input type="hidden" id="episode-order" name="episode_order">
                     <?php if (isset($episodereorderMessage)) {
                        echo '<span class="form-message">' . $episodereorderMessage . '</span><br/>';
                    } ?>
                    <button name="deleteepisodes" type="submit">Delete Selected Episodes</button>
                    <!--<button name="episodes_edit" type="submit">Edit Episode</button>-->
                    <?php if (isset($episodeeditMessage)) {
                        echo '<span class="form-message">' . $episodeeditMessage . '</span><br/>';
                    } ?>
                </form>

            </div>
        </section>
        <footer>
            <section id="socials" class="page-section"></section>
                
                <div class="social soical-links"> 
                    <a href="https://instagram.com/streetaandrmixshow" title="Instagram">IG</a>
                    <!--<a href="https://twitter.com/streetaandrmixshow" title="Twitter">𝕏</a>
                    <a href="#" title="YouTube">YT</a>-->
                </div>
               
                
            </section>
            <section id="copyright" class="page-section">
                <p>&copy; 2026 The Street A&R Mixshow. All rights reserved.</p>
            </section>
            
        </footer>
    </main>
    <?php include 'php/functions/radio-loadepisodes.php'; ?>
    <?php include 'php/functions/radio-loadplaylist.php'; ?>
    <?php include 'php/functions/radio-loadlivestream.php'; ?>
    <script>
        var loggedIn = false;
        <?php if (isset($_SESSION['username'])) { echo 'loggedIn = true;'; } ?>
        var playlistFiles = <?php echo json_encode($playlistFiles); ?>;
        var mailingList = <?php echo json_encode($mailingList ?? []); ?>;
        var episodeFiles = <?php echo json_encode($episodeFiles); ?>;
        var videoFiles = <?php echo json_encode($videos) ?>;
        // Initialize SortableJS for songs
        var currentSongOrder = playlistFiles.map(s => s.position);
        var songSortable = new Sortable(document.getElementById('song-edit-form'), { 
            draggable: '.song-item',
            animation: 150, 
            onEnd: function (evt) {
                var newOrder = [];
                $('.song-item').each(function() {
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
        // Initialize SortableJS for episodes
        var currentEpisodeOrder = episodeFiles.map(e => e.position);
        var episodeSortable = new Sortable(document.getElementById('episode-edit-form'), { 
            draggable: '.episode-item',
            animation: 150,
            onEnd: function (evt) {
                var newOrder = [];
                $('.episode-item').each(function() {
                    var episodeInfo = {
                        id: $(this).data('id'),
                        position: $(this).index()
                    };
                    newOrder.push(episodeInfo);
                });
                var jsonNewOrder = JSON.stringify(newOrder);    
                if (JSON.stringify(newOrder) !== JSON.stringify(currentEpisodeOrder)) {
                    $('#episode-order').val(JSON.stringify(newOrder));
                }
                var whichtable = "episodes";
                $.ajax({
                    type: "POST",
                    url: "php/functions/radio-reorder.php",
                    contentType: 'application/json; charset=utf-8',
                    data: JSON.stringify({ table: whichtable, order: newOrder }),
                    success: function(response) {
                        console.log("Server Response:", response);
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error: " + status + " - " + error);
                        console.error("Response Text: " + xhr.responseText);
                    }
                });
            }
        });
        var currentVideoOrder = videoFiles.map(v => v.position);
        var videoSortable = new Sortable(document.getElementById('video-edit-form'), { 
            draggable: '.video-item',
            animation: 150,
            onEnd: function (evt) {
                var newOrder = [];
                $('.video-item').each(function() {
                    var videoInfo = {
                        id: $(this).data('id'),
                        position: $(this).index()
                    };
                    newOrder.push(videoInfo);
                });
                var jsonNewOrder = JSON.stringify(newOrder);    
                if (JSON.stringify(newOrder) !== JSON.stringify(currentVideoOrder)) {
                    $('#video-order').val(JSON.stringify(newOrder));
                }
                var whichtable = "videos";
                $.ajax({
                    type: "POST",
                    url: "php/functions/radio-reorder.php",
                    contentType: 'application/json; charset=utf-8',
                    data: JSON.stringify({ table: whichtable, order: newOrder }),
                    success: function(response) {
                        console.log("Server Response:", response);
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error: " + status + " - " + error);
                        console.error("Response Text: " + xhr.responseText);
                    }
                });
            }
        });
        /*
        songSortable.onEnd(function (evt) {
            var newOrder = {};
            $('#song-edit-form input[name="song_ids[]"]').each(function() {
                var songInfo = {
                    id: $(this).val(),
                    position: $(this).index()
                };
                newOrder.push(songInfo);
            });
            if (JSON.stringify(newOrder) !== JSON.stringify(currentSongOrder)) {
                $('#song-order').val(JSON.stringify(newOrder));
            }
            $.ajax({
                type: "POST",
                url: "reorder.php",
                data: { table: "playlist", order: newOrder }, // Wrap the array in a key
                success: function(response) {
                    console.log("Server Response:", response);
                }
            });
        });
        episodeSortable.onEnd(function (evt) {
            var newOrder = {};
            $('#episode-edit-form input[name="episode_ids[]"]').each(function() {
                var episodeInfo = {
                    id: $(this).val(),
                    position: $(this).index()
                };
                newOrder.push(episodeInfo);
            });
            if (JSON.stringify(newOrder) !== JSON.stringify(currentEpisodeOrder)) {
                $('#episode-order').val(JSON.stringify(newOrder));

            }
            $.ajax({
                type: "POST",
                url: "reorder.php",
                data: { table: "episode", order: newOrder }, // Wrap the array in a key
                success: function(response) {
                    console.log("Server Response:", response);
                }
            });
        });*/
        function createsongeditForm(songId, currentTitle, currentArtist) {

            /*
            $('.edit-song-button[data-id="' + songId + '"]').after(
                'button class="cancel-edit-button" data-id="' + songId + '">Cancel</button>' +
                '<div class="edit-form" id="edit-form-' + songId + '">' +
                '<input type="text" name="new_title" value="' + currentTitle + '" placeholder="New Title"><br/>' +
                '<input type="text" name="new_artist" value="' + currentArtist + '" placeholder="New Artist"><br/>' +
                '<button class="submit-edit-button" data-id="' + songId + '">Submit Edit</button>' +
                '</div>'
            );
            */
            $('#edit-song-modal').html(
                '<form enctype="multipart/form-data" action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" class="edit-form" id="edit-form-' + songId + '">' +
                '<button type="button"  class="cancel-song-edit-button" data-id="' + songId + '">x</button>' +
                '<input type="text" name="new_title" value="' + currentTitle + '" placeholder="New Title"><br/>' +
                '<input type="text" name="new_artist" value="' + currentArtist + '" placeholder="New Artist"><br/>' +
                '<div id="new-art-dropzone-' + songId + '" class="dropzone new-art-dropzone"></div>' +
                '<input type="hidden" name="edit_id" value="' + songId + '">' +
                '<button class="submit-edit-button" name="edit_song" data-id="' + songId + '">Submit Edit</button>' +
                '</form>'
            )
            // initialize dropzone for this modal
            if (typeof Dropzone !== 'undefined') {
                Dropzone.autoDiscover = false;
                new Dropzone('#new-art-dropzone-' + songId, { url: '/', autoProcessQueue: false, maxFiles: 1, acceptedFiles: 'image/*' });
            }
        };
        function createepisodeeditForm(episodeId, currentTitle, currentDescription) {

            /*
            $('.episode-edit-button[data-id="' + episodeId + '"]').after(
                'button class="cancel-episode-edit-button" data-id="' + episodeId + '">Cancel</button>' +
                '<div class="edit-form" id="edit-form-' + episodeId + '">' +
                '<input type="text" name="new_title" value="' + currentTitle + '" placeholder="New Title"><br/>' +
                '<input type="text" name="new_description" value="' + currentDescription + '" placeholder="New Description"><br/>' +
                '<button class="submit-edit-button" data-id="' + episodeId + '">Submit Edit</button>' +
                '</div>'
            );
            */
            $('#edit-episode-modal').html(
                '<form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" class="edit-form" id="edit-form-' + episodeId + '">' +
                '<button type="button" class="cancel-episode-edit-button" data-id="' + episodeId + '">x</button>' +
                '<input type="text" name="new_title" value="' + currentTitle + '" placeholder="New Title"><br/>' +
                '<textarea maxlength="1000" name="new_description" placeholder="New Description">' + currentDescription + '</textarea><br/>' +
                '<input type="hidden" name="edit_id" value="' + episodeId + '">' +
                '<button class="submit-edit-button" name="edit_episode" data-id="' + episodeId + '">Submit Edit</button>' +
                '</form>'
            )
        };
        function createvideoeditForm(songId, currentTitle, currentArtist, currentYT) {

            /*
            $('.edit-song-button[data-id="' + songId + '"]').after(
                'button class="cancel-edit-button" data-id="' + songId + '">Cancel</button>' +
                '<div class="edit-form" id="edit-form-' + songId + '">' +
                '<input type="text" name="new_title" value="' + currentTitle + '" placeholder="New Title"><br/>' +
                '<input type="text" name="new_artist" value="' + currentArtist + '" placeholder="New Artist"><br/>' +
                '<button class="submit-edit-button" data-id="' + songId + '">Submit Edit</button>' +
                '</div>'
            );
            */
            $('#edit-video-modal').html(
                '<form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" class="edit-form" id="edit-form-' + songId + '">' +
                '<button type="button"  class="cancel-video-edit-button" data-id="' + songId + '">x</button>' +
                '<input type="text" name="new_video_title" value="' + currentTitle + '" placeholder="New Title"><br/>' +
                '<input type="text" name="new_video_artist" value="' + currentArtist + '" placeholder="New Artist"><br/>' +
                '<input type="text" name="new_youtube_id" value="' + currentYT + '" placeholder="New URL"><br/>' +
                '<input type="hidden" name="edit_id" value="' + songId + '">' +
                '<button class="submit-edit-button" name="edit_video" data-id="' + songId + '">Submit Edit</button>' +
                '</form>'
            )
            // initialize dropzone for this modal
        };
        $(document).on('click', '.edit-song-button', function() {
            $('#edit-song-modal').show();
            var songId = $(this).data('id');
            var currentTitle = playlistFiles.find(s => s.id == songId).name;
            var currentArtist = playlistFiles.find(s => s.id == songId).artist;
            createsongeditForm(songId, currentTitle, currentArtist);
        });
        $(document).on('click', '.cancel-song-edit-button', function() {
            var thisId = $(this).data('id');
            $('#edit-form-' + thisId).remove();
            $(this).remove();
            $('#edit-song-modal').hide();
        });
        $(document).on('click', '.edit-episode-button', function() {
            $('#edit-episode-modal').show();
            var episodeId = $(this).data('id');
            var currentTitle = episodeFiles.find(e => e.id == episodeId).title;
            var currentDescription = episodeFiles.find(e => e.id == episodeId).description ;
            createepisodeeditForm(episodeId, currentTitle, currentDescription);
        });
        $(document).on('click', '.cancel-episode-edit-button', function() {
            var thisId = $(this).data('id');
            $('#edit-form-' + thisId).remove();
            $(this).remove();
            $('#edit-episode-modal').hide();
        });
        $(document).on('click', '.edit-video-button', function() {
            $('#edit-video-modal').show();
            var episodeId = $(this).data('id');
            var currentTitle = videoFiles.find(e => e.id == episodeId).title;
            var currentArtist = videoFiles.find(e => e.id == episodeId).artist;
            var currentYT = videoFiles.find(e => e.id == episodeId).youtube_id;
            createvideoeditForm(episodeId, currentTitle, currentArtist, currentYT);
        });
        $(document).on('click', '.cancel-video-edit-button', function() {
            var thisId = $(this).data('id');
            $('#edit-form-' + thisId).remove();
            $(this).remove();
            $('#edit-video-modal').hide();
        });
        // Submissions edit modal builder
        function createsubmissioneditForm(subId, currentName, currentEmail, currentTitle, currentArtist, currentDescription) {
            $('#edit-submission-modal').html(
                '<div class="modal-content">'
                + '<span class="close-button">&times;</span>'
                + '<h2>Edit Submission</h2>'
                + '<form enctype="multipart/form-data" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" class="edit-form" id="edit-sub-form-' + subId + '">' 
                + '<button type="button" class="cancel-submission-edit-button" data-id="' + subId + '">x</button>'
                + '<input type="hidden" name="edit_submission_id" value="' + subId + '">' 
                + '<label>Name</label><br/><input type="text" name="edit_sub_name" value="' + (currentName || '') + '"><br/>'
                + '<label>Email</label><br/><input type="email" name="edit_sub_email" value="' + (currentEmail || '') + '"><br/>'
                + '<label>Title</label><br/><input type="text" name="edit_sub_title" value="' + (currentTitle || '') + '"><br/>'
                + '<label>Artist</label><br/><input type="text" name="edit_sub_artist" value="' + (currentArtist || '') + '"><br/>'
                + '<label>Description</label><br/><textarea name="edit_sub_description" rows="4" maxlength="1000">' + (currentDescription || '') + '</textarea><br/>'
                + '<button type="submit" name="edit_submission">Save</button>'
                + '</form>'
                + '</div>'
            );
        }

        // Open submission edit modal and populate from table row
        $(document).on('click', '.edit-submission-btn', function() {
            $('#edit-submission-modal').show();
            var $tr = $(this).closest('tr');
            var subId = $tr.data('id');
            var name = $tr.find('td').eq(0).text().trim();
            var email = $tr.find('td').eq(1).text().trim();
            var title = $tr.find('td').eq(2).text().trim();
            var artist = $tr.find('td').eq(3).text().trim();
            // description not present in table row; leave blank
            createsubmissioneditForm(subId, name, email, title, artist, '');
        });
        $(document).on('click', '.cancel-submission-edit-button', function() {
            var thisId = $(this).data('id');
            $('#edit-sub-form-' + thisId).remove();
            $(this).remove();
            $('#edit-submission-modal').hide();
        });
        // Subscriptions edit modal builder
        function createsubscriptioneditForm(subId, currentName, currentEmail) {
            $('#edit-subscription-modal').html(
                '<div class="modal-content">'
                + '<span class="close-button">&times;</span>'
                + '<h2>Edit Subscription</h2>'
                + '<form id="edit-subscription-form-inner" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editmail'; ?>">'
                + '<input type="hidden" name="edit_id" value="' + subId + '">' 
                + '<input class="form-text-input" type="text" name="new_mail_name" id="edit_sub_name_inner" value="' + (currentName || '') + '" placeholder="Name"><br/>'
                + '<input class="form-text-input" type="email" name="new_mail_email" id="edit_sub_email_inner" value="' + (currentEmail || '') + '" placeholder="Email address" required><br/>'
                + '<button name="edit_mail" type="submit">Save</button>'
                + '</form>'
                + '</div>'
            );
        }

        // Open subscription edit modal and populate
        $(document).on('click', '.edit-mail-button', function() {
            $('#edit-subscription-modal').show();
            var mailId = $(this).data('id');
            var entry = mailingList.find(m => m.id == mailId) || {};
            createsubscriptioneditForm(mailId, entry.name || '', entry.email || '');
        });
        $(document).on('click', '.cancel-subscription-edit-button, #edit-subscription-modal .close-button', function() {
            $('#edit-subscription-modal').hide();
        });

        // Subscription edit validation moved to server-side in php/structure/adminservices.php
        
    </script>

    <script>
        // Dropzone setup
        Dropzone.autoDiscover = false;
        var songArtDZ = new Dropzone('#songart-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'image/*' });
        var songFileDZ = new Dropzone('#songfile-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'audio/*,video/mp4' });
        var episodeDZ = new Dropzone('#episode-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, maxFilesize: 500, acceptedFiles: 'audio/*,video/mp4,video/quicktime' });

        // Progress bar helpers
        function ensureProgressBar(containerSelector){
            var $container = $(containerSelector);
            if ($container.find('.dz-progress-container').length === 0) {
                $container.append('<div class="dz-progress-container" style="margin-top:8px;"><div class="dz-progress" style="background:#eee;width:100%;height:8px;border-radius:4px;overflow:hidden;"><div class="dz-progress-bar" style="background:#3b82f6;width:0%;height:100%;transition:width .2s"></div></div><div class="dz-progress-text" style="font-size:12px;margin-top:4px;color:#333"></div></div>');
            }
            $container.find('.dz-progress-bar').css('width','0%');
            $container.find('.dz-progress-text').text('');
        }
        function updateProgressBar(containerSelector, percent){
            var $container = $(containerSelector);
            if ($container.find('.dz-progress-container').length === 0) ensureProgressBar(containerSelector);
            $container.find('.dz-progress-bar').css('width', percent + '%');
            $container.find('.dz-progress-text').text(Math.round(percent) + '%');
            if (percent >= 100) {
                setTimeout(function(){ $container.find('.dz-progress-text').text('Processing...'); }, 300);
            }
        }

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
            ensureProgressBar('#songfile-dropzone');
            $.ajax({
                url: $(form).attr('action'),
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
                        }
                    }, false);
                    return xhr;
                },
                success: function(resp){ updateProgressBar('#songfile-dropzone', 100); setTimeout(function(){ location.reload(); }, 800); },
                error: function(){ alert('Upload failed'); }
            });
        });

        // Intercept episode upload form submit
        $('#episode-upload-form').on('submit', function(e){
            e.preventDefault();
            var form = this;
            var fd = new FormData(form);
            if (episodeDZ.getAcceptedFiles().length > 0) {
                fd.append('episodes_upload', episodeDZ.getAcceptedFiles()[0], episodeDZ.getAcceptedFiles()[0].name);
            }
            // show progress UI for episode file
            ensureProgressBar('#episode-dropzone');
            $.ajax({
                url: $(form).attr('action'),
                method: 'POST',
                data: fd,
                contentType: false,
                processData: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function(evt){
                        if (evt.lengthComputable) {
                            var percent = (evt.loaded / evt.total) * 100;
                            updateProgressBar('#episode-dropzone', percent);
                        }
                    }, false);
                    return xhr;
                },
                success: function(resp){ updateProgressBar('#episode-dropzone', 100); setTimeout(function(){ location.reload(); }, 800); },
                error: function(){ alert('Upload failed'); }
            });
        });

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
                    url: $form.attr('action'),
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

        // Send Email form AJAX submit
        $('#send-email-form').on('submit', function(e){
            e.preventDefault();
            var $form = $(this);
            var $status = $('#send-email-status');
            $status.text('Sending...');
            var data = $form.serialize();
            $.ajax({
                url: 'php/functions/sendemail.php',
                type: 'POST',
                data: data,
                success: function(resp){
                    $status.text('Email sent successfully');
                    $form[0].reset();
                },
                error: function(xhr, status, err){
                    $status.text('Error sending email');
                    console.error('Send email error:', status, err, xhr.responseText);
                }
            });
        });
    </script>

    <?php $legacyPublicNav = true; include 'php/structure/nav.php'; unset($legacyPublicNav); ?>
    <script src="js/user-services.js"></script>
    <script src="js/livestream.js"></script>
    <script>
        $('.modal').hide();
        setUpNav();
    </script>
</body>
</html>