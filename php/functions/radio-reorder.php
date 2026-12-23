<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../structure/admin-auth.php';
requireAdmin(true);
function reorderResponse($code, $status, $message) {
    http_response_code($code);
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reorderResponse(405, 'error', 'Expected a POST request.');
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    reorderResponse(415, 'error', 'Expected a JSON request.');
}
$data = json_decode(file_get_contents('php://input'), true);
$tables = ['playlist', 'episodes', 'mixtapes', 'interviews', 'videos'];
if (!is_array($data) || !isset($data['table'], $data['order']) ||
    !is_string($data['table']) || !in_array($data['table'], $tables, true) ||
    !is_array($data['order']) || !$data['order']) {
    reorderResponse(400, 'error', 'Invalid order. Reload the page and try again.');
}
$table = $data['table'];
$ids = [];
foreach ($data['order'] as $entry) {
    if (!is_array($entry) || !isset($entry['id']) ||
        (!is_int($entry['id']) && !is_string($entry['id'])) ||
        !preg_match('/^[1-9][0-9]*$/', (string)$entry['id'])) {
        reorderResponse(400, 'error', 'Invalid item ID.');
    }
    $id = (int)$entry['id'];
    if (isset($ids[$id])) reorderResponse(400, 'error', 'Duplicate item ID.');
    $ids[$id] = true;
}
$previous = $data['previous'] ?? null;
if ($previous !== null && (!is_array($previous) || count($previous) !== count($ids))) {
    reorderResponse(400, 'error', 'Invalid previous order.');
}
if ($previous !== null) {
    foreach ($previous as $id) {
        if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]*$/', (string)$id)) {
            reorderResponse(400, 'error', 'Invalid previous order.');
        }
    }
}
session_write_close();
$pdo = null;
try {
    require_once __DIR__ . '/../config/env.php';
    $pdo = appPdo();
    $pdo->beginTransaction();
    // Lock the complete list so updates are atomic and stale pages cannot omit rows.
    $current = $pdo->query("SELECT id FROM `$table` ORDER BY position ASC, id ASC FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
    $current = array_map('intval', $current);
    $currentIds = $current;
    $requestedIds = array_keys($ids);
    sort($currentIds, SORT_NUMERIC);
    sort($requestedIds, SORT_NUMERIC);
    if ($currentIds !== $requestedIds || ($previous !== null && array_map('intval', $previous) !== $current)) {
        $pdo->rollBack();
        reorderResponse(409, 'error', 'The list has changed. Reload the page before reordering.');
    }
    $stmt = $pdo->prepare("UPDATE `$table` SET position = ? WHERE id = ?");
    $position = 0;
    foreach ($data['order'] as $entry) {
        $stmt->execute([$position++, (int)$entry['id']]);
    }
    $pdo->commit();
    reorderResponse(200, 'success', 'Order saved.');
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Media reorder failed: ' . $e->getMessage());
    reorderResponse(500, 'error', 'Could not save the order. Reload the page and try again.');
}