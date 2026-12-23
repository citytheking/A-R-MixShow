<?php
require_once __DIR__ . '/admin-auth.php';
requireAdmin();
// Legacy upload handlers retain original filenames and are not safe to use.
// Reject only upload requests; other legacy administration remains available.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (
    isset($_POST['playlist_upload']) || isset($_FILES['episodes_upload']) ||
    (isset($_FILES['new_art']) && ($_FILES['new_art']['error'] ?? null) !== UPLOAD_ERR_NO_FILE)
)) {
    http_response_code(410);
    exit('Legacy media uploads are disabled. Use the current media manager.');
}
$playlistDir = 'songs/weeklyplaylist/';
$episodesDir = 'episodes/';
$playlistuploadmessage = '';
$episodeuploadmessage = '';
$playlisteditmessage = '';
$episodeeditmessage = '';
$allgood = true;
// Handle file upload
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['playlist_upload'])) {

    $songFile = $_FILES['songfile'];
    $originalName = basename($songFile['name']);
    $filename = time() . '_' . $originalName;
    $filepath = $playlistDir . $filename;
    $songName = $_POST['title'];
    $songArtist = $_POST['artist'];

    if(isset($_FILES['songart']) && $_FILES['songart']['error'] === UPLOAD_ERR_OK) {
        $artFile = $_FILES['songart'];
        $artOriginalName = basename($artFile['name']);
        $artFilename = time() . '_art_' . $artOriginalName;
        $artpath = $playlistDir . $artFilename;
    
        if (move_uploaded_file($artFile['tmp_name'], $artpath)) {
            // Art uploaded successfully
        } else {
            // Art upload failed
            $playlistuploadmessage = 'Error uploading cover art. Please try again.';
            $artpath = null; // Set art path to null if upload fails
        }
    } else {
        $artpath = 'images/profilepictures/default.jpeg'; // No art uploaded, set to default
    }

    if (!is_dir($playlistDir)) mkdir($playlistDir, 0755, true);

    if (move_uploaded_file($songFile['tmp_name'], $filepath)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO playlist (title, artist, picturepath, songpath, postid) VALUES (?, ?, ?, ?, ?)');
            $newpostid = uniqid().random_int(1,999999);
            if (!$stmt->execute([$songName, $songArtist, $artpath, $filepath, $newpostid])) {
                throw new Exception('Failed to insert playlist row');
            }
            $thisIDstmt = $pdo->prepare('SELECT id FROM playlist WHERE postid = ?');
            $thisIDstmt->execute([$newpostid]);
            $thisID = $thisIDstmt->fetchColumn();
            $addPosition = $pdo->prepare('UPDATE playlist SET position = ? WHERE postid = ?');
            if (!$addPosition->execute([$thisID, $thisID])) {
                throw new Exception('Failed to update position');
            }
            $poststmt = $pdo->prepare('INSERT INTO posts (user, caption ,type, datapath, postid, replyto) VALUES (?, ?, ?, ?, ?, ?)');
            if (!$poststmt->execute(['gas', 'Playlist Song', 'playlist', $filepath, $newpostid, 'none'])) {
                throw new Exception('Failed to insert post row');
            }
            $pdo->commit();
            $playlistuploadmessage = 'File uploaded successfully!';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (file_exists($filepath)) unlink($filepath);
            if (isset($artpath) && $artpath && $artpath !== 'images/profilepictures/default.jpeg' && file_exists($artpath)) unlink($artpath);
            $playlistuploadmessage = 'Upload failed: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['episodes_upload'])) {
    $episodeFile = $_FILES['episodes_upload'];
    $originalName = basename($episodeFile['name']);
    $episodeArtFile = isset($_FILES['episode_art']) ? $_FILES['episode_art'] : null;
    $filename = time() . '_' . $originalName;
    $filepath = $episodesDir . $filename;
    $artpath = $episodesDir . 'art_' . $filename; // Default art path if no art uploaded
    $episodeTitle = " ";
    $episodeDescription = " ";
    // Validate title and description
    if (strlen(trim($_POST['title'])) > 0 && strlen(trim($_POST['title'])) <= 255){
        $episodeTitle = trim($_POST['title']);
    }else{
        $episodeuploadmessage = "Title must be between 1 and 255 characters.";
        $episodeuploadMessage = $episodeuploadmessage;
        $allgood = false;
    }
    if (strlen(trim($_POST['description'])) > 0 && strlen(trim($_POST['description'])) <= 1000){
        $episodeDescription = trim($_POST['description']);
    }else{
        $episodeuploadmessage = "Description must be between 1 and 1000 characters.";
        $episodeuploadMessage = $episodeuploadmessage;
        $allgood = false;
    }

    // Validate file size (max 500 MB)
    /*$maxBytes = 500 * 1024 * 1024;
    if ($episodeFile['size'] > $maxBytes) {
        $episodeuploadmessage = 'File is too large. Maximum allowed size is 500 MB.';
        $episodeuploadMessage = $episodeuploadmessage;
        $allgood = false;
    }*/

    // Validate extension/type (allow common audio and mp4/mov video)
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['mp3','m4a','wav','mp4','mov','aac','ogg'];
    if (!in_array($ext, $allowed)) {
        $episodeuploadmessage = 'Invalid file type. Allowed: audio files and MP4/MOV videos.';
        $episodeuploadMessage = $episodeuploadmessage;
        $allgood = false;
    }
    if($allgood === true){
        if (!is_dir($episodesDir)) mkdir($episodesDir, 0755, true);

        if (move_uploaded_file($episodeFile['tmp_name'], $filepath)) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO episodes (title, description, filepath, cover_art, postid) VALUES (?, ?, ?, ?, ?)');
                $newpostid = uniqid().random_int(1,999999);
                if (!isset($episodeArtFile) || empty($episodeArtFile['name'])) {
                    $coverArtPath = 'images/profilepictures/default.jpeg'; // Use default if no art uploaded
                } else {
                    $artOriginalName = basename($episodeArtFile['name']);
                    $artFilename = time() . '_art_' . $artOriginalName;
                    $artpath = $episodesDir . $artFilename;
                    $coverArtPath = $artpath;
                    if (!move_uploaded_file($episodeArtFile['tmp_name'], $artpath)) {
                        throw new Exception('Failed to upload episode art');
                    }
                }
                if (!$stmt->execute([$_POST['title'], $_POST['description'], $filepath, $coverArtPath, $newpostid])) {
                    throw new Exception('Failed to insert episode row');
                }
                $thisIDstmt = $pdo->prepare('SELECT id FROM episodes WHERE postid = ?');
                $thisIDstmt->execute([$newpostid]);
                $thisID = $thisIDstmt->fetchColumn();
                $addPosition = $pdo->prepare('UPDATE episodes SET position = ? WHERE id = ?');
                if (!$addPosition->execute([$thisID, $thisID])) {
                    throw new Exception('Failed to update episode position');
                }
                $poststmt = $pdo->prepare('INSERT INTO posts (user, caption ,type, datapath, postid, replyto) VALUES (?, ?, ?, ?, ?, ?)');
                if (!$poststmt->execute(['gas', 'Episode', 'episodes', $filepath, $newpostid, 'none'])) {
                    throw new Exception('Failed to insert post row');
                }
                $pdo->commit();
                $episodeuploadmessage = 'File uploaded successfully!';
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if (file_exists($filepath)) unlink($filepath);
                if (isset($coverArtPath) && $coverArtPath && $coverArtPath !== 'images/profilepictures/default.jpeg' && file_exists($coverArtPath)) unlink($coverArtPath);
                $episodeuploadmessage = 'Upload failed: ' . $e->getMessage();
            }
        } else {
            $episodeuploadmessage = "Sorry, there was an error uploading your file.";
        }
    }
}
// Handle file deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deletesongs'])) {
    foreach($_POST['song_ids'] as $id) {
        $stmt = $pdo->prepare('SELECT songpath, postid FROM playlist WHERE postid = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && unlink($row['songpath']) && (!empty($row['picturepath']) && $row['picturepath'] !== 'images/profilepictures/default.jpeg' ? unlink($row['picturepath']) : true)) {
            $pdo->prepare('DELETE FROM playlist WHERE postid = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM posts WHERE postid = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM favorites WHERE postid = ?')->execute([$id]);
            $playlisteditmessage = 'Song(s) deleted successfully!';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteepisodes'])) {
    foreach ($_POST['episode_ids'] as $id) {
        $stmt = $pdo->prepare('SELECT filepath FROM episodes WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && unlink($row['filepath'])) {
            if (!empty($row['cover_art']) && $row['cover_art'] !== 'images/profilepictures/default.jpeg') {
                unlink($row['cover_art']);
            }
            $pdo->prepare('DELETE FROM episodes WHERE id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM posts WHERE postid = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM favorites WHERE postid = ?')->execute([$id]);
        }
    }
    $episodeeditmessage = 'Selected episodes deleted successfully!';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['catalogsongs'])) {
    foreach($_POST['song_ids'] as $id) {
        $stmt = $pdo->prepare('UPDATE playlist SET cataloged = 1 WHERE postid = ?');
        if ($stmt->execute([$id])) {
            $playlisteditmessage = 'Song(s) cataloged successfully!';
        } else {
            $playlisteditmessage = 'Failed to catalog song(s). Please try again.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['catalogepisodes']) && !empty($_POST['episode_ids']) && is_array($_POST['episode_ids'])) {
    foreach($_POST['episode_ids'] as $id) {
        $stmt = $pdo->prepare('UPDATE episodes SET cataloged = 1 WHERE id = ?');
        if ($stmt->execute([$id])) {
            $episodeeditmessage = 'Episode(s) cataloged successfully!';
        } else {
            $episodeeditmessage = 'Failed to catalog episode(s). Please try again.';
        }
    }
}

// Handle edits

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_song'])) {
    $id = $_POST['edit_id'];
    if (isset($_POST['new_title'])) {
        $stmt = $pdo->prepare('UPDATE playlist SET title = ? WHERE id = ?');
        $newTitle = trim($_POST['new_title']);
        //$titlecheck = $titleValidator->check($newTitle);
        if(strlen($newTitle) > 0 && strlen($newTitle) <= 255) { 
            if ($stmt->execute([$newTitle, $id])) {
                $playlisteditmessage = 'Song details updated successfully!';
            } else {
                $playlisteditmessage = 'Failed to update song details. Please try again.';
            }
        } else {
            $playlisteditmessage = "Title must be between 1 and 255 characters.";
        }
    }
    if (isset($_POST['new_artist'])) {
        $newArtist = trim($_POST['new_artist']);
        //$artistcheck = $artistValidator->check($newArtist);
        if(strlen($newArtist) > 0 && strlen($newArtist) <= 255) {
            $stmt = $pdo->prepare('UPDATE playlist SET artist = ? WHERE id = ?');
            if ($stmt->execute([$newArtist, $id])) {
                $playlisteditmessage = 'Song details updated successfully!';
            } else {
                $playlisteditmessage = 'Failed to update song details. Please try again.';
            }
        } else {
            $playlisteditmessage = "Artist must be between 1 and 255 characters.";
        }
    }    

    if (isset($_FILES['new_art']) && $_FILES['new_art']['error'] === UPLOAD_ERR_OK) {
        $artFile = $_FILES['new_art'];
        $artOriginalName = basename($artFile['name']);
        $artFilename = time() . '_art_' . $artOriginalName;
        $artpath = $playlistDir . $artFilename;

        if (move_uploaded_file($artFile['tmp_name'], $artpath)) {
            $stmt = $pdo->prepare('UPDATE playlist SET picturepath = ? WHERE id = ?');
            if ($stmt->execute([$artpath, $id])) {
                $playlisteditmessage = 'Cover art updated successfully!';
            } else {
                $playlisteditmessage = 'Failed to update cover art in database. Please try again.';
            }
        } else {
            $playlisteditmessage = 'Failed to upload new cover art. Please try again.';
        }
    }

}elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_episode'])) {
    $id = $_POST['edit_id'];
    $newTitle = trim($_POST['new_episode_title']);
    $newDescription = trim($_POST['new_episode_description']);
    $stmt = $pdo->prepare('UPDATE episodes SET title = ?, description = ? WHERE id = ?');
    if ($stmt->execute([$newTitle, $newDescription, $id])) {
        $episodeeditmessage = 'Episode details updated successfully!';
    } else {
        $episodeeditmessage = 'Failed to update episode details. Please try again.';
    }

// Edit submission entry
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_submission'])) {
    $id = isset($_POST['edit_submission_id']) ? (int)$_POST['edit_submission_id'] : 0;
    $name = isset($_POST['edit_sub_name']) ? trim($_POST['edit_sub_name']) : '';
    $email = isset($_POST['edit_sub_email']) ? trim($_POST['edit_sub_email']) : '';
    $title = isset($_POST['edit_sub_title']) ? trim($_POST['edit_sub_title']) : '';
    $artist = isset($_POST['edit_sub_artist']) ? trim($_POST['edit_sub_artist']) : '';
    $description = isset($_POST['edit_sub_description']) ? trim($_POST['edit_sub_description']) : '';

    $submissionEditMessage = '';
    $valid = true;

    if ($id <= 0) {
        $submissionEditMessage = 'Invalid submission id.';
        $valid = false;
    }
    if (strlen($name) > 255) {
        $submissionEditMessage = 'Name must be 255 characters or fewer.';
        $valid = false;
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $submissionEditMessage = 'Invalid email address.';
        $valid = false;
    }
    if (strlen($title) < 1 || strlen($title) > 255) {
        $submissionEditMessage = 'Title must be between 1 and 255 characters.';
        $valid = false;
    }
    if (strlen($artist) < 1 || strlen($artist) > 255) {
        $submissionEditMessage = 'Artist must be between 1 and 255 characters.';
        $valid = false;
    }
    if (strlen($description) > 1000) {
        $submissionEditMessage = 'Description must be 1000 characters or fewer.';
        $valid = false;
    }

    if ($valid) {
        $stmt = $pdo->prepare('UPDATE submissions SET name = ?, email = ?, title = ?, artist = ?, description = ? WHERE id = ?');
        if ($stmt->execute([$name, $email, $title, $artist, $description, $id])) {
            $submissionEditMessage = 'Submission updated successfully.';
        } else {
            $submissionEditMessage = 'Failed to update submission. Please try again.';
        }
    }
    // expose message to the page
    $submissioneditmessage = $submissionEditMessage;
}

// Handle file reorder
/*
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['playlist_reorder'])) {
    $order = $_POST['song_order'];
    $ids = explode(',', $order);
    foreach ($ids as $position => $id) {
        $stmt = $pdo->prepare('UPDATE playlist SET position = ? WHERE id = ?');
        $stmt->execute([$position, $id]);
    }
    $playlistreorderMessage = 'Playlist order updated successfully!';
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['episodes_reorder'])) {
    $order = $_POST['episode_order'];
    $ids = explode(',', $order);
    foreach ($ids as $position => $id) {
        $stmt = $pdo->prepare('UPDATE episodes SET position = ? WHERE id = ?');
        $stmt->execute([$position, $id]);
    }
    $episodereorderMessage = 'Episodes order updated successfully!';
}
*/
// Handle file rename
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rename_id'])) {
    $id = (int)$_POST['rename_id'];
    $newName = basename($_POST['new_name']);
    $stmt = $pdo->prepare('SELECT filepath FROM files WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $newPath = $uploadDir . $newName;
        if (rename($row['filepath'], $newPath)) {
            $pdo->prepare('UPDATE files SET filename = ?, filepath = ? WHERE id = ?')
                ->execute([$newName, $newPath, $id]);
            $_SESSION['message'] = 'File renamed successfully!';
        }
    }
}

// Helper: Extract YouTube ID from URL or return as-is if already an ID
function extractYouTubeId($input) {
    // If already 11-char ID
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $input)) return $input;
    // Try to extract from URL
    if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:.*v=|v/|embed/|shorts/|user/\S+/\S+/|user/\S+|c/\S+/\S+/|c/\S+|channel/\S+/\S+/|channel/\S+|watch\?v=|watch\?.+&v=))([a-zA-Z0-9_-]{11})~', $input, $matches)) {
        return $matches[1];
    }
    return '';
}

// --- YOUTUBE VIDEO MANAGEMENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['video_upload'])) {
    $title = trim($_POST['youtube_title']);
    $artist = trim($_POST['youtube_artist']);
    $youtube_id_raw = trim($_POST['youtube_id']);
    $youtube_id = extractYouTubeId($youtube_id_raw);
    if (strlen($title) < 1 || strlen($title) > 255) {
        $videouploadMessage = 'Title must be between 1 and 255 characters.';
    } elseif (strlen($artist) < 1 || strlen($artist) > 255) {
        $videouploadMessage = 'Artist must be between 1 and 255 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_-]{11}$/', $youtube_id)) {
        $videouploadMessage = 'Invalid YouTube video ID or URL.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO videos (title, artist, youtube_id, postid) VALUES (?, ?, ?, ?)');
            $newpostid = uniqid().random_int(1,999999);
            if (!$stmt->execute([$title, $artist, $youtube_id, $newpostid])) {
                throw new Exception('Failed to insert video row');
            }
            $thisIDstmt = $pdo->prepare('SELECT id FROM videos WHERE postid = ?');
            $thisIDstmt->execute([$newpostid]);
            $thisID = $thisIDstmt->fetchColumn();
            $addPosition = $pdo->prepare('UPDATE videos SET position = ? WHERE id = ?');
            if (!$addPosition->execute([$thisID, $thisID])) {
                throw new Exception('Failed to update video position');
            }
            $poststmt = $pdo->prepare('INSERT INTO posts (user, caption ,type, datapath, postid, replyto) VALUES (?, ?, ?, ?, ?, ?)');
            if (!$poststmt->execute(['gas', 'Youtube Video', 'youtube', $youtube_id, $newpostid, 'none'])) {
                throw new Exception('Failed to insert post row');
            }
            $pdo->commit();
            $videouploadMessage = 'YouTube video added successfully!';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $videouploadMessage = 'Upload failed: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deletevideos'])) {
    foreach($_POST['video_ids'] as $id) {
        $pdo->prepare('DELETE FROM videos WHERE postid = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM posts WHERE postid = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM favorites WHERE postid = ?')->execute([$id]);
        $videoreorderMessage = 'Video(s) deleted successfully!';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['catalogvideos'])) {
    foreach($_POST['video_ids'] as $id) {
        $stmt = $pdo->prepare('UPDATE videos SET cataloged = 1 WHERE postid = ?');
        if ($stmt->execute([$id])) {
            $videoreorderMessage = 'Video(s) cataloged successfully!';
        } else {
            $videoreorderMessage = 'Failed to catalog video(s). Please try again.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_video'])) {
    $id = $_POST['edit_id'];
    $newTitle = isset($_POST['new_video_title']) ? trim($_POST['new_video_title']) : null;
    $newArtist = isset($_POST['new_video_artist']) ? trim($_POST['new_video_artist']) : null;
    $newYoutubeIdRaw = isset($_POST['new_youtube_id']) ? trim($_POST['new_youtube_id']) : null;
    $newYoutubeId = $newYoutubeIdRaw ? extractYouTubeId($newYoutubeIdRaw) : null;
    if ($newTitle && (strlen($newTitle) < 1 || strlen($newTitle) > 255)) {
        $videoeditMessage = 'Title must be between 1 and 255 characters.';
    } elseif ($newArtist && (strlen($newArtist) < 1 || strlen($newArtist) > 255)) {
        $videoeditMessage = 'Artist must be between 1 and 255 characters.';
    } elseif ($newYoutubeId && !preg_match('/^[a-zA-Z0-9_-]{11}$/', $newYoutubeId)) {
        $videoeditMessage = 'Invalid YouTube video ID or URL.';
    } else {
        $fields = [];
        $params = [];
        if ($newTitle) { $fields[] = 'title = ?'; $params[] = $newTitle; }
        if ($newArtist) { $fields[] = 'artist = ?'; $params[] = $newArtist; }
        if ($newYoutubeId) { $fields[] = 'youtube_id = ?'; $params[] = $newYoutubeId; }
        if ($fields) {
            $params[] = $id;
            $stmt = $pdo->prepare('UPDATE videos SET ' . implode(', ', $fields) . ' WHERE id = ?');
            if ($stmt->execute($params)) {
                $videoeditMessage = 'Video details updated successfully!';
            } else {
                $videoeditMessage = 'Failed to update video details. Please try again.';
            }
        }
    }
}

// Reorder videos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['video_order'])) {
    $order = json_decode($_POST['video_order'], true);
    if (is_array($order)) {
        foreach ($order as $videoInfo) {
            $stmt = $pdo->prepare('UPDATE videos SET position = ? WHERE id = ?');
            $stmt->execute([$videoInfo['position'], $videoInfo['id']]);
        }
        $videoreorderMessage = 'Videos order updated successfully!';
    }
}

// --- MAILING LIST MANAGEMENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mailing_add'])) {
    $name = isset($_POST['mail_name']) ? trim($_POST['mail_name']) : '';
    $email = isset($_POST['mail_email']) ? trim($_POST['mail_email']) : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mailingMessage = 'Invalid email address.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO mailinglist (name, email) VALUES (?, ?)');
            if ($stmt->execute([$name, $email])) {
                $mailingMessage = 'Email added to mailing list.';
            } else {
                $mailingMessage = 'Failed to add email.';
            }
        } catch (Exception $e) {
            $mailingMessage = 'Failed to add email: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deletemailing'])) {
    if (!empty($_POST['mail_ids']) && is_array($_POST['mail_ids'])) {
        foreach ($_POST['mail_ids'] as $id) {
            $stmt = $pdo->prepare('DELETE FROM mailinglist WHERE id = ?');
            $stmt->execute([$id]);
        }
        $mailingEditMessage = 'Selected emails deleted.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_mail'])) {
    $id = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
    $newName = isset($_POST['new_mail_name']) ? trim($_POST['new_mail_name']) : '';
    $newEmail = isset($_POST['new_mail_email']) ? trim($_POST['new_mail_email']) : '';

    // Server-side validation for subscription edits
    if ($id <= 0) {
        $mailingEditMessage = 'Invalid mailing list entry.';
    } elseif ($newName !== '' && strlen($newName) > 255) {
        $mailingEditMessage = 'Name must be 255 characters or fewer.';
    } elseif ($newEmail === '') {
        $mailingEditMessage = 'Email is required.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $mailingEditMessage = 'Invalid email address.';
    } else {
        $fields = [];
        $params = [];
        $fields[] = 'name = ?'; $params[] = $newName;
        $fields[] = 'email = ?'; $params[] = $newEmail;
        $params[] = $id;
        $stmt = $pdo->prepare('UPDATE mailinglist SET ' . implode(', ', $fields) . ' WHERE id = ?');
        if ($stmt->execute($params)) {
            $mailingEditMessage = 'Mailing list entry updated.';
        } else {
            $mailingEditMessage = 'Failed to update mailing list entry.';
        }
    }
}

// Get all files for display
$playlistFiles = $pdo->query('SELECT * FROM playlist ORDER BY position ASC')->fetchAll(PDO::FETCH_ASSOC);
$episodeFiles = $pdo->query('SELECT * FROM episodes ORDER BY position ASC')->fetchAll(PDO::FETCH_ASSOC);
// Load mailing list for admin display
$mailingList = $pdo->query('SELECT * FROM mailinglist ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

// --- LIVESTREAM SETTINGS HANDLING ---
// Save livestream embed code and live flag from admin form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_livestream'])) {
    $embed = isset($_POST['live_embed']) ? trim($_POST['live_embed']) : '';
    $is_on = isset($_POST['live_on']) ? 1 : 0;
    // Check for existing row
    $existing = $pdo->query('SELECT id FROM livestream LIMIT 1')->fetchColumn();
    if ($existing) {
        $stmt = $pdo->prepare('UPDATE livestream SET embed_code = ?, is_live = ? WHERE id = ?');
        $stmt->execute([$embed, $is_on, $existing]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO livestream (embed_code, is_live) VALUES (?, ?)');
        $stmt->execute([$embed, $is_on]);
    }
    $livestreamMessage = 'Livestream settings saved.';
}

// Load current livestream settings for admin display
$livestreamRow = $pdo->query('SELECT * FROM livestream ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

if ($livestreamRow) {
    $currentEmbed = $livestreamRow['embed_code'];
    $currentLiveFlag = $livestreamRow['is_live'];
} else {
    $currentEmbed = '';
    $currentLiveFlag = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_livestream'])) {
    $pdo->exec('DELETE FROM livestream');
    $livestreamMessage = 'Livestream settings deleted.';
    $currentEmbed = '';
    $currentLiveFlag = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_livestream'])) {
    $pdo->exec('UPDATE livestream SET embed_code = "", is_live = 0');
    $livestreamMessage = 'Livestream settings reset.';
    $currentEmbed = '';
    $currentLiveFlag = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_all_livestream'])) {
    $pdo->exec('DELETE FROM livestream');
    $livestreamMessage = 'All livestream settings reset.';
    $currentEmbed = '';
    $currentLiveFlag = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_livestream_flag'])) {
    $pdo->exec('UPDATE livestream SET is_live = 0');
    $livestreamMessage = 'Livestream flag reset.';
    $currentLiveFlag = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_livestream_embed'])) {
    $pdo->exec('UPDATE livestream SET embed_code = ""');
    $livestreamMessage = 'Livestream embed code reset.';
    $currentEmbed = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $userId = isset($_POST['edit_user_id']) ? (int)$_POST['edit_user_id'] : 0;
    $newUsername = isset($_POST['new_username']) ? trim($_POST['new_username']) : '';
    $newEmail = isset($_POST['new_email']) ? trim($_POST['new_email']) : '';
    $newZipcode = isset($_POST['new_zipcode']) ? trim($_POST['new_zipcode']) : '';
    $newLocation = isset($_POST['new_location']) ? trim($_POST['new_location']) : '';
    $newAdminStatus = isset($_POST['new_admin_status']) ? (int)$_POST['new_admin_status'] : 0;

    if ($userId <= 0) {
        $userEditMessage = 'Invalid user ID.';
    } elseif (strlen($newUsername) < 1 || strlen($newUsername) > 255) {
        $userEditMessage = 'Username must be between 1 and 255 characters.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $userEditMessage = 'Invalid email address.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET username = ?, email = ?, zipcode = ?, location = ?, admin = ? WHERE id = ?');
        if ($stmt->execute([$newUsername, $newEmail, $newZipcode, $newLocation, $newAdminStatus, $userId])) {
            $userEditMessage = 'User details updated successfully.';
        } else {
            $userEditMessage = 'Failed to update user details. Please try again.';
        }
    }
}

?>