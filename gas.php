<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
require_once __DIR__ . '/php/structure/admin-auth.php';
$adminStatus = adminAuthStatus();
require_once __DIR__ . '/php/functions/public-csrf.php';
header('Cache-Control: no-store');
if ($adminStatus !== 200) {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || $adminStatus !== 401) {
        http_response_code($adminStatus);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        exit('Administrator authorization required.');
    }
    ?>
    <!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin login</title><link rel="stylesheet" href="css/style.css"><meta name="public-csrf-token" content="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>"><script src="js/public-csrf.js"></script></head>
    <body><main><h1>Admin login</h1>
    <?php if ($adminStatus === 503): ?><p>Authorization is temporarily unavailable.</p><?php elseif ($adminStatus === 403): ?><p>This account does not have administrator access.</p><?php endif; ?>
    <form id="admin-login-form"><label>Username or email <input name="loginusername" required autocomplete="username"></label><label>Password <input type="password" name="password" required autocomplete="current-password"></label><button type="submit">Login</button><span id="gas-login-message" role="status"></span></form>
    <?php if ($adminStatus === 403): ?><button type="button" id="admin-logout">Logout</button><?php endif; ?>
    </main><script>
    document.getElementById('admin-login-form').addEventListener('submit', async function (event) {
        event.preventDefault();
        var message = document.getElementById('gas-login-message');
        try {
            var response = await fetch('php/functions/user-login-g.php', {method: 'POST', body: new FormData(this)});
            var data = await response.json();
            if (!response.ok || data.status === 'error') message.textContent = data.message || 'Login failed.';
            else window.location.reload();
        } catch (error) { message.textContent = 'An error occurred. Please try again later.'; }
    });
    var logout = document.getElementById('admin-logout');
    if (logout) logout.addEventListener('click', async function () { await fetch('php/functions/user-logout.php', {method: 'POST'}); window.location.reload(); });
    </script></body></html>
    <?php
    exit;
}
requireAdminCsrf();
if (empty($_SESSION['mail_csrf_token'])) {
    $_SESSION['mail_csrf_token'] = bin2hex(random_bytes(32));
}
// Rest of your code
?>
<?php include 'php/structure/databasetables.php'; ?>
<?php // include 'php/userservices.php'; ?>
<?php // include 'php/userservices-edit.php'; ?>
<?php include 'php/structure/new-adminservices.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Street A&R Mixshow</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/player.css">
    <link rel="stylesheet" href="css/comments.css">
    <link rel="stylesheet" href="css/page.css">
    <link rel="stylesheet" href="php/gas/gas-style.css">
    <link rel="icon" href="images/logo.png" type="image/png">
    <script src="https://code.jquery.com/jquery-4.0.0.min.js" integrity="sha256-OaVG6prZf4v69dPg6PhVattBXkcOWQB62pdZ3ORyrao=" crossorigin="anonymous"></script>
    <meta name="public-csrf-token" content="<?php echo htmlspecialchars(publicCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <script src="js/public-csrf.js"></script>
    <meta name="admin-csrf-token" content="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <script src="js/admin-csrf.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
</head>
<body class="gas-admin">
    <header>
        <div class="site-title">The Street A&R Mixshow</div>
        <div class="header-logo-container">
            <img class="header-logo" src="images/logo.png" alt="The Street A&R Mixshow Logo">
        </div>
        <button type="button" class="nav-button" aria-expanded="false" aria-controls="navigation">Menu</button>
        <section id="navigation" class="page-section" aria-label="Admin navigation">
        
        </section>
    </header>
    <?php include 'php/structure/user-modals.php'; ?>
    <!--
    <div id="edit-subscription-modal" class="modal edit-modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Subscription</h2>
            <form id="edit-subscription-form" method="post" action="<?php // echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editmail'; ?>">
                <input type="hidden" name="edit_id" id="edit_subscription_id" value="">
                <input class="form-text-input" type="text" name="new_mail_name" id="edit_subscription_name" placeholder="Name"><br/>
                <input class="form-text-input" type="email" name="new_mail_email" id="edit_subscription_email" placeholder="Email address" required><br/>
                <button name="edit_mail" type="submit">Save</button>
            </form>
        </div>
    </div>
    <div id="edit-subscriber-modal" class="modal edit-modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Subscriber</h2>
            <form id="edit-subscriber-form" method="post" action="<?php // echo htmlspecialchars($_SERVER['PHP_SELF'])."?a=editsubscriber"; ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <input type="text" name="new_subscriber_name"placeholder="New Name"><br/>
                <input type="text" name="new_subscriber_email" placeholder="New Email"><br/>
                <button name="submit_edit" type="submit">Submit Edit</button>
            </form>
        </div>
    </div>
-->
    <div id="edit-user-modal" class="modal edit-modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit User</h2>
            <form id="edit-user-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=edituser'; ?>">
                <input type="hidden" name="edit_id" id="edit_user_id" value="">
                <label for="edit_user_username">Username</label><br/>
                <input class="form-text-input" type="text" name="new_username" id="edit_user_username" placeholder="Username"><br/>
                <label for="edit_user_email">Email address</label><br/>
                <input class="form-text-input" type="email" name="new_email" id="edit_user_email" placeholder="Email address"><br/>
                <label for="edit_user_zipcode">Zip Code</label><br/>
                <input class="form-text-input" type="text" name="new_zipcode" id="edit_user_zipcode" placeholder="Zip Code"><br/>
                <label for="edit_user_location">Location</label><br/>
                <input class="form-text-input" type="text" name="new_location" id="edit_user_location" placeholder="Location"><br/>
                <label for="edit_user_admin_status">Admin Status:</label>
                <select name="new_admin_status" id="edit_user_admin_status">
                    <option value="0">User</option>
                    <option value="1">Comment Moderator</option>
                    <option value="2">Submissions Moderator</option>
                    <option value="3">Blogger</option>
                    <option value="4">Admin</option>
                    <option value="5">Gas</option>
                </select><br/>
                <button name="edit_user_submit" type="submit">Save</button>
            </form>
        </div>
    </div>
    <h1>Admin Panel</h1>
    <div id="error-message" class="form-message"></div>
    <div class="page" id="dashboard-page">
        <h2>Dashboard</h2>
        <?php 
            if(isset($_SESSION['profile']) && $_SESSION['profile']['itpaa'] > 3){
                echo '<p id="dashboard-welcome">Welcome to the admin panel. Use the navigation menu to manage content.</p>';
            }else if(isset($_SESSION['profile']) && $_SESSION['profile']['itpaa'] <= 3){
                echo '<p id="dashboard-welcome">Welcome, ' . htmlspecialchars($_SESSION['profile']['username']) . '. You are logged in as a moderator.</p><button id="moderator-logout-button">Logout</button>';
            }
        ?>
        <form class = "edit-section" id = "admin-login-form">
            <label for="admin-login-username">Admin Username</label><br/>
            <input class="form-text-input" type="text" name="admin_username" id="admin-login-username" placeholder="Admin Username" required><br/>
            <label for="admin-login-password">Admin Password</label><br/>
            <input class="form-text-input" type="password" name="admin_password" id="admin-login-password" placeholder="Admin Password" required><br/>
            <button name="admin_login_submit" type="submit">Login</button>
            <span id="gas-login-message" class="form-message"></span>
        </form>
        <script>
            var loggedIn = <?php echo isset($_SESSION['profile']) && $_SESSION['profile']['itpaa'] > 3 ? 'true' : 'false'; ?>;
            $(document).on('submit', '#admin-login-form', function(e) {
                e.preventDefault();
                var username = $('#admin-login-form input[name="admin_username"]').val();
                var password = $('#admin-login-form input[name="admin_password"]').val();
                var formData = {
                    loginusername: username,
                    password: password
                };
                $.ajax({
                    url: 'php/functions/user-login-g.php',
                    method: 'POST',
                    data: formData,
                    beforeSend: function() {
                        $('#gas-login-message').text('Logging in...');
                    },
                    success: function(response) {
                        if(response.status === 'error'){
                            $('#gas-login-message').html(response.message);
                        } else {
                            window.location.reload(); // Reload the page to reflect the logged-in state
                        }
                    },
                    error: function() {
                        $('#gas-login-message').text('An error occurred. Please try again later.');
                    }
                });
            });
            $('#moderator-logout-button').on('click', function() {
                $.ajax({
                    url: 'php/functions/user-logout.php',
                    method: 'POST',
                    success: function(response) {
                        window.location.replace(window.location.pathname);
                    },
                    error: function() {
                        $('#gas-login-message').text('An error occurred while logging out. Please try again later.');
                    }
                });
            });
           
        </script>
    </div>
    <div class ="page" id="users-management-page">
        <h2>Users</h2>
        <p>Manage user accounts and permissions.</p>
        <div id="user-list" class="edit-section">
        <?php 
        require_once __DIR__ . '/php/config/env.php';
        $pdo = appPdo([]);
        $users = $pdo->query('SELECT id, username, email, zipcode, location, admin FROM users')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($users as $user) {
            echo '<div class="user-item" data-id="' . $user['id'] . '">';
            echo '<span class="username">' . htmlspecialchars($user['username']) . '</span> ';
            echo '<span class="email">' . htmlspecialchars($user['email']) . '</span> ';
            echo '<span class="zipcode">' . htmlspecialchars($user['zipcode']) . '</span> ';
            echo '<span class="location">' . htmlspecialchars($user['location'] ?? '', ENT_QUOTES, 'UTF-8') . '</span> ';
            echo '<span class="admin-status">' . ($user['admin'] ? 'Admin' : 'User') . '</span> ';
            echo '<button class="edit-user" data-id="' . $user['id'] . '">Edit</button> ';
            echo '<button class="delete-user" data-id="' . $user['id'] . '">Delete</button>';
            echo '</div>';
        }
        ?>
        <script>
            $(document).ready(function() {
                $(document).on('click', '.edit-user', function() {
                    var userId = $(this).data('id');
                    // Populate the edit form with the user's current data
                    var userItem = $(this).closest('.user-item');
                    $('#edit_user_id').val(userId);
                    $('#edit_user_username').val(userItem.find('.username').text());
                    $('#edit_user_email').val(userItem.find('.email').text());
                    $('#edit_user_zipcode').val(userItem.find('.zipcode').text());
                    $('#edit_user_location').val(userItem.find('.location').text());
                    $('#edit_user_admin_status').val(parseInt(userItem.find('.admin-status').text(), 10));
                    $('#edit-user-modal').show();
                });

                $(document).on('click', '.close-button', function() {
                    $(this).closest('.modal').hide();
                });
                $(document).on('click', '.delete-user', function() {
                    var userId = $(this).data('id');
                    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                        $.ajax({
                            url: 'php/functions/delete-user.php',
                            method: 'POST',
                            data: { id: userId },
                            success: function(response) {
                                // Handle success response
                                location.reload();
                            },
                            error: function() {
                                // Handle error response
                                alert('An error occurred while trying to delete the user.');
                            }
                        });
                    }
                });
            });
        </script>
    </div>
    </div>
    <!-- Player For Gas -->
    <div class="page" id="player-page">
        <h2>Player</h2>
        <p>Test player functionality.</p>
        <?php include 'php/pages/radio-new.php'; ?>
        <?php include 'php/structure/comments.php'; ?>
        <?php include 'php/pages/interviews.php'; ?>
    </div>
    <div class="page" id="mailing-management-page">
    <!-- Send Email -->
        <form class="edit-section" id="send-email-form" method="post" action="#">
            <h2>Send Email</h2>
            <label for="email-recipient">To</label><br/>
            <input type="text" class="form-text-input" id="email-recipient" name="recipient" placeholder="Recipient Emails (comma-separated)"><br/>
            <label for="email-cc">CC</label><br/>
            <input type="text" class="form-text-input" id="email-cc" name="cc" placeholder="CC Emails (comma-separated)"><br/>
            <label for="email-bcc">BCC</label><br/>
            <input type="text" class="form-text-input" id="email-bcc" name="bcc" placeholder="BCC Emails (comma-separated)"><br/>
            <p>Select subscribers below to add them to BCC. Recipients in To and CC can see each other's addresses; BCC recipients are hidden. If To is empty, the site sender receives a copy.</p>
            <input type="hidden" name="mail_csrf_token" value="<?php echo htmlspecialchars($_SESSION['mail_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="admin_mailing" value="1">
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
            <label for="email-subject">Subject</label><br/>
            <input class="form-text-input" type="text" name="subject" id="email-subject" placeholder="Subject" required><br/>
            <label for="email-message">Message body</label><br/>
            <textarea class="form-text-input email-textarea" name="message" id="email-message" placeholder="Message body" required></textarea><br/>
            <button id="send-email-button" type="submit">Send Email</button>
            <span id="send-email-status" class="form-message"></span>
        </form>
        <!-- Mailing List Management -->
        <form class="edit-section" id="mailing-edit-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editmail'; ?>">
            <h2>Subscribers</h2>
            <label><input type="checkbox" id="mail-select-all"> Select all subscribers</label>
            <p>Use “Add to BCC” to choose recipients; the separate Delete checkbox selects entries for deletion.</p>
            <?php
            $stmt = $pdo->query('SELECT id, name, email FROM mailinglist ORDER BY created_at DESC');
            $mailrows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($mailrows) {
                foreach ($mailrows as $m) {
                    echo '<div data-email="' . htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') . '" data-id="' . $m['id'] . '" class="mail-item"><label><input type="checkbox" class="mail-recipient-checkbox"> Add to BCC: ' . htmlspecialchars($m['name']) . ' &lt;' . htmlspecialchars($m['email']) . '&gt;</label> <label><input type="checkbox" name="mail_ids[]" value="' . $m['id'] . '" aria-label="Delete ' . htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') . '"> Delete</label> <button type="button" class="edit-mail-button" data-id="' . $m['id'] . '">Edit</button><br/></div>';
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
        <form class="edit-section" id="mailing-add-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=addmail'; ?>">
            <h2>Mailing List</h2>
            <label for="mailing-add-name">Name</label><br/>
            <input class="form-text-input" type="text" name="mail_name" id="mailing-add-name" placeholder="Name"><br/>
            <label for="mailing-add-email">Email address</label><br/>
            <input class="form-text-input" type="email" name="mail_email" id="mailing-add-email" placeholder="Email address" required><br/>
            <button name="mailing_add" type="submit">Add Email</button>
            <?php if (isset($mailingMessage)) {
                echo '<span class="form-message">' . $mailingMessage . '</span><br/>';
            } ?>
        </form>
    </div>
    <!-- Live stream settings -->
    <div class="page" id="live-management-page">        
        <form class="edit-section" id="livestream-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=savelive'; ?>">
            <h2>Live Stream</h2>
            <label for="live_embed">Embed Code (paste iframe embed):</label><br/>
            <textarea class="form-text-input" id="live_embed" name="live_embed" rows="5" placeholder="&lt;iframe ...&gt;...&lt;/iframe&gt;"><?php echo htmlspecialchars($livestreamRow['embed_code'] ?? ''); ?></textarea><br/>
            <label for="live_on">Live On</label>
            <input type="checkbox" id="live_on" name="live_on" <?php if (!empty($livestreamRow['is_live'])) echo 'checked'; ?>><br/>
            <button name="set_livestream" type="submit">Save Live Settings</button>
            <?php if (isset($livestreamMessage)) { echo '<span class="form-message">' . $livestreamMessage . '</span><br/>'; } ?>
        </form>
    </div>
    <div class="page" id="submissions-management-page">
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
                    <label for="edit-sub-name">Name</label><br/><input type="text" name="name" id="edit-sub-name"><br/>
                    <label for="edit-sub-email">Email</label><br/><input type="email" name="email" id="edit-sub-email"><br/>
                    <label for="edit-sub-title">Title</label><br/><input type="text" name="title" id="edit-sub-title"><br/>
                    <label for="edit-sub-artist">Artist</label><br/><input type="text" name="artist" id="edit-sub-artist"><br/>
                    <label for="edit-sub-desc">Description</label><br/><textarea name="description" id="edit-sub-desc" rows="4" maxlength="1000"></textarea><br/>
                    <button type="submit">Save</button>
                </form>
            </div>
        </div>
    </div>
    <?php include 'php/functions/radio-loadepisodes.php'; ?>
    <?php include 'php/functions/radio-loadplaylist.php'; ?>
    <script>
        var videoFiles = [];
        $(document).ready(function() {
            $.ajax({
            url: 'php/functions/radio-loadvideos.php',
            method: 'POST',
            success: function(response) {
                videoFiles = response;
            }
            })
        });
    </script>
    <?php include 'php/functions/radio-loadlivestream.php'; ?>
    <?php include 'php/gas/gas-playlist.php' ?>
    <?php include 'php/gas/gas-episodes.php' ?>
    <?php include 'php/gas/gas-mixtapes.php' ?>
    <?php include 'php/gas/gas-interviews.php' ?>
    <?php include 'php/gas/gas-youtube.php' ?>
    <div class="page" id="catalog-management-page">
            <h2>Catalog</h2>
            <?php include 'php/structure/catalog.php'; ?>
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
   
    <script>
        var loggedIn = false;
        <?php if (isset($_SESSION['username'])) { echo 'loggedIn = true;'; } ?>
        var playlistFiles = <?php echo json_encode($playlistFiles); ?>;
        var mailingList = <?php echo json_encode($mailingList ?? []); ?>;
        var episodeFiles = <?php echo json_encode($episodeFiles); ?>;
        var videoFiles = <?php echo json_encode($videos) ?>;
        // Submissions edit modal builder
        function createsubmissioneditForm(subId, currentName, currentEmail, currentTitle, currentArtist, currentDescription) {
            $('#edit-submission-modal').html(
                '<div class="modal-content">'
                + '<span class="close-button" role="button" tabindex="0" aria-label="Close">&times;</span>'
                + '<h2>Edit Submission</h2>'
                + '<form enctype="multipart/form-data" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" class="edit-form" id="edit-sub-form-' + subId + '">' 
                + '<button type="button" class="cancel-submission-edit-button" data-id="' + subId + '">x</button>'
                + '<input type="hidden" name="edit_submission_id" value="' + subId + '">' 
                + '<label for="edit-sub-dynamic-name">Name</label><br/><input type="text" name="edit_sub_name" id="edit-sub-dynamic-name" value="' + (currentName || '') + '"><br/>'
                + '<label for="edit-sub-dynamic-email">Email</label><br/><input type="email" name="edit_sub_email" id="edit-sub-dynamic-email" value="' + (currentEmail || '') + '"><br/>'
                + '<label for="edit-sub-dynamic-title">Title</label><br/><input type="text" name="edit_sub_title" id="edit-sub-dynamic-title" value="' + (currentTitle || '') + '"><br/>'
                + '<label for="edit-sub-dynamic-artist">Artist</label><br/><input type="text" name="edit_sub_artist" id="edit-sub-dynamic-artist" value="' + (currentArtist || '') + '"><br/>'
                + '<label for="edit-sub-dynamic-desc">Description</label><br/><textarea name="edit_sub_description" id="edit-sub-dynamic-desc" rows="4" maxlength="1000">' + (currentDescription || '') + '</textarea><br/>'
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
                + '<span class="close-button" role="button" tabindex="0" aria-label="Close">&times;</span>'
                + '<h2>Edit Subscription</h2>'
                + '<form id="edit-subscription-form-inner" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']).'?a=editmail'; ?>">'
                + '<input type="hidden" name="edit_id" value="' + subId + '">' 
                + '<label for="edit_sub_name_inner">Name</label><br/>'
                + '<input class="form-text-input" type="text" name="new_mail_name" id="edit_sub_name_inner" value="' + (currentName || '') + '" placeholder="Name"><br/>'
                + '<label for="edit_sub_email_inner">Email address</label><br/>'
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
        var episodeArtDZ = new Dropzone('#episode-art-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'image/*' });
        var episodeDZ = new Dropzone('#episode-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'audio/*,video/mp4,video/quicktime' });
        var mixtapeArtDZ = new Dropzone('#mixtape-art-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'image/*' });
        var mixtapeDZ = new Dropzone('#mixtape-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'audio/*,video/mp4,video/quicktime' });
        var interviewArtDZ = new Dropzone('#interview-art-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'image/*' });
        var interviewDZ = new Dropzone('#interview-dropzone', { url: '/', autoProcessQueue: false, clickable: true, maxFiles: 1, acceptedFiles: 'audio/*,video/mp4,video/quicktime' });
        if (typeof setupSongArtCropperForDropzone === 'function') {
            setupSongArtCropperForDropzone(songArtDZ);
        }
        if (typeof setupEpisodeArtCropperForDropzone === 'function') {
            setupEpisodeArtCropperForDropzone(episodeArtDZ);
        }
        if (typeof setupMixtapeArtCropperForDropzone === 'function') {
            setupMixtapeArtCropperForDropzone(mixtapeArtDZ);
        }
        if (typeof setupInterviewArtCropperForDropzone === 'function') {
            setupInterviewArtCropperForDropzone(interviewArtDZ);
        }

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

       

    </script>

    <?php include 'php/gas/gas-mailing.php'; ?>
    <script src="js/gas-sortable.js"></script>
    <?php include 'php/gas/gas-nav.php'; ?>
    <script src="js/app-admin.js"></script>
    <?php include 'php/gas/gas-form-messages.php'; ?>
    <script>
        $('.modal').hide();
        setUpNav();
    </script>
</body>
</html>