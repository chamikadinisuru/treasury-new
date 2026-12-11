<?php
if (isset($_GET['live_div_hash'])) {
    require_once __DIR__ . '/config/db.php';
    require_once __DIR__ . '/includes/functions.php';
    $lang = get_current_lang();
    $div_details = get_divisions_detail_data();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['hash' => md5(json_encode($div_details) . '|' . $lang)]);
    exit;
}
$_GET['page'] = 'divisions';
require_once __DIR__ . '/index.php';
