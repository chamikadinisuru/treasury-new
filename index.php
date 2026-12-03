<?php
/**
 * Main Front Controller
 * Wayamba Provincial Treasury Official Portal
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$db = get_db_connection();

$page = $_GET['page'] ?? 'home';
$allowed_pages = ['home', 'about', 'divisions', 'downloads', 'rti', 'contact'];

if (!in_array($page, $allowed_pages)) {
    $page = 'home';
}

$current_page = $page;

// Render Layout
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/pages/' . $page . '.php';
require_once __DIR__ . '/includes/footer.php';
