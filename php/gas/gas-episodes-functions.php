<?php
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/../functions/media-upload-types.php';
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
    respond('<div class="form-message">Server DB error.</div>');
}

function safe($s){ return trim((string)$s); }
function makeDir($d){ if(!is_dir($d)) @mkdir($d, 0755, true); }
$finfo = new finfo(FILEINFO_MIME_TYPE);

function buildTimestampValueFromParts($hoursRaw, $minutesRaw, $secondsRaw, &$errors) {
    $hours = null;
    $minutes = null;
    $seconds = null;

    if ($hoursRaw === '' || $minutesRaw === '' || $secondsRaw === '') {
        $errors[] = 'Timestamp hours, minutes, and seconds are required.';
        return null;
    }

    if (!preg_match('/^\d+$/', $hoursRaw) || !preg_match('/^\d+$/', $minutesRaw) || !preg_match('/^\d+$/', $secondsRaw)) {
        $errors[] = 'Timestamp hours, minutes, and seconds must be whole numbers.';
        return null;
    }

    $hours = (int)$hoursRaw;
    $minutes = (int)$minutesRaw;
    $seconds = (int)$secondsRaw;
    if ($hours < 0 || $hours > 60 || $minutes < 0 || $minutes > 60 || $seconds < 0 || $seconds > 60) {
        $errors[] = 'Timestamp hours, minutes, and seconds must be between 0 and 60.';
        return null;
    }

    //return str_pad((string)$hours, 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)$minutes, 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)$seconds, 2, '0', STR_PAD_LEFT);
    $h = $hours * 3600;
    $m = $minutes * 60;
    return $h + $m + $seconds;

}

// Helper to render a simple message
function message($txt){
    return '<div class="form-message">' . htmlspecialchars($txt) . '</div>';
}

// --- EDIT EPISODE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['edit_episode']) || isset($_POST['submit_edit']))) {
    $errors = [];
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $title = safe($_POST['new_episode_title'] ?? $_POST['new_name'] ?? '');
    $description = safe($_POST['new_episode_description'] ?? '');

    if ($edit_id <= 0) $errors[] = 'Invalid episode id.';
    if ($title === '') $errors[] = 'Title is required.';
    if (strlen($title) > 255) $errors[] = 'Title must be 255 chars or fewer.';
    if (strlen($description) > 1000) $errors[] = 'Description too long (max 1000 chars).';

    $artFile = $_FILES['new_episode_art'] ?? $_FILES['new_art'] ?? null;
    $newArtPath = null;

    if ($artFile && $artFile['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($artFile['error'] !== UPLOAD_ERR_OK) $errors[] = 'Artwork upload error.';
        if ($artFile['size'] > 2 * 1024 * 1024) $errors[] = 'Artwork too large (max 2MB).';
        $m = $finfo->file($artFile['tmp_name']);
        $allowedArt = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($m, $allowedArt)) $errors[] = 'Invalid artwork file type.';
    }

    $episodeFile = $_FILES['new_episode_file'] ?? $_FILES['new_file'] ?? null;
    if ($episodeFile && $episodeFile['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($episodeFile['error'] !== UPLOAD_ERR_OK) $errors[] = 'Episode upload error.';
        if ($episodeFile['size'] > 500 * 1024 *1024) $errors[] = 'Episode file too large (max 500MB).';
        $m2 = $finfo->file($episodeFile['tmp_name']);
        $allowedEpisodeMimes = ['audio/mpeg','audio/mp3','audio/wav','audio/x-wav','audio/x-m4a','audio/mp4','video/mp4','video/quicktime','audio/ogg','video/ogg'];
        if (!in_array($m2, $allowedEpisodeMimes)) $errors[] = 'Invalid episode file type.';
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
            $artBase = __DIR__ . '/../uploads/episodes/artwork/';
            makeDir($artBase);
            $aext = gasUploadExtension($m);
            $artFilename = time() . '_editart_' . bin2hex(random_bytes(6)) . ($aext ? '.' . $aext : '');
            $artTarget = $artBase . $artFilename;
            if (!move_uploaded_file($artFile['tmp_name'], $artTarget)) {
                $pdo->rollBack();
                respond(message('Failed to save artwork file.'));
            }
            $newArtPath = 'php/uploads/episodes/artwork/' . $artFilename;

            // remove old picture if present
            $stmt = $pdo->prepare('SELECT cover_art FROM episodes WHERE id = :id');
            $stmt->execute([':id' => $edit_id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['cover_art']) && $row['cover_art'] !== 'images/logo.png') {
                $old = __DIR__ . '/../../' . ltrim(str_replace('php/','', $row['cover_art']), '/');
                // best-effort unlink (path may vary); skip strict checking
                @unlink($old);
            }
            $upd = $pdo->prepare('UPDATE episodes SET cover_art = :cover_art WHERE id = :id');
            $upd->execute([':cover_art' => $newArtPath, ':id' => $edit_id]);
        }
        // handle episode file move
        if( $episodeFile && $episodeFile['error'] === UPLOAD_ERR_OK) {
            $uploadBase = __DIR__ . '/../uploads/episodes/';
            makeDir($uploadBase);
            $ext = gasUploadExtension($m2);
            $epFilename = time() . '_edit_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
            $epTarget = $uploadBase . $epFilename;
            if (!move_uploaded_file($episodeFile['tmp_name'], $epTarget)) {
                $pdo->rollBack();
                respond(message('Failed to save episode file.'));
            }
            $newEpPath = 'php/uploads/episodes/' . $epFilename;

            // remove old episode file if present
            $stmt2 = $pdo->prepare('SELECT filepath FROM episodes WHERE id = :id');
            $stmt2->execute([':id' => $edit_id]);
            $row2 = $stmt2->fetch();
            if ($row2 && !empty($row2['filepath'])) {
                $oldEp = __DIR__ . '/../../' . ltrim(str_replace('php/','', $row2['filepath']), '/');
                @unlink($oldEp);
            }
            $upd2 = $pdo->prepare('UPDATE episodes SET filepath = :fp WHERE id = :id');
            $upd2->execute([':fp' => $newEpPath, ':id' => $edit_id]);
        }

        // update title/description
        $upd2 = $pdo->prepare('UPDATE episodes SET title = :title, description = :desc WHERE id = :id');
        $upd2->execute([':title' => $title, ':desc' => $description, ':id' => $edit_id]);

        $pdo->commit();
        respond(message('Episode updated successfully.'));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        respond(message('Server error while updating episode.'));
    }
}

// --- DELETE EPISODES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteepisodes'])) {
    $ids = $_POST['episode_ids'] ?? $_POST['episode_ids[]'] ?? [];
    if (!is_array($ids)) $ids = [$ids];
    $clean = array_filter(array_map('intval', $ids), function($v){ return $v>0; });
    if (empty($clean)) respond(message('No episodes selected for deletion.'));

    try {
        $pdo->beginTransaction();
        $sel = $pdo->prepare('SELECT filepath, cover_art FROM episodes WHERE id = :id');
        $del = $pdo->prepare('DELETE FROM episodes WHERE id = :id');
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
        respond(message('Selected episodes deleted.'));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        respond(message('Server error while deleting episodes.'));
    }
}

// --- CATALOG EPISODES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['catalogepisodes'])) {
    $ids = $_POST['episode_ids'] ?? [];
    if (!is_array($ids)) $ids = [$ids];
    $clean = array_filter(array_map('intval', $ids), function($v){ return $v>0; });
    if (empty($clean)) respond(message('No episodes selected for cataloging.'));

    try {
        $pdo->beginTransaction();
        foreach ($clean as $id) {
            $upd = $pdo->prepare('UPDATE episodes SET cataloged = 1 WHERE id = :id');
            $upd->execute([':id' => $id]);
        }
        $pdo->commit();
        respond(message('Selected episodes cataloged.'));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        respond(message('Server error while cataloging episodes.'));
    }
}

// --- EDIT EPISODE TIMESTAMP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_episode_timestamp'])) {
    $timestampId = (int)($_POST['timestamp_id'] ?? 0);
    $postid = safe($_POST['episode_postid'] ?? '');
    $timestampHoursRaw = safe($_POST['episode_timestamp_hours'] ?? '');
    $timestampMinutesRaw = safe($_POST['episode_timestamp_minutes'] ?? '');
    $timestampSecondsRaw = safe($_POST['episode_timestamp_seconds'] ?? '');
    $note = safe($_POST['episode_timestamp_note'] ?? '');
    $errors = [];

    if ($timestampId <= 0) $errors[] = 'Invalid timestamp id.';
    if ($postid === '') $errors[] = 'Episode postid is required.';
    if ($note === '') $errors[] = 'Note is required.';
    if (strlen($postid) > 255) $errors[] = 'Invalid postid.';
    if (strlen($note) > 1000) $errors[] = 'Note must be 1000 chars or fewer.';

    $timestampValue = buildTimestampValueFromParts($timestampHoursRaw, $timestampMinutesRaw, $timestampSecondsRaw, $errors);

    if (!empty($errors)) {
        $out = '<div class="form-message">';
        foreach ($errors as $e) $out .= htmlspecialchars($e) . '<br/>';
        $out .= '</div>';
        respond($out);
    }

    try {
        $checkEp = $pdo->prepare('SELECT id FROM episodes WHERE postid = :postid LIMIT 1');
        $checkEp->execute([':postid' => $postid]);
        if (!$checkEp->fetchColumn()) {
            respond(message('Episode not found for timestamp update.'));
        }

        $checkTs = $pdo->prepare('SELECT id FROM timestamps WHERE id = :id LIMIT 1');
        $checkTs->execute([':id' => $timestampId]);
        if (!$checkTs->fetchColumn()) {
            respond(message('Timestamp not found.'));
        }

        $upd = $pdo->prepare('UPDATE timestamps SET postid = :postid, timestamp = :timestamp_value, note = :note WHERE id = :id');
        $upd->execute([
            ':postid' => $postid,
            ':timestamp_value' => $timestampValue,
            ':note' => $note,
            ':id' => $timestampId,
        ]);

        respond(message('Timestamp updated successfully.'));
    } catch (Exception $e) {
        respond(message('Server error while updating timestamp.'));
    }
}

// --- DELETE EPISODE TIMESTAMP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_episode_timestamp'])) {
    $timestampId = (int)($_POST['timestamp_id'] ?? 0);
    if ($timestampId <= 0) {
        respond(message('Invalid timestamp id.'));
    }

    try {
        $del = $pdo->prepare('DELETE FROM timestamps WHERE id = :id');
        $del->execute([':id' => $timestampId]);
        if ($del->rowCount() <= 0) {
            respond(message('Timestamp not found.'));
        }
        respond(message('Timestamp deleted successfully.'));
    } catch (Exception $e) {
        respond(message('Server error while deleting timestamp.'));
    }
}

// --- SAVE EPISODE TIMESTAMP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_episode_timestamp'])) {
    $postid = safe($_POST['episode_postid'] ?? '');
    $timestampHoursRaw = safe($_POST['episode_timestamp_hours'] ?? '');
    $timestampMinutesRaw = safe($_POST['episode_timestamp_minutes'] ?? '');
    $timestampSecondsRaw = safe($_POST['episode_timestamp_seconds'] ?? '');
    $note = safe($_POST['episode_timestamp_note'] ?? '');
    $errors = [];

    if ($postid === '') $errors[] = 'Episode postid is required.';
    if ($note === '') $errors[] = 'Note is required.';
    if (strlen($postid) > 255) $errors[] = 'Invalid postid.';
    if (strlen($note) > 1000) $errors[] = 'Note must be 1000 chars or fewer.';

    $timestampValue = buildTimestampValueFromParts($timestampHoursRaw, $timestampMinutesRaw, $timestampSecondsRaw, $errors);

    if (!empty($errors)) {
        $out = '<div class="form-message">';
        foreach ($errors as $e) $out .= htmlspecialchars($e) . '<br/>';
        $out .= '</div>';
        respond($out);
    }

    try {
        // Ensure the referenced episode exists.
        $check = $pdo->prepare('SELECT id FROM episodes WHERE postid = :postid LIMIT 1');
        $check->execute([':postid' => $postid]);
        $episodeExists = $check->fetchColumn();
        if (!$episodeExists) {
            respond(message('Episode not found for timestamp save.'));
        }

        $ins = $pdo->prepare('INSERT INTO timestamps (postid, timestamp, note) VALUES (:postid, :timestamp_value, :note)');
        $ins->execute([
            ':postid' => $postid,
            ':timestamp_value' => $timestampValue,
            ':note' => $note,
        ]);

        respond(message('Timestamp saved successfully.'));
    } catch (Exception $e) {
        respond(message('Server error while saving timestamp.'));
    }
}

// --- FALLBACK: existing upload handler (kept compatible with earlier episodes-functions.php) ---
$title = safe($_POST['title'] ?? '');
$description = safe($_POST['description'] ?? '');
$errors = [];
$uploadTimestampRows = [];

if ($title === '') $errors[] = 'Title is required.';
if (strlen($title) > 255) $errors[] = 'Title must be 255 chars or fewer.';
if ($description === '') $errors[] = 'Description is required.';
if (strlen($description) > 1000) $errors[] = 'Description too long (max 1000 chars).';

$uploadTimestampHours = $_POST['upload_timestamp_hours'] ?? [];
$uploadTimestampMinutes = $_POST['upload_timestamp_minutes'] ?? [];
$uploadTimestampSeconds = $_POST['upload_timestamp_seconds'] ?? [];
$uploadTimestampNotes = $_POST['upload_timestamp_note'] ?? [];

if (!is_array($uploadTimestampHours)) $uploadTimestampHours = [$uploadTimestampHours];
if (!is_array($uploadTimestampMinutes)) $uploadTimestampMinutes = [$uploadTimestampMinutes];
if (!is_array($uploadTimestampSeconds)) $uploadTimestampSeconds = [$uploadTimestampSeconds];
if (!is_array($uploadTimestampNotes)) $uploadTimestampNotes = [$uploadTimestampNotes];

$uploadTimestampCount = max(count($uploadTimestampHours), count($uploadTimestampMinutes), count($uploadTimestampSeconds), count($uploadTimestampNotes));
for ($i = 0; $i < $uploadTimestampCount; $i++) {
    $hoursRaw = safe((string)($uploadTimestampHours[$i] ?? ''));
    $minutesRaw = safe((string)($uploadTimestampMinutes[$i] ?? ''));
    $secondsRaw = safe((string)($uploadTimestampSeconds[$i] ?? ''));
    $noteRaw = safe((string)($uploadTimestampNotes[$i] ?? ''));

    // skip fully-empty row
    if ($hoursRaw === '' && $minutesRaw === '' && $secondsRaw === '' && $noteRaw === '') {
        continue;
    }

    if ($noteRaw === '') {
        $errors[] = 'Timestamp note is required for each timestamp row.';
        continue;
    }
    if (strlen($noteRaw) > 1000) {
        $errors[] = 'Timestamp note must be 1000 chars or fewer.';
        continue;
    }

    $timestampValue = buildTimestampValueFromParts($hoursRaw, $minutesRaw, $secondsRaw, $errors);
    if ($timestampValue === null) {
        continue;
    }

    $uploadTimestampRows[] = [
        'timestamp_value' => $timestampValue,
        'note' => $noteRaw,
    ];
}

$episodeFile = $_FILES['episodes_upload'] ?? null;
$artFile = $_FILES['episode_art'] ?? null;

if (!$episodeFile || $episodeFile['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Episode file is required.';
} else {
    if ($episodeFile['error'] !== UPLOAD_ERR_OK) $errors[] = 'Episode upload error.';
    if ($episodeFile['size'] > 500 * 1024 * 1024) $errors[] = 'Episode file too large (max 500MB).';
    $m = $finfo->file($episodeFile['tmp_name']);
    $allowedEpisodeMimes = ['audio/mpeg','audio/mp3','audio/wav','audio/x-wav','audio/x-m4a','audio/mp4','video/mp4','video/quicktime','audio/ogg','video/ogg'];
    if (!in_array($m, $allowedEpisodeMimes)) $errors[] = 'Invalid episode file type.';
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
    /*
    $out .= '<form class="edit-section" id="episode-upload-form" method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '?a=uploadepisode" enctype="multipart/form-data">
        <h2>Episodes</h2>
        <input class="form-text-input" type="text" name="title" placeholder="Episode Title" value="' . htmlspecialchars($title) . '" required><br/>
        <textarea class="form-text-input" maxlength="1000" name="description" placeholder="Episode Description" required>' . htmlspecialchars($description) . '</textarea><br/>
        Episode File: <br/><div id="episode-dropzone" class="dropzone"></div>
        Episode Art: <br/><div id="episode-art-dropzone" class="dropzone"></div>
        <button name="episodes_upload" type="submit">Upload Episode</button>
    </form>';
    */
    respond($out);
}

// move files & insert record
$uploadBase = __DIR__ . '/../uploads/episodes/';
$artBase = __DIR__ . '/../uploads/episodes/artwork/';
makeDir($uploadBase);
makeDir($artBase);

$ext = gasUploadExtension($m);
$epFilename = time() . '_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
$epTarget = $uploadBase . $epFilename;
if (!move_uploaded_file($episodeFile['tmp_name'], $epTarget)) {
    respond(message('Failed to save episode file.'));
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
    $artPath = 'php/uploads/episodes/artwork/' . $artFilename;
}
if ($artPath === null) {
    // If no artwork provided, use a default placeholder
    $artPath = 'images/logo.png'; // Ensure this file exists
}

try {
    $stmt = $pdo->query('SELECT COALESCE(MAX(position), 0) + 1 AS nextpos FROM episodes');
    $nextpos = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    @unlink($epTarget);
    if (isset($artTarget)) @unlink($artTarget);
    respond(message('DB error while determining next position.'));
}
try {
    $filepathWeb = 'php/uploads/episodes/' . $epFilename;
    $postid = uniqid('ep_', true);

    $ins = $pdo->prepare('INSERT INTO episodes (title, description, filepath, cover_art, created_at, position, postid, cataloged) VALUES (:title, :desc, :fp, :pic, NOW(), :pos, :postid, 0)');
    $ins->execute([
        ':title' => $title,
        ':desc' => $description,
        ':fp' => $filepathWeb,
        ':pic' => $artPath,
        ':pos' => $nextpos,
        ':postid' => $postid
    ]);

    if (!empty($uploadTimestampRows)) {
        $timestampIns = $pdo->prepare('INSERT INTO timestamps (postid, timestamp, note) VALUES (:postid, :timestamp_value, :note)');
        foreach ($uploadTimestampRows as $tsRow) {
            $timestampIns->execute([
                ':postid' => $postid,
                ':timestamp_value' => $tsRow['timestamp_value'],
                ':note' => $tsRow['note'],
            ]);
        }
    }
} catch (Exception $e) {
    @unlink($epTarget);
    if (isset($artTarget)) @unlink($artTarget);
    respond(message('DB error while saving episode.'. $nextpos . $e->getMessage()));
}

$out = message('Episode uploaded successfully.');
/*
$out .= '<form class="edit-section" id="episode-upload-form" method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '?a=uploadepisode" enctype="multipart/form-data">
    <h2>Episodes</h2>
    <input class="form-text-input" type="text" name="title" placeholder="Episode Title" required><br/>
    <textarea class="form-text-input" maxlength="1000" name="description" placeholder="Episode Description" required></textarea><br/>
    Episode File: <br/><div id="episode-dropzone" class="dropzone"></div>
    Episode Art: <br/><div id="episode-art-dropzone" class="dropzone"></div>
    <button name="episodes_upload" type="submit">Upload Episode</button>
</form>';
*/
respond($out);
?>