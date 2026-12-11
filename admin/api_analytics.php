<?php
/**
 * Admin Real-Time Analytics JSON Endpoint
 * Polled by Admin Dashboard to update website views, usage, downloads, and engagement live.
 */
session_start();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (empty($_SESSION['admin_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/analytics.php';

try {
    $db = get_db_connection();
    $data = nwp_get_live_analytics($db);
    echo json_encode(['success' => true, 'data' => $data]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Analytics error']);
}
