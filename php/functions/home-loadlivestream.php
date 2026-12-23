<?php
require_once __DIR__ . '/public-errors.php';
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);
$row = $pdo->query('SELECT embed_code, is_live FROM livestream ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$embed = $row['embed_code'] ?? '';
$is_live = isset($row['is_live']) && $row['is_live'] ? true : false;
echo json_encode(['is_live' => $is_live, 'embed_code' => $embed]);