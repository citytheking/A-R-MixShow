<?php
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$postid = $_POST['id'];
$type = $_POST['type'];
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);

if ($type === 'episodes') {
    $stmt = $pdo->prepare('DELETE FROM episodes WHERE postid = ?');
} elseif ($type === 'playlist') {
    $stmt = $pdo->prepare('DELETE FROM playlist WHERE postid = ?');
} elseif ($type === 'videos') {
    $stmt = $pdo->prepare('DELETE FROM videos WHERE postid = ?');
}

$stmt->execute([$postid]);