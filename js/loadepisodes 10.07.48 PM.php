<?php
$audioFolder = './episodes'; // Path to your audio folder
$supportedFormats = ['mp3', 'wav'];
$audioFiles = [];

if (is_dir($audioFolder)) {
    $files = scandir($audioFolder);
    
    foreach ($files as $file) {
        $fileExtension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        
        if (in_array($fileExtension, $supportedFormats)) {
            $audioFiles[] = [
                'name' => pathinfo($file, PATHINFO_FILENAME),
                'path' => $audioFolder . '/' . $file,
                'format' => $fileExtension
            ];
        }
    }
}

header('Content-Type: application/json');
echo json_encode($audioFiles);
?>