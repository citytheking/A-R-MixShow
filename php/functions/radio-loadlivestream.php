<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
	require_once __DIR__ . '/public-errors.php';
}
require_once __DIR__ . '/../config/env.php';
$pdo = appPdo([]);
$row = $pdo->query('SELECT embed_code, is_live FROM livestream ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$embed = $row['embed_code'] ?? '';
$is_live = isset($row['is_live']) && $row['is_live'] ? true : false;
echo '<script>';
echo 'var liveIsOn = ' . ($is_live ? 'true' : 'false') . ';';
echo 'var liveEmbed = ' . json_encode($embed, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) . ';';
echo '</script>';
