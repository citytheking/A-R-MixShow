<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/public-csrf.php';
requirePublicCsrf();
header('Content-Type: application/json');
$postid = $_POST['postid'] ?? null;
$table = $_POST['table'];
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);
if ($table === 'episodes') {
    $stmt = $pdo->prepare("SELECT play_count FROM episodes WHERE postid = :postid");
} elseif ($table === 'playlist') {
    $stmt = $pdo->prepare("SELECT play_count FROM playlist WHERE postid = :postid");
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid table specified.']);
    exit;
}
$stmt->execute([':postid' => $postid]);
try {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $playCount = (int)$row['play_count'];
        $playCount++;
        if ($table === 'episodes') {
            $updateStmt = $pdo->prepare("UPDATE episodes SET play_count = :play_count WHERE postid = :postid");
        } elseif ($table === 'playlist') {
            $updateStmt = $pdo->prepare("UPDATE playlist SET play_count = :play_count WHERE postid = :postid");
        }
        $updateStmt->execute([':play_count' => $playCount, ':postid' => $postid]);
        echo json_encode(['status' => 'success', 'play_count' => $playCount]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Post not found.']);
    }
} catch (Exception $e) {
    error_log('Unable to update play count.');
    echo json_encode(['status' => 'error', 'message' => 'Unable to update play count.']);
}   