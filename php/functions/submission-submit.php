<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['status' => 'error', 'message' => 'POST required.']));
}
if (session_status() === PHP_SESSION_NONE) session_start();
$userId = $_SESSION['user_id'] ?? null;
if ((!is_int($userId) && !is_string($userId)) || !preg_match('/^[1-9][0-9]*$/', (string)$userId)) {
    http_response_code(401);
    exit(json_encode(['status' => 'error', 'message' => 'Please sign in before submitting a track.']));
}
session_write_close();

require_once __DIR__ . '/../config/env.php';
try{
    $pdo = appPdo([PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $userCheck = $pdo->prepare('SELECT id FROM users WHERE id = ?');
    $userCheck->execute([$userId]);
    if ($userCheck->fetchColumn() === false) {
        http_response_code(401);
        exit(json_encode(['status' => 'error', 'message' => 'Please sign in before submitting a track.']));
    }
} catch (Exception $e){
    echo json_encode(['status'=>'error','message'=>'DB connection failed']);
    exit;
}
// Validate fields
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$artist = isset($_POST['artist']) ? trim($_POST['artist']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';

$errors = [];
if(strlen($name) < 1) $errors[] = 'Name required';
if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
if(strlen($title) < 1) $errors[] = 'Title required';
if(strlen($artist) < 1) $errors[] = 'Artist required';

// Check file
if(!isset($_FILES['trackfile']) || $_FILES['trackfile']['error'] !== UPLOAD_ERR_OK){
    $errors[] = 'Track file is required';
} else {
    $file = $_FILES['trackfile'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = [
        'mp3' => ['audio/mpeg', 'audio/mp3'],
        'm4a' => ['audio/mp4', 'video/mp4', 'audio/x-m4a'],
        'wav' => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
        'aac' => ['audio/aac', 'audio/x-aac'],
        'ogg' => ['audio/ogg', 'application/ogg']
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$ext]) || !in_array($mime, $allowed[$ext], true)) $errors[] = 'Invalid file type';
    if($file['size'] > 50 * 1024 * 1024) $errors[] = 'File too large (max 50MB)';
}

if(!empty($errors)){
    echo json_encode(['status'=>'error','message'=>implode('; ', $errors)]);
    exit;
}

// Save file
$uploadDir = dirname(__DIR__, 2) . '/submissions_files/';
if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
$filename = bin2hex(random_bytes(16)) . '.' . $ext;
$target = $uploadDir . $filename;
if(!move_uploaded_file($file['tmp_name'], $target)){
    echo json_encode(['status'=>'error','message'=>'Failed to save file']);
    exit;
}

// Insert DB row
try{
    $stmt = $pdo->prepare('INSERT INTO submissions (name,email,title,artist,description,filepath) VALUES (?, ?, ?, ?, ?, ?)');
    $relpath = 'submissions_files/' . $filename;
    $stmt->execute([$name,$email,$title,$artist,$description,$relpath]);
    echo json_encode(['status'=>'success','message'=>'Submission saved']);
} catch (Exception $e){
    // cleanup file
    if(file_exists($target)) unlink($target);
    echo json_encode(['status'=>'error','message'=>'DB error']);
}
