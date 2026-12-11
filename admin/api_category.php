<?php
/**
 * Category Management API Endpoint
 * Handles category creation, deletion, and listing
 */
session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Auth check - ensure admin is logged in
if (empty($_SESSION['admin_user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit;
}

$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add_category';

    // 1. DELETE CATEGORY
    if ($action === 'delete_category') {
        $cat_key = trim($_POST['category_key'] ?? '');
        if (empty($cat_key)) {
            echo json_encode(['success' => false, 'message' => 'Category key is required.']);
            exit;
        }

        try {
            // Delete from treasury_categories
            $del = $db->prepare("DELETE FROM treasury_categories WHERE category_key = ?");
            $del->execute([$cat_key]);

            // Move any documents in the deleted category to 'circular' (or 'general' if 'circular' was deleted)
            $fallbackCat = (strtolower($cat_key) === 'circular') ? 'general' : 'circular';
            $upd = $db->prepare("UPDATE treasury_downloads SET category = ? WHERE category = ?");
            $upd->execute([$fallbackCat, $cat_key]);

            echo json_encode([
                'success' => true,
                'message' => 'Category deleted successfully!',
                'deleted_key' => $cat_key
            ]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // 2. ADD / UPDATE CATEGORY
    $cat_id_in   = (int)($_POST['category_id'] ?? 0);
    $cat_name    = trim($_POST['category_name'] ?? '');
    $cat_name_si = trim($_POST['category_name_si'] ?? '');
    $cat_name_ta = trim($_POST['category_name_ta'] ?? '');
    $cat_icon    = trim($_POST['category_icon'] ?? '📁');
    $cat_key     = trim($_POST['category_key'] ?? '');

    if (empty($cat_name)) {
        echo json_encode(['success' => false, 'message' => 'Category Name is required.']);
        exit;
    }

    if (empty($cat_key)) {
        $cat_key = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $cat_name));
        $cat_key = trim($cat_key, '_');
    } else {
        $cat_key = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', $cat_key));
        $cat_key = trim($cat_key, '_');
    }

    if (empty($cat_key)) {
        $cat_key = 'cat_' . time();
    }

    if (empty($cat_name_si)) $cat_name_si = $cat_name;
    if (empty($cat_name_ta)) $cat_name_ta = $cat_name;
    if (empty($cat_icon)) $cat_icon = '📁';

    try {
        // Ensure table exists
        get_all_categories();

        $is_update = false;
        if ($cat_id_in > 0) {
            $stmtById = $db->prepare("SELECT * FROM treasury_categories WHERE id = ?");
            $stmtById->execute([$cat_id_in]);
            $existing = $stmtById->fetch();
            if ($existing) {
                $is_update = true;
                $cat_key = $existing['category_key'];
                $upd = $db->prepare("UPDATE treasury_categories SET name = ?, name_si = ?, name_ta = ?, icon = ? WHERE id = ?");
                $upd->execute([$cat_name, $cat_name_si, $cat_name_ta, $cat_icon, $existing['id']]);
                $cat_id = $existing['id'];
            }
        }

        if (!$is_update) {
            // Check if category_key already exists
            $stmt = $db->prepare("SELECT * FROM treasury_categories WHERE category_key = ?");
            $stmt->execute([$cat_key]);
            $existing = $stmt->fetch();

            if ($existing) {
                $is_update = true;
                $upd = $db->prepare("UPDATE treasury_categories SET name = ?, name_si = ?, name_ta = ?, icon = ? WHERE id = ?");
                $upd->execute([$cat_name, $cat_name_si, $cat_name_ta, $cat_icon, $existing['id']]);
                $cat_id = $existing['id'];
            } else {
                $maxOrd = (int)$db->query("SELECT MAX(display_order) FROM treasury_categories")->fetchColumn();
                $ins = $db->prepare("INSERT INTO treasury_categories (category_key, name, name_si, name_ta, icon, display_order) VALUES (?, ?, ?, ?, ?, ?)");
                $ins->execute([$cat_key, $cat_name, $cat_name_si, $cat_name_ta, $cat_icon, $maxOrd + 1]);
                $cat_id = $db->lastInsertId();
            }
        }

        echo json_encode([
            'success' => true,
            'updated' => $is_update,
            'message' => $is_update ? 'Category updated successfully!' : 'Category saved successfully!',
            'category' => [
                'id' => (int)$cat_id,
                'category_key' => $cat_key,
                'name' => $cat_name,
                'name_si' => $cat_name_si,
                'name_ta' => $cat_name_ta,
                'icon' => $cat_icon
            ]
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// GET request - return all categories
try {
    $cats = get_all_categories();
    echo json_encode(['success' => true, 'categories' => $cats]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>