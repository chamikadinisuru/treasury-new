<?php
/**
 * Core Helper Functions
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/translations.php';

function base_url($path = '') {
    // 1. If explicit BASE_URL is set in environment, use it
    $env_base = function_exists('env_val') ? env_val('BASE_URL') : getenv('BASE_URL');
    if ($env_base !== null && $env_base !== false && $env_base !== '') {
        $base = rtrim($env_base, '/');
    } else {
        // 2. Intelligent Auto-detection based on server request
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_starts_with($uri, '/treasury-new')) {
            $base = '/treasury-new';
        } else {
            $base = '';
        }
    }
    $path = ltrim($path, '/');
    return $path ? ($base ? "$base/$path" : "/$path") : ($base ?: '/');
}

function get_site_option($option_name, $default = '') {
    try {
        $db = get_db_connection();
        $stmt = $db->prepare("SELECT option_value FROM wp_options WHERE option_name = ? LIMIT 1");
        $stmt->execute([$option_name]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function get_all_categories() {
    try {
        $db = get_db_connection();
        
        // Ensure table exists
        $db->exec("CREATE TABLE IF NOT EXISTS `treasury_categories` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `category_key` VARCHAR(50) NOT NULL UNIQUE,
            `name` VARCHAR(100) NOT NULL,
            `name_si` VARCHAR(100) DEFAULT NULL,
            `name_ta` VARCHAR(100) DEFAULT NULL,
            `icon` VARCHAR(20) DEFAULT '📁',
            `display_order` INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Check if empty, seed default core categories
        $count = (int)$db->query("SELECT COUNT(*) FROM treasury_categories")->fetchColumn();
        if ($count === 0) {
            $defaults = [
                ['circular', 'Circular', 'චක්‍රලේඛ', 'சுற்றறிக்கை', '📜', 1],
                ['rate_book', 'Rate Book / Standard Code', 'මිල අනුපාත පොත් / සංග්‍රහ', 'விலை வீதப் புத்தகம்', '📖', 2],
                ['form', 'Application / Official Form', 'නිල ආකෘති පත්‍ර', 'படிவங்கள்', '📝', 3],
                ['gazette', 'Gazette / Statutory Report', 'ගැසට් පත්‍ර / වාර්තා', 'வர்த்தமானி', '⚖️', 4],
                ['payment', 'Payment Directive / Voucher', 'ගෙවීම් නියෝග / වවුචර', 'கொடுப்பனவுகள்', '💳', 5],
                ['rti', 'RTI Document / Form', 'තොරතුරු දැනගැනීමේ (RTI) ලේඛන / ආකෘති පත්‍ර', 'தகவல் அறியும் உரிமை (RTI) ஆவணங்கள்', '⚖️', 6]
            ];
            $stmt = $db->prepare("INSERT INTO treasury_categories (category_key, name, name_si, name_ta, icon, display_order) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($defaults as $d) {
                $stmt->execute($d);
            }
        } else {
            // Ensure RTI category is seeded even if table already has rows
            $rtiCheck = $db->prepare("SELECT id FROM treasury_categories WHERE category_key = 'rti'");
            $rtiCheck->execute();
            if (!$rtiCheck->fetch()) {
                $stmtRti = $db->prepare("INSERT INTO treasury_categories (category_key, name, name_si, name_ta, icon, display_order) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtRti->execute(['rti', 'RTI Document / Form', 'තොරතුරු දැනගැනීමේ (RTI) ලේඛන / ආකෘති පත්‍ර', 'தகவல் அறியும் உரிமை (RTI) ஆவணங்கள்', '⚖️', 6]);
            }
        }

        // Also check if treasury_downloads has any categories not yet in treasury_categories
        try {
            $extraCats = $db->query("SELECT DISTINCT category FROM treasury_downloads WHERE category IS NOT NULL AND category != ''")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($extraCats as $ec) {
                $check = $db->prepare("SELECT id FROM treasury_categories WHERE category_key = ?");
                $check->execute([$ec]);
                if (!$check->fetch()) {
                    $cName = ucwords(str_replace(['_', '-'], ' ', $ec));
                    $cIcon = '📁';
                    $cSi = $cName;
                    $cTa = $cName;
                    if ($ec === 'prints') {
                        $cIcon = '📖';
                        $cName = 'Prints';
                        $cSi = 'මුද්‍රණ';
                        $cTa = 'அச்சிடப்பட்ட வெளியீடுகள்';
                    } elseif ($ec === 'formats') {
                        $cIcon = '📝';
                        $cName = 'Formats';
                        $cSi = 'ආකෘති පත්‍ර';
                        $cTa = 'படிவங்கள்';
                    }
                    $stmtIns = $db->prepare("INSERT INTO treasury_categories (category_key, name, name_si, name_ta, icon, display_order) VALUES (?, ?, ?, ?, ?, 99)");
                    $stmtIns->execute([$ec, $cName, $cSi, $cTa, $cIcon]);
                }
            }
        } catch(Exception $e) {}

        return $db->query("SELECT * FROM treasury_categories ORDER BY display_order ASC, id ASC")->fetchAll();
    } catch (Exception $e) {
        return [
            ['id' => 1, 'category_key' => 'circular', 'name' => 'Circular', 'name_si' => 'චක්‍රලේඛ', 'name_ta' => 'சுற்றறிக்கை', 'icon' => '📜'],
            ['id' => 2, 'category_key' => 'rate_book', 'name' => 'Rate Book / Standard Code', 'name_si' => 'මිල අනුපාත පොත් / සංග්‍රහ', 'name_ta' => 'விலை வீதப் புத்தகம்', 'icon' => '📖'],
            ['id' => 3, 'category_key' => 'form', 'name' => 'Application / Official Form', 'name_si' => 'නිල ආකෘති පත්‍ර', 'name_ta' => 'படிவங்கள்', 'icon' => '📝'],
            ['id' => 4, 'category_key' => 'gazette', 'name' => 'Gazette / Statutory Report', 'name_si' => 'ගැසට් පත්‍ර / වාර්තා', 'name_ta' => 'வர்த்தமானி', 'icon' => '⚖️'],
            ['id' => 5, 'category_key' => 'payment', 'name' => 'Payment Directive / Voucher', 'name_si' => 'ගෙවීම් නියෝග / වවුචර', 'name_ta' => 'கொடுப்பனவுகள்', 'icon' => '💳']
        ];
    }
}

function get_all_downloads($category = null) {
    try {
        $db = get_db_connection();
        if ($category && $category !== 'all') {
            $stmt = $db->prepare("SELECT * FROM treasury_downloads WHERE category = ? ORDER BY issue_date DESC, id DESC");
            $stmt->execute([$category]);
        } else {
            $stmt = $db->query("SELECT * FROM treasury_downloads ORDER BY issue_date DESC, id DESC");
        }
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Fetch the latest featured circulars/downloads regardless of the current month
 */
function get_featured_monthly_downloads($limit = 3) {
    try {
        $db = get_db_connection();
        $limit = max(1, (int)$limit);

        $stmt = $db->prepare("SELECT * FROM treasury_downloads ORDER BY issue_date DESC, id DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Get localized Month and Year string according to current active language
 */
function get_localized_month_year($time = null, $lang = null) {
    if ($time === null) $time = time();
    if ($lang === null) $lang = get_current_lang();
    
    $m = (int)date('n', $time);
    $y = date('Y', $time);
    
    $months_si = [
        1 => 'ජනවාරි', 2 => 'පෙබරවාරි', 3 => 'මාර්තු', 4 => 'අප්‍රේල්',
        5 => 'මැයි', 6 => 'ජූනි', 7 => 'ජූලි', 8 => 'අගෝස්තු',
        9 => 'සැප්තැම්බර්', 10 => 'ඔක්තෝබර්', 11 => 'නොවැම්බර්', 12 => 'දෙසැම්බර්'
    ];
    $months_ta = [
        1 => 'ஜனவரி', 2 => 'பிப்ரவரி', 3 => 'மார்ச்', 4 => 'ஏப்ரல்',
        5 => 'மே', 6 => 'ஜூன்', 7 => 'ஜூலை', 8 => 'ஆகஸ்ட்',
        9 => 'செப்டம்பர்', 10 => 'அக்டோபர்', 11 => 'நவம்பர்', 12 => 'டிசம்பர்'
    ];
    
    if ($lang === 'si') {
        return ($months_si[$m] ?? date('F', $time)) . ' ' . $y;
    } elseif ($lang === 'ta') {
        return ($months_ta[$m] ?? date('F', $time)) . ' ' . $y;
    }
    return date('F Y', $time);
}

/**
 * Get all published RTI documents or official application forms
 */
function get_rti_downloads() {
    try {
        $db = get_db_connection();
        $stmt = $db->query("SELECT * FROM treasury_downloads WHERE (category = 'rti' OR ref_no LIKE '%RTI%' OR title LIKE '%RTI%') ORDER BY id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Get latest RTI download URL (fallback to default image if none)
 */
function get_latest_rti_file_url() {
    try {
        $db = get_db_connection();
        $stmt = $db->query("SELECT file_path FROM treasury_downloads WHERE (category = 'rti' OR ref_no LIKE '%RTI%' OR title LIKE '%RTI%') ORDER BY id DESC LIMIT 1");
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($doc['file_path'])) {
            return base_url($doc['file_path']);
        }
    } catch (Exception $e) {}
    return null;
}

function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Format bytes into human-readable size string
 */
function format_file_size($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    } elseif ($bytes >= 1024) {
        return round($bytes / 1024) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

/**
 * Compress, resize, and optimize images using PHP GD Library
 * Supports JPEG, PNG, WEBP, and GIF
 * 
 * @param string $sourcePath Path to source/temporary uploaded file
 * @param string $destinationPath Path where compressed image should be saved
 * @param int $maxDim Maximum width or height allowed (downscales proportionally)
 * @param int $quality Compression quality level (1-100, default 82)
 * @return bool True on success, false on failure
 */
function compress_image_gd($sourcePath, $destinationPath, $maxDim = 1600, $quality = 82) {
    if (!extension_loaded('gd') || !file_exists($sourcePath)) {
        return false;
    }

    $imageInfo = @getimagesize($sourcePath);
    if (!$imageInfo) {
        return false;
    }

    $origW = $imageInfo[0];
    $origH = $imageInfo[1];
    $mime = $imageInfo['mime'];

    // Create GD resource from original based on MIME type
    $srcImg = null;
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $srcImg = @imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $srcImg = @imagecreatefrompng($sourcePath);
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $srcImg = @imagecreatefromwebp($sourcePath);
            }
            break;
        case 'image/gif':
            $srcImg = @imagecreatefromgif($sourcePath);
            break;
    }

    if (!$srcImg) {
        return false;
    }

    // Calculate new dimensions preserving aspect ratio
    $newW = $origW;
    $newH = $origH;

    if ($origW > $maxDim || $origH > $maxDim) {
        if ($origW >= $origH) {
            $newW = $maxDim;
            $newH = (int)round(($origH / $origW) * $maxDim);
        } else {
            $newH = $maxDim;
            $newW = (int)round(($origW / $origH) * $maxDim);
        }
    }

    $dstImg = imagecreatetruecolor($newW, $newH);

    // Preserve transparency for PNG, WEBP, and GIF
    if ($mime === 'image/png' || $mime === 'image/webp' || $mime === 'image/gif') {
        imagealphablending($dstImg, false);
        imagesavealpha($dstImg, true);
        $transparent = imagecolorallocatealpha($dstImg, 255, 255, 255, 127);
        imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $transparent);
    }

    // High quality resampling with GD
    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

    // Save with GD compression based on target destination extension
    $saved = false;
    $destExt = strtolower(pathinfo($destinationPath, PATHINFO_EXTENSION));

    // Ensure parent directory exists
    $parentDir = dirname($destinationPath);
    if (!is_dir($parentDir)) {
        mkdir($parentDir, 0777, true);
    }

    if ($destExt === 'png') {
        // PNG compression level 0 (none) to 9 (max compression)
        $saved = imagepng($dstImg, $destinationPath, 8);
    } elseif ($destExt === 'webp' && function_exists('imagewebp')) {
        $saved = imagewebp($dstImg, $destinationPath, $quality);
    } else {
        // Default to high quality compressed JPEG
        $saved = imagejpeg($dstImg, $destinationPath, $quality);
    }

    imagedestroy($srcImg);
    imagedestroy($dstImg);

    return $saved;
}
