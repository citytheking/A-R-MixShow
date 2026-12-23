<?php
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin();

define('GAS_YOUTUBE_FUNCTIONS_INCLUDED', true);

/**
 * Extract YouTube ID from URL or return input if already an ID.
 */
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

/**
 * Small file store helper (only define if not already defined elsewhere).
 */
if (!function_exists('gas_store_uploaded_file')) {
    function gas_store_uploaded_file(array $file, string $subdir) {
        return ['error' => 'Legacy uploads are disabled. Use the current media manager.'];
    }
}

function gas_validate_video_input(array $input): array {
    $errors = [];
    if (empty(trim($input['new_video_title'] ?? $input['title'] ?? ''))) $errors[] = 'Title is required.';
    $rawId = $input['new_video_youtube_id'] ?? $input['youtube_id'] ?? '';
    if (!gas_extract_youtube_id($rawId)) $errors[] = 'Valid YouTube ID or URL is required.';
    return $errors;
}

function gas_add_video(PDO $pdo, array $input, array $files): array {
    $errors = gas_validate_video_input($input);
    if ($errors) return ['success' => false, 'errors' => $errors];

    $youtubeId = gas_extract_youtube_id($input['new_video_youtube_id'] ?? $input['youtube_id'] ?? '');
    $title = trim($input['new_video_title'] ?? $input['title'] ?? '');
    $artist = trim($input['new_video_artist'] ?? $input['artist'] ?? '');

    $thumbPath = null;
    if (!empty($files['thumbnail']['tmp_name'])) {
        $res = gas_store_uploaded_file($files['thumbnail'], 'videos_thumbs');
        if (isset($res['error'])) return ['success' => false, 'errors' => [$res['error']]];
        $thumbPath = $res['path'];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO videos (title, artist, youtube_id, picturepath, created_at, position) VALUES (:title, :artist, :yt, :pic, NOW(), (SELECT IFNULL(MAX(position),0)+1 FROM videos))');
        $stmt->execute([
            ':title' => $title,
            ':artist' => $artist,
            ':yt' => $youtubeId,
            ':pic' => $thumbPath
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
    }
}

function gas_edit_video(PDO $pdo, int $id, array $input, array $files): array {
    $errors = gas_validate_video_input($input);
    if ($errors) return ['success' => false, 'errors' => $errors];

    try {
        $stmt = $pdo->prepare('SELECT picturepath FROM videos WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['success' => false, 'errors' => ['Video not found.']];

        $picturePath = $row['picturepath'];
        if (!empty($files['thumbnail']['tmp_name'])) {
            $res = gas_store_uploaded_file($files['thumbnail'], 'videos_thumbs');
            if (isset($res['error'])) return ['success' => false, 'errors' => [$res['error']]];
            $picturePath = $res['path'];
        }

        $youtubeId = gas_extract_youtube_id($input['new_video_youtube_id'] ?? $input['youtube_id'] ?? '');
        $title = trim($input['new_video_title'] ?? $input['title'] ?? '');
        $artist = trim($input['new_video_artist'] ?? $input['artist'] ?? '');

        $upd = $pdo->prepare('UPDATE videos SET title = :title, artist = :artist, youtube_id = :yt, picturepath = :pic WHERE id = :id');
        $upd->execute([
            ':title' => $title,
            ':artist' => $artist,
            ':yt' => $youtubeId,
            ':pic' => $picturePath,
            ':id' => $id
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
    }
}

function gas_delete_video(PDO $pdo, int $id): array {
    try {
        $stmt = $pdo->prepare('SELECT picturepath FROM videos WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['success' => false, 'errors' => ['Not found']];

        if (!empty($row['picturepath'])) {
            $fs = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($row['picturepath'], '/');
            if (file_exists($fs)) @unlink($fs);
        }

        $del = $pdo->prepare('DELETE FROM videos WHERE id = :id');
        $del->execute([':id' => $id]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
    }
}