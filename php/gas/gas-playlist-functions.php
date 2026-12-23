<?php
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/../functions/media-upload-types.php';
// gas-playlist-functions.php
// Handles AJAX/form actions for playlist management: upload (existing), edit, delete, catalog.

ini_set('display_errors', 0);
error_reporting(E_ALL);

function respond($html){
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

require_once __DIR__ . '/../config/env.php';

try {
    $pdo = appPdo([
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    respond('<div class="form-message">Server DB error.</div>');
}

function safe($s){ return trim((string)$s); }
function makeDir($d){ if(!is_dir($d)) @mkdir($d, 0755, true); }
$finfo = new finfo(FILEINFO_MIME_TYPE);

// Helper to render a simple message
function message($txt){
    return '<div class="form-message">' . htmlspecialchars($txt) . '</div>';
}

// --- EDIT SONG ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['edit_song']) || isset($_POST['submit_edit']))) {
    $errors = [];
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $title = safe($_POST['new_song_title'] ?? $_POST['new_name'] ?? '');
    $artist = safe($_POST['new_song_artist'] ?? '');

    if ($edit_id <= 0) $errors[] = 'Invalid song id.';
    if ($title === '') $errors[] = 'Title is required.';
    if (strlen($title) > 255) $errors[] = 'Title must be 255 chars or fewer.';
    if (strlen($artist) > 255) $errors[] = 'Artist name too long (max 255 chars).';

    $artFile = $_FILES['new_song_art'] ?? $_FILES['new_art'] ?? null;
    $newArtPath = null;

    if ($artFile && $artFile['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($artFile['error'] !== UPLOAD_ERR_OK) $errors[] = 'Artwork upload error.';
        if ($artFile['size'] > 2 * 1024 * 1024) $errors[] = 'Artwork too large (max 2MB).';
        $m = $finfo->file($artFile['tmp_name']);
        $allowedArt = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($m, $allowedArt)) $errors[] = 'Invalid artwork file type.';
    }

    $songFile = $_FILES['new_song_file'] ?? $_FILES['new_file'] ?? null;
    if ($songFile && $songFile['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($songFile['error'] !== UPLOAD_ERR_OK) $errors[] = 'Song upload error.';
        if ($songFile['size'] > 500 * 1024 *1024) $errors[] = 'Song file too large (max 500MB).';
        $m2 = $finfo->file($songFile['tmp_name']);
        $allowedSongMimes = ['audio/mpeg','audio/mp3','audio/wav','audio/x-wav','audio/x-m4a','audio/mp4','video/mp4','video/quicktime','audio/ogg','video/ogg'];
        if (!in_array($m2, $allowedSongMimes)) $errors[] = 'Invalid song file type.';
    }

    if (!empty($errors)) {
        $out = '<div class="form-message">';
        foreach ($errors as $e) $out .= htmlspecialchars($e) . '<br/>';
        $out .= '</div>';
        respond($out);
    }

    // perform update
    try {
        $pdo->beginTransaction();

        // handle art file move
        if ($artFile && $artFile['error'] === UPLOAD_ERR_OK) {
            $artBase = __DIR__ . '/../uploads/playlist/artwork/';
            makeDir($artBase);
            $aext = gasUploadExtension($m);
            $artFilename = time() . '_editart_' . bin2hex(random_bytes(6)) . ($aext ? '.' . $aext : '');
            $artTarget = $artBase . $artFilename;
            if (!move_uploaded_file($artFile['tmp_name'], $artTarget)) {
                $pdo->rollBack();
                respond(message('Failed to save artwork file.'));
            }
            $newArtPath = 'php/uploads/playlist/artwork/' . $artFilename;

            // remove old picture if present
            $stmt = $pdo->prepare('SELECT picturepath FROM playlist WHERE id = :id');
            $stmt->execute([':id' => $edit_id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['picturepath']) && $row['picturepath'] !== 'images/logo.png') {
                $old = __DIR__ . '/../../' . ltrim(str_replace('php/','', $row['picturepath']), '/');
                // best-effort unlink (path may vary); skip strict checking
                @unlink($old);
            }
            $upd = $pdo->prepare('UPDATE playlist SET picturepath = :picturepath WHERE id = :id');
            $upd->execute([':picturepath' => $newArtPath, ':id' => $edit_id]);
        }
        // handle song file move
        if( $songFile && $songFile['error'] === UPLOAD_ERR_OK) {
            $uploadBase = __DIR__ . '/../uploads/playlist/';
            makeDir($uploadBase);
            $ext = gasUploadExtension($m2);
            $songFilename = time() . '_edit_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
            $songTarget = $uploadBase . $songFilename;
            if (!move_uploaded_file($songFile['tmp_name'], $songTarget)) {
                $pdo->rollBack();
                respond(message('Failed to save song file.'));
            }
            $newSongPath = 'php/uploads/playlist/' . $songFilename;
            // remove old song file if present
            $stmt2 = $pdo->prepare('SELECT songpath FROM playlist WHERE id = :id');
            $stmt2->execute([':id' => $edit_id]);
            $row2 = $stmt2->fetch();
            if ($row2 && !empty($row2['songpath'])) {
                $oldSong = __DIR__ . '/../../' . ltrim(str_replace('php/','', $row2['songpath']), '/');
                @unlink($oldSong);
            }
            $upd2 = $pdo->prepare('UPDATE playlist SET songpath = :songpath WHERE id = :id');
            $upd2->execute([':songpath' => $newSongPath, ':id' => $edit_id]);
        }

        // update title/artist
        $upd2 = $pdo->prepare('UPDATE playlist SET title = :title, artist = :artist WHERE id = :id');
        $upd2->execute([':title' => $title, ':artist' => $artist, ':id' => $edit_id]);

        $pdo->commit();
        respond(message('Song updated successfully.'));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        respond(message('Server error while updating song.'));
    }
}

// --- DELETE SONGS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deletesongs'])) {
    $ids = $_POST['song_ids'] ?? $_POST['song_ids[]'] ?? [];
    if (!is_array($ids)) $ids = [$ids];
    $clean = array_filter(array_map('intval', $ids), function($v){ return $v>0; });
    if (empty($clean)) respond(message('No songs selected for deletion.'));
    try {
        $pdo->beginTransaction();
        $sel = $pdo->prepare('SELECT picturepath, songpath FROM playlist WHERE id = :id');
        $del = $pdo->prepare('DELETE FROM playlist WHERE id = :id');
        foreach ($clean as $id) {
            $sel->execute([':id' => $id]);
            $row = $sel->fetch();
            if ($row) {
                // attempt unlink of files (best-effort)
                if (!empty($row['filepath'])) {
                    $fpath = __DIR__ . '/../' . ltrim($row['filepath'], '/');
                    @unlink($fpath);
                }
                if (!empty($row['cover_art']) && $row['cover_art'] !== 'images/logo.png') {
                    $pp = __DIR__ . '/../' . ltrim($row['cover_art'], '/');
                    @unlink($pp);
                }
            }
            $del->execute([':id' => $id]);
        }
        $pdo->commit();
        respond(message('Selected songs deleted.'));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        respond(message('Server error while deleting songs.'));
    }
}

// --- CATALOG SONGS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['catalogsongs'])) {
    $ids = $_POST['song_ids'] ?? [];
    if (!is_array($ids)) $ids = [$ids];
    $clean = array_filter(array_map('intval', $ids), function($v){ return $v>0; });
    if (empty($clean)) respond(message('No songs selected for cataloging.'));
    try {
        $pdo->beginTransaction();

        // next positions in playlist
        $stmtp = $pdo->query('SELECT COALESCE(MAX(position),0)+1 AS nextpos FROM playlist');
        $nextPos = (int)$stmtp->fetchColumn();

        $sel = $pdo->prepare('SELECT title, artist, picturepath, songpath FROM playlist WHERE id = :id');
        $ins = $pdo->prepare('INSERT INTO playlist (title, artist, picturepath, songpath, created_at, position, postid) VALUES (:title, :artist, :picturepath, :songpath, NOW(), :pos, :postid)');

        foreach ($clean as $id) {
            $sel->execute([':id' => $id]);
            $row = $sel->fetch();
            if (!$row) continue;
            $postid = uniqid('pl_', true);
            $ins->execute([
                ':title' => $row['title'],
                ':artist' => $row['artist'], 
                ':picturepath' => $row['picturepath'] ?? null,
                ':songpath' => $row['songpath'] ?? null,
                ':pos' => $nextPos++,
                ':postid' => $postid
            ]);
        }
        $pdo->commit();
        respond(message('Selected songs cataloged to playlist.'));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        respond(message('Server error while cataloging songs.'));
    }
}

// --- FALLBACK: existing upload handler (kept compatible with earlier playlist-functions.php) ---
$title = safe($_POST['title'] ?? '');
$artist = safe($_POST['artist'] ?? '');
$errors = [];

if ($title === '') $errors[] = 'Title is required.';
if (strlen($title) > 255) $errors[] = 'Title must be 255 chars or fewer.';
if ($artist === '') $errors[] = 'Artist is required.';
if (strlen($artist) > 255) $errors[] = 'Artist must be 255 chars or fewer.';

$episodeFile = $_FILES['songfile'] ?? null;
$artFile = $_FILES['songart'] ?? null;

if (!$episodeFile || $episodeFile['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Song file is required.';
} else {
    if ($episodeFile['error'] !== UPLOAD_ERR_OK) $errors[] = 'Song upload error.';
    if ($episodeFile['size'] > 500 * 1024 * 1024) $errors[] = 'Song file too large (max 500MB).';
    $m = $finfo->file($episodeFile['tmp_name']);
    $allowedEpisodeMimes = ['audio/mpeg','audio/mp3','audio/wav','audio/x-wav','audio/x-m4a','audio/mp4','video/mp4','video/quicktime','audio/ogg','video/ogg'];
    if (!in_array($m, $allowedEpisodeMimes)) $errors[] = 'Invalid song file type.';
}

if ($artFile && $artFile['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($artFile['error'] !== UPLOAD_ERR_OK) $errors[] = 'Artwork upload error.';
    if ($artFile['size'] > 2 * 1024 * 1024) $errors[] = 'Artwork too large (max 2MB).';
    $m2 = $finfo->file($artFile['tmp_name']);
    $allowedArt = ['image/jpeg','image/png','image/gif','image/webp'];
    if (!in_array($m2, $allowedArt)) $errors[] = 'Invalid artwork file type.';
}

if (!empty($errors)) {
    $out = '<div class="form-message">';
    foreach ($errors as $e) $out .= htmlspecialchars($e) . '<br/>';
    $out .= '</div>';
    $out .= '<form class="edit-section" id="song-upload-form" method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '?a=uploadsong" enctype="multipart/form-data">
        <h2>Songs</h2>
        <input class="form-text-input" type="text" name="title" placeholder="Song Title" value="' . htmlspecialchars($title) . '" required><br/>
        <input class="form-text-input" type="text" name="artist" placeholder="Song Artist" value="' . htmlspecialchars($artist) . '" required><br/>
        Song File: <br/><div id="song-dropzone" class="dropzone"></div>
        Song Art: <br/><div id="song-art-dropzone" class="dropzone"></div>
        <button name="song_upload" type="submit">Upload Song</button>
    </form>';
    respond($out);
}

// move files & insert record
$uploadBase = __DIR__ . '/../uploads/playlist/';
$artBase = __DIR__ . '/../uploads/playlist/artwork/';
makeDir($uploadBase);
makeDir($artBase);

$ext = gasUploadExtension($m);
$epFilename = time() . '_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
$epTarget = $uploadBase . $epFilename;
if (!move_uploaded_file($episodeFile['tmp_name'], $epTarget)) {
    respond(message('Failed to save song file.'));
}

$artPath = null;
if ($artFile && $artFile['error'] !== UPLOAD_ERR_NO_FILE) {
    $aext = gasUploadExtension($m2);
    $artFilename = time() . '_art_' . bin2hex(random_bytes(6)) . ($aext ? '.' . $aext : '');
    $artTarget = $artBase . $artFilename;
    if (!move_uploaded_file($artFile['tmp_name'], $artTarget)) {
        @unlink($epTarget);
        respond(message('Failed to save artwork file.'));
    }
    $artPath = 'php/uploads/playlist/artwork/' . $artFilename;
}
if ($artPath === null) {
    // If no artwork provided, use a default placeholder
    $artPath = 'images/logo.png'; // Ensure this file exists
}

try {
    $stmt = $pdo->query('SELECT COALESCE(MAX(position), 0) + 1 AS nextpos FROM playlist');
    $nextpos = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    @unlink($epTarget);
    if (isset($artTarget)) @unlink($artTarget);
    respond(message('DB error while determining next position.'));
}
try {
    $filepathWeb = 'php/uploads/playlist/' . $epFilename;
    $postid = uniqid('song_', true);

    $ins = $pdo->prepare('INSERT INTO playlist (title, artist, picturepath, songpath, created_at, position, postid) VALUES (:title, :artist, :picturepath, :songpath, NOW(), :pos, :postid)');
    $ins->execute([
        ':title' => $title,
        ':artist' => $artist,
        ':picturepath' => $artPath,
        ':songpath' => $filepathWeb,
        ':pos' => $nextpos,
        ':postid' => $postid
    ]);
} catch (Exception $e) {
    @unlink($epTarget);
    if (isset($artTarget)) @unlink($artTarget);
    respond(message('DB error while saving song.'. $nextpos . $e->getMessage()));
}

$out = message('Song uploaded successfully.');
$out .= '<form class="edit-section" id="song-upload-form" method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '?a=uploadsong" enctype="multipart/form-data">
    <h2>Songs</h2>
    <input class="form-text-input" type="text" name="title" placeholder="Song Title" required><br/>
    <input class="form-text-input" type="text" name="artist" placeholder="Song Artist" required><br/>
    Song File: <br/><div id="song-dropzone" class="dropzone"></div>
    Song Art: <br/><div id="song-art-dropzone" class="dropzone"></div>
    <button name="song_upload" type="submit">Upload Song</button>
</form>';

respond($out);
?>