<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    require_once __DIR__ . '/public-errors.php';
}

require_once __DIR__ . '/../config/env.php';
$timestampsData = [];

try {
    $pdo = appPdo();

    $stmt = $pdo->prepare('SELECT id, postid, timestamp, note FROM timestamps ORDER BY postid ASC, id ASC');
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $timestampsData[] = [
            'id' => (int)$row['id'],
            'postid' => $row['postid'],
            'time' => $row['timestamp'],
            'note' => $row['note']
        ];
    }
} catch (PDOException $e) {
    error_log('Error loading timestamps: ' . $e->getMessage());
    $timestampsData = [];
}

echo '<script>';
echo 'var timestamps = ' . json_encode($timestampsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) . ';';
echo '</script>';
