<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
	require_once __DIR__ . '/public-errors.php';
}
//header('Content-Type: application/json');
/*
$audioFolder = './mixtapes'; // Path to your audio folder
$supportedFormats = ['mp3', 'wav','mp4'];*/
$audioFiles = [];
// Database connection (configured via environment)
require_once __DIR__ . '/../config/env.php';

try {
	$pdo = appPdo();
} catch (PDOException $e) {
	error_log('Mixtape database connection failed: ' . $e->getMessage());
	echo 'Unable to load mixtapes.';
	exit;
}
try{
	$stmt = $pdo->prepare("SELECT id, title, description, filepath, cover_art, position, postid, cataloged FROM mixtapes ORDER BY position ASC, id ASC");
	$stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Mixtape query failed: ' . $e->getMessage());
	echo 'Unable to load mixtapes.';
	exit;
}
try {
	$stmt = $pdo->prepare("SELECT id, title, description, filepath, cover_art, position, postid, cataloged FROM mixtapes ORDER BY position ASC, id ASC");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $path = $row['filepath'];
        $format = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $audioFiles[] = [
            'id' => $row['id'],
            'name' => $row['title'],
            'description' => $row['description'],
            'path' => $path,
            'format' => $format,
            'cover_art' => $row['cover_art'],
            'position' => (int)$row['position'],
            'postid' => $row['postid'],
            'cataloged' => (int)$row['cataloged'],
            'list' => 'mixtapes'
        ];
    }
} catch (PDOException $e) {
	error_log('Error fetching mixtapes: ' . $e->getMessage());
	echo 'Unable to load mixtapes.';
	exit;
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

//header('Content-Type: application/json');

*/
$mixtapes = $audioFiles; // This is your PHP array of audio files
$jsonString = json_encode($audioFiles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
echo '<script>';
echo 'var mixtapes = ' . $jsonString . ';'  ; // Pass the PHP array to JavaScript
echo '</script>';
