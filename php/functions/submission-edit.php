<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin(true);
require_once __DIR__ . '/../config/env.php';
try{
    $pdo = appPdo([PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e){
    echo json_encode(['success'=>false,'error'=>'DB connect failed']); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'error'=>'Invalid method']); exit; }
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) { echo json_encode(['success'=>false,'error'=>'Missing id']); exit; }
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$artist = isset($_POST['artist']) ? trim($_POST['artist']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$errors = [];
if (strlen($name) < 1) $errors[] = 'Name required';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
if (strlen($title) < 1) $errors[] = 'Title required';
if (strlen($artist) < 1) $errors[] = 'Artist required';
if (!empty($errors)) { echo json_encode(['success'=>false,'error'=>implode('; ',$errors)]); exit; }

try{
    $stmt = $pdo->prepare('UPDATE submissions SET name = ?, email = ?, title = ?, artist = ?, description = ? WHERE id = ?');
    $stmt->execute([$name,$email,$title,$artist,$description,$id]);
    echo json_encode(['success'=>true]);
} catch (Exception $e){
    echo json_encode(['success'=>false,'error'=>'Update failed']);
}
