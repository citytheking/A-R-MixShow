<?php
// Only MIME types already accepted by the media handlers are mapped here.
// Never use a client-supplied filename as part of the stored name.
function gasUploadExtension($mime) {
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/x-m4a' => 'm4a',
        'audio/mp4' => 'm4a',
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov',
        'audio/ogg' => 'ogg',
        'video/ogg' => 'ogv',
    ];
    return $extensions[$mime] ?? null;
}