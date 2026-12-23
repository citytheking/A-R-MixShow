<?php
require_once __DIR__ . '/public-errors.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../config/env.php';
try {
    $pdo = appPdo();

    $stmt = $pdo->prepare("SELECT id, title, artist, youtube_id, position, postid, cataloged FROM videos ORDER BY position ASC, id ASC");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $videos = [];
    foreach ($rows as $row) {
        $videos[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'artist' => $row['artist'],
            'youtube_id' => $row['youtube_id'],
            'position' => (int)$row['position'],
            'postid' => $row['postid'],
            'cataloged' => (int)$row['cataloged'],
            'format' => 'youtube',
            'list' => 'youtube'
        ];
    }

    echo json_encode($videos);
} catch (PDOException $e) {
    error_log('Error loading videos: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Unable to load videos.']);
}
