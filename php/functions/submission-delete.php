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

try{
    $stmt = $pdo->prepare('SELECT filepath FROM submissions WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['filepath'])) {
        $path = __DIR__ . '/../' . ltrim($row['filepath'], '/');
        if (file_exists($path)) @unlink($path);
    }
    $del = $pdo->prepare('DELETE FROM submissions WHERE id = ?');
    $del->execute([$id]);
    echo json_encode(['success'=>true]);
} catch (Exception $e){
    echo json_encode(['success'=>false,'error'=>'Delete failed']);
}

