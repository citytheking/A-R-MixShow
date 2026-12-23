<?php
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin();
ini_set('display_errors', 0);
error_reporting(E_ALL);
define('GAS_PLAYLIST_FUNCTIONS_INCLUDED', true);

require_once __DIR__ . '/../config/env.php';


try {
    $pdo = appPdo([
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    respond('<div class="form-message">Server DB error.</div>');
}
function respond($html){
    //header('Content-Type: text/html; charset=utf-8');
    //echo $html;
    //exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    //$action = $_POST['playlist_upload'];
    if ( isset($_POST['playlist_upload'])) {
        $result = gas_add_song($pdo, $_POST, $_FILES);
        echo json_encode($result);
    } elseif (isset($_POST['editplaylist'])) {
        $result = gas_edit_song($pdo, (int)$_POST['edit_id'], $_POST, $_FILES);
        respond($result);
    } elseif (isset($_POST['deletesongs'])) {
        $deleteResults = [];
        foreach ($_POST['song_ids'] as $deleteId) {
            $result = gas_delete_song($pdo, (int)$deleteId);
            $deleteResults[$deleteId] = $result;
        }
        respond($deleteResults);
    } elseif (isset($_POST['catalogsongs'])) {
        $catalogResults = [];
        foreach ($_POST['song_ids'] as $catalogId) {
            try {
                $stmt = $pdo->prepare('UPDATE playlist SET cataloged = 1 WHERE id = :id');
                $stmt->execute([':id' => (int)$catalogId]);
                $catalogResults[$catalogId] = ['success' => true];
            } catch (Exception $e) {
                $catalogResults[$catalogId] = ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
            }
        }
        respond($catalogResults);
    } elseif (isset($_POST['uncatalogsongs'])) {
        $uncatalogResults = [];
        foreach ($_POST['song_ids'] as $uncatalogId) {
            try {
                $stmt = $pdo->prepare('UPDATE playlist SET cataloged = 0 WHERE id = :id');
                $stmt->execute([':id' => (int)$uncatalogId]);
                $uncatalogResults[$uncatalogId] = ['success' => true];
            } catch (Exception $e) {
                $uncatalogResults[$uncatalogId] = ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
            }
        }
        respond($uncatalogResults);
    } else {
        respond(['success' => false, 'errors' => ['Invalid action or missing ID.']]);
    }
}


function gas_validate_song_input(array $input, array $files = [], $requireFile = false) : array {
    $errors = [];
    if (empty(trim($input['title'] ?? ''))) $errors[] = 'Title is required.';
    if (empty(trim($input['artist'] ?? ''))) $errors[] = 'Artist is required.';
    if ($requireFile && empty($files['songfile']['tmp_name'])) $errors[] = 'Song file is required.';
    return $errors;
}

function gas_store_uploaded_file(array $file, string $subdir) {
    return ['error' => 'Legacy uploads are disabled. Use the current media manager.'];
}

function gas_add_song(PDO $pdo, array $input, array $files) : array {
    $errors = gas_validate_song_input($input, $files, true);
    if ($errors) return ['success' => false, 'errors' => $errors];

    $songRes = gas_store_uploaded_file($files['songfile'], 'weekly-playlist-songs');
    if (isset($songRes['error'])) return ['success' => false, 'errors' => [$songRes['error']]];

    $picturePath = null;
    if (!empty($files['picture']['tmp_name'])) {
        $picRes = gas_store_uploaded_file($files['picture'], 'playlist_art');
        if (isset($picRes['error'])) return ['success' => false, 'errors' => [$picRes['error']]];
        $picturePath = $picRes['path'];
    }

    try {
        $newPostId = time() . '_' . bin2hex(random_bytes(4)); // Generate a unique postid
        $stmt = $pdo->prepare('INSERT INTO playlist (title, artist, picturepath, songpath, created_at, position, postid, cataloged) VALUES (:title, :artist, :picture, :song, NOW(), (SELECT IFNULL(MAX(position),0)+1 FROM playlist), :postid, 0)');
        $stmt->execute([
            ':title' => $input['title'],
            ':artist' => $input['artist'],
            ':picture' => $picturePath,
            ':postid' => $newPostId,
            ':song' => $songRes['path']
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
    }
}

function gas_edit_song(PDO $pdo, int $id, array $input, array $files) : array {
    $errors = gas_validate_song_input($input, $files, false);
    if ($errors) return ['success' => false, 'errors' => $errors];

    try {
        $stmt = $pdo->prepare('SELECT picturepath, songpath FROM playlist WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['success' => false, 'errors' => ['Song not found.']];

        $picturePath = $row['picturepath'];
        $songPath = $row['songpath'];

        if (!empty($files['picture']['tmp_name'])) {
            $picRes = gas_store_uploaded_file($files['picture'], 'playlist_art');
            if (isset($picRes['error'])) return ['success' => false, 'errors' => [$picRes['error']]];
            $picturePath = $picRes['path'];
        }
        if (!empty($files['songfile']['tmp_name'])) {
            $songRes = gas_store_uploaded_file($files['songfile'], 'playlist');
            if (isset($songRes['error'])) return ['success' => false, 'errors' => [$songRes['error']]];
            $songPath = $songRes['path'];
        }

        $upd = $pdo->prepare('UPDATE playlist SET title = :title, artist = :artist, picturepath = :picture, songpath = :song WHERE id = :id');
        $upd->execute([
            ':title' => $input['title'],
            ':artist' => $input['artist'],
            ':picture' => $picturePath,
            ':song' => $songPath,
            ':id' => $id
        ]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
    }
}

function gas_delete_song(PDO $pdo, int $id) : array {
    try {
        $stmt = $pdo->prepare('SELECT picturepath, songpath FROM playlist WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['success' => false, 'errors' => ['Not found']];

        // attempt to unlink files (silently ignore failures)
        foreach (['picturepath','songpath'] as $p) {
            if (!empty($row[$p])) {
                $fs = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($row[$p], '/');
                if (file_exists($fs)) @unlink($fs);
            }
        }

        $del = $pdo->prepare('DELETE FROM playlist WHERE id = :id');
        $del->execute([':id' => $id]);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'errors' => ['DB error: '.$e->getMessage()]];
    }
}