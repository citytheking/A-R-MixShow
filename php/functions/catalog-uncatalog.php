<?php
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$postid = $_POST['id'];
$type = $_POST['type'];
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);

if ($type === 'episodes') {
    $stmt = $pdo->prepare('UPDATE episodes SET cataloged = 0 WHERE postid = ?');
} elseif ($type === 'playlist') {
    $stmt = $pdo->prepare('UPDATE playlist SET cataloged = 0 WHERE postid = ?');
} elseif ($type === 'videos') {
    $stmt = $pdo->prepare('UPDATE videos SET cataloged = 0 WHERE postid = ?');
}

$stmt->execute([$postid]);