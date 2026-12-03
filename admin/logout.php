<?php
/**
 * Staff & Admin Logout
 */
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

unset($_SESSION['admin_user']);
@session_destroy();

header('Location: ' . base_url('admin/login.php'));
exit;
