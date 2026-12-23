<?php
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin();
// gas-episodes-functions.php
// Handles AJAX/form actions for episodes management: upload (existing), edit, delete, catalog.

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
    echo json_encode(['error' => 'Database connection error: ' . htmlspecialchars($e->getMessage())]);
    exit;
}

function safe($s){ return trim((string)$s); }
function makeDir($d){ if(!is_dir($d)) @mkdir($d, 0755, true); }
$finfo = new finfo(FILEINFO_MIME_TYPE);

// Helper to render a simple message
function message($txt){
    return '<div class="form-message">' . htmlspecialchars($txt) . '</div>';
}

// --- EDIT EPISODE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['edit_video']) || isset($_POST['submit_edit']))) {
    $errors = [];
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $title = safe($_POST['new_video_title'] ?? $_POST['new_name'] ?? '');
    $artist = safe($_POST['new_video_artist'] ?? '');
    if ($edit_id <= 0) $errors[] = 'Invalid video id.';
    if ($title === '') $errors[] = 'Title is required.';
    if (strlen($title) > 255) $errors[] = 'Title must be 255 chars or fewer.';
    if (strlen($artist) > 255) $errors[] = 'Artist name too long (max 255 chars).';


    if (!empty($errors)) {
        $out = '<div class="form-message">';
        foreach ($errors as $e) $out .= htmlspecialchars($e) . '<br/>';
        $out .= '</div>';
        echo json_encode(['status' => 'error', 'message' => $out]);
        exit;
    }

    // perform update
    try {
        $pdo->beginTransaction();

        // update title/description
        $upd2 = $pdo->prepare('UPDATE videos SET title = :title, artist = :artist, youtube_id = :yt WHERE id = :id');
        $upd2->execute([':title' => $title, ':artist' => $artist, ':yt' => $youtubeId, ':id' => $edit_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Video updated successfully.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'server_error', 'message' => 'Server error while updating video.'. $e->getMessage()]);
    }
}

// --- DELETE VIDEOS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deletevideos'])) {
    $ids = $_POST['video_ids'] ?? $_POST['video_ids[]'] ?? [];
    if (!is_array($ids)) $ids = [$ids];
    $clean = array_values(array_filter(array_map(function($v) {
        return trim((string)$v);
    }, $ids), function($v) {
        return $v !== '';
    }));

    if (empty($clean)) {
        echo json_encode(['status' => 'error', 'message' => 'No videos selected for deletion.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $fetchPostIdById = $pdo->prepare('SELECT postid FROM videos WHERE id = :id LIMIT 1');
        $deleteVideoById = $pdo->prepare('DELETE FROM videos WHERE id = :id');
        $deleteVideoByPostId = $pdo->prepare('DELETE FROM videos WHERE postid = :postid');
        $deletePost = $pdo->prepare('DELETE FROM posts WHERE postid = :postid OR replyto = :postid');

        $deletedCount = 0;

        foreach ($clean as $id) {
            if (ctype_digit($id)) {
                $fetchPostIdById->execute([':id' => (int)$id]);
                $postid = $fetchPostIdById->fetchColumn();

                $deleteVideoById->execute([':id' => (int)$id]);
                $deletedCount += $deleteVideoById->rowCount();

                if ($postid !== false && $postid !== null && $postid !== '') {
                    $deletePost->execute([':postid' => (string)$postid]);
                }
            } else {
                $deleteVideoByPostId->execute([':postid' => $id]);
                $deletedCount += $deleteVideoByPostId->rowCount();
                $deletePost->execute([':postid' => $id]);
            }
        }

        if ($deletedCount === 0) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'No matching videos were found to delete.']);
            exit;
        }

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Selected videos deleted (' . $deletedCount . ').']);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'server_error', 'message' => 'Server error while deleting videos.' . $e->getMessage()]);
        exit;
    }
}

// --- CATALOG VIDEOS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['catalogvideos'])) {
    $ids = $_POST['video_ids'] ?? [];
    if (!is_array($ids)) $ids = [$ids];
    $clean = array_filter(array_map('intval', $ids), function($v){ return $v>0; });
    if (empty($clean)) {
        echo json_encode(['status' => 'error', 'message' => 'No videos selected for cataloging.']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        foreach ($clean as $id) {
            $upd = $pdo->prepare('UPDATE videos SET cataloged = 1 WHERE id = :id');
            $upd->execute([':id' => $id]);
        }
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Selected videos cataloged.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'server_error', 'message' => 'Server error while cataloging videos.']);
    }
}

// --- FALLBACK: existing upload handler (kept compatible with earlier episodes-functions.php) ---
$title = safe($_POST['youtube_title'] ?? '');
$artist = safe($_POST['youtube_artist'] ?? '');
$youtubeId = safe($_POST['youtube_id'] ?? '');
$errors = [];

if ($title === '') $errors[] = 'Title is required.';
if (strlen($title) > 255) $errors[] = 'Title must be 255 chars or fewer.';
if ($artist === '') $errors[] = 'Artist is required.';
if (strlen($artist) > 255) $errors[] = 'Artist must be 255 chars or fewer.';
$youtubeId = gas_extract_youtube_id($youtubeId);
if ($youtubeId === null) $errors[] = 'Invalid YouTube ID.';
function gas_extract_youtube_id(string $input): ?string {
    $input = trim($input);
    if ($input === '') return null;
    // If looks like a full URL, extract v= or youtu.be/ or embed/
    if (preg_match('/(?:v=|\/embed\/|youtu\.be\/)([A-Za-z0-9_\-]{6,})/i', $input, $m)) {
        return $m[1];
    }
    // If it's already an id-like string
    if (preg_match('/^[A-Za-z0-9_\-]{6,}$/', $input)) return $input;
    return null;
}
if (!empty($errors)) {
    $out = '<div class="form-message">';
    foreach ($errors as $e) $out .= htmlspecialchars($e) . '<br/>';
    $out .= '</div>';
    /*
    $out .= '<form class="edit-section" id="episode-upload-form" method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '?a=uploadepisode" enctype="multipart/form-data">
        <h2>Episodes</h2>
        <input class="form-text-input" type="text" name="title" placeholder="Episode Title" value="' . htmlspecialchars($title) . '" required><br/>
        <input class="form-text-input" type="text" name="artist" placeholder="Artist" value="' . htmlspecialchars($artist) . '" required><br/>
        <input class="form-text-input" type="text" name="youtube_id" placeholder="YouTube ID" value="' . htmlspecialchars($youtubeId) . '" required><br/>
        <button name="episodes_upload" type="submit">Upload Video</button>
    </form>';*/
    echo json_encode(['status' => 'error', 'message' => $out]);
    exit;
}

try {
    $stmt = $pdo->query('SELECT COALESCE(MAX(position), 0) + 1 AS nextpos FROM videos');
    $nextpos = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    echo json_encode(['status' => 'server_error', 'message' => 'DB error while determining next position.'. $e->getMessage()]);
    exit;
}
try {
    $postid = uniqid('vid_', true);
    $ins = $pdo->prepare('INSERT INTO videos (title, artist, youtube_id, created_at, position, postid, cataloged) VALUES (:title, :artist, :youtube_id, NOW(), :pos, :postid, 0)');
    $ins->execute([
        ':title' => $title,
        ':artist' => $artist,
        ':youtube_id' => $youtubeId,
        ':pos' => $nextpos,
        ':postid' => $postid
    ]);
    $insPost = $pdo->prepare('INSERT INTO posts (user, caption, type, datapath, created_at, postid, replyto) VALUES ( "Gas", :content, "youtube", "http://www.youtube.com/watch?v=' . $youtubeId . '", NOW(), :postid, "none")');
    $insPost->execute([
        ':postid' => $postid,
        ':content' => 'Video uploaded: ' . $title . ' by ' . $artist . ' (YouTube ID: ' . $youtubeId . ')'
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'server_error', 'message' => 'DB error while saving video.'. $youtubeId . $e->getMessage()]);
    exit;
}

$out = 'Video uploaded successfully.';
/*
$out .= '<form class="edit-section" id="video-upload-form" method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '?a=uploadepisode" enctype="multipart/form-data">
    <h2>Videos</h2>
    <input class="form-text-input" type="text" name="title" placeholder="Video Title" required><br/>
    <input class="form-text-input" type="text" name="artist" placeholder="Video Artist" required><br/>
    <input class="form-text-input" type="text" name="youtube_id" placeholder="YouTube Video ID or URL" required><br/>
    <button name="video_upload" type="submit">Upload Video</button>
</form>';
*/ 
echo json_encode(['status' => 'success', 'message' => $out]);
?>