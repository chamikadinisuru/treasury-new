<?php
/**
 * Public Real-Time Analytics Beacon Endpoint
 * Records visitor heartbeats and document download events.
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/analytics.php';

$type = trim((string)($_POST['type'] ?? $_GET['type'] ?? ''));
$page = trim((string)($_POST['page'] ?? $_GET['page'] ?? 'home'));
$label = trim((string)($_POST['label'] ?? $_GET['label'] ?? ''));

if (!in_array($type, ['heartbeat', 'download', 'view'], true)) {
    echo json_encode(['ok' => false]);
    exit;
}

try {
    $db = get_db_connection();
    nwp_record_analytics_event($db, $type, $page, $label);
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false]);
}
