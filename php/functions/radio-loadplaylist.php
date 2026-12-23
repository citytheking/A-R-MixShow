<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    require_once __DIR__ . '/public-errors.php';
}
/*
$audioFolder = './episodes'; // Path to your audio folder
$supportedFormats = ['mp3', 'wav','mp4'];
*/
$audioFiles = [];

// Database connection (configured via environment)
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);

$stmt = $pdo->prepare("SELECT id, title, artist, picturepath, songpath, position, postid, cataloged FROM playlist ORDER BY position ASC, id ASC");
$stmt->execute();

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    $path = $row['songpath'];
    $format = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $postid = $row['postid'];
    $audioFiles[] = [
        'id' => $row['id'],
        'name' => $row['title'],
        'artist' => $row['artist'],
        'picturepath' => $row['picturepath'],
        'path' => $path,
        'format' => $format,
        'position' => (int)$row['position'],
        'postid' => $postid,
        'cataloged' => (int)$row['cataloged'],
        'list' => 'playlist'
    ];   
}



/*
if (is_dir($audioFolder)) {
    $files = scandir($audioFolder);
    $idIterator = 0; // Initialize ID iterator
    foreach ($files as $file) {
        $fileExtension = pathinfo($file, PATHINFO_EXTENSION);
        if (in_array($fileExtension, $supportedFormats)) {
            $audioFiles[] = [
                'id' => $idIterator, // Assign a unique ID and increment the iterator
                'name' => pathinfo($file, PATHINFO_FILENAME),
                'path' => $audioFolder . '/' . $file,
                'format' => $fileExtension
            ];
            $idIterator++; // Increment the ID iterator
        }
    }
}
header('Content-Type: application/json');
*/
$playlistFiles = $audioFiles; // This is your PHP array of audio files
$jsonString = json_encode($audioFiles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
echo '<script>';
echo 'var playlist = ' . $jsonString . ';'  ; // Pass the PHP array to JavaScript
echo '</script>';