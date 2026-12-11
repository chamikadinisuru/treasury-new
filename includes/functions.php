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
                ['gazette', 'Gazette / Statutory Report', 'ගැසට් පත්‍ර / වාර්‍තා', 'வர்த்தமானி', '⚖️', 4],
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
            ['id' => 4, 'category_key' => 'gazette', 'name' => 'Gazette / Statutory Report', 'name_si' => 'ගැසට් පත්‍ර / වාර්‍තා', 'name_ta' => 'வர்த்தமானி', 'icon' => '⚖️'],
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
        1 => 'ජනවාරි', 2 => 'පෙබරවාරි', 3 => 'මාර්‍තු', 4 => 'අප්‍රේල්',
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

/**
 * Check if a download category requires PIN verification before public download
 */
function is_protected_download_category($category) {
    $cat = strtolower(trim((string)$category));
    return $cat === 'treasury_print';
}

/**
 * Retrieve the configured PIN for protected Treasury Print downloads
 */
function get_treasury_print_pin() {
    $envPin = env_val('TREASURY_PRINT_PIN', '2026');
    return ($envPin !== null && $envPin !== '') ? (string)$envPin : '2026';
}

/**
 * Ensure treasury_institutions table & treasury_downloads.institution_code column exist,
 * and seed all 28 NWP institutions with bcrypt-hashed unique access codes.
 */
function ensure_treasury_institutions_table() {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    try {
        $db = get_db_connection();
        $db->exec("CREATE TABLE IF NOT EXISTS `treasury_institutions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `inst_code` VARCHAR(10) NOT NULL UNIQUE,
            `name_si` VARCHAR(500) NOT NULL,
            `page_range` VARCHAR(20) DEFAULT NULL,
            `code_hash` VARCHAR(255) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Ensure institution_code column exists on treasury_downloads
        $colChk = $db->query("SHOW COLUMNS FROM `treasury_downloads` LIKE 'institution_code'");
        if ($colChk && $colChk->rowCount() === 0) {
            $db->exec("ALTER TABLE `treasury_downloads` ADD COLUMN `institution_code` VARCHAR(10) DEFAULT NULL AFTER `division_id`");
        }

        // Ensure name_en and name_ta columns exist on treasury_institutions
        $colEn = $db->query("SHOW COLUMNS FROM `treasury_institutions` LIKE 'name_en'");
        if ($colEn && $colEn->rowCount() === 0) {
            $db->exec("ALTER TABLE `treasury_institutions` ADD COLUMN `name_en` VARCHAR(500) DEFAULT NULL AFTER `name_si`");
        }
        $colTa = $db->query("SHOW COLUMNS FROM `treasury_institutions` LIKE 'name_ta'");
        if ($colTa && $colTa->rowCount() === 0) {
            $db->exec("ALTER TABLE `treasury_institutions` ADD COLUMN `name_ta` VARCHAR(500) DEFAULT NULL AFTER `name_en`");
        }

        $inst_translations = [
            '201' => ['Governor of North Western Province', 'வடமேல் மாகாண ஆளுநர்'],
            '202' => ['North Western Provincial Council', 'வடமேல் மாகாண சபை'],
            '203' => ['North Western Provincial Public Service Commission', 'வடமேல் மாகாண அரச சேவை ஆணைக்குழு'],
            '210' => ['Provincial Ministry of Chief Minister, Finance & Planning, Engineering Services, Law & Order, Education, Local Government & Provincial Administration, Economic Promotion, Environment, Water Supply & Drainage and Tourism', 'முதலமைச்சர் மற்றும் நிதி, திட்டமிடல், பொறியியல் சேவைகள், சட்டம் மற்றும் ஒழுங்கு, கல்வி, உள்ளூராட்சி மற்றும் மாகாண நிர்வாகம், பொருளாதார மேம்பாடு, சுற்றாடல், நீர் வழங்கல் மற்றும் வடிகாலமைப்பு மற்றும் சுற்றுலா ஆகியவற்றிற்கான மாகாண அமைச்சு'],
            '211' => ['Department of Local Government - NWP', 'வடமேல் மாகாண உள்ளூராட்சித் திணைக்களம்'],
            '212' => ['Department of Engineering Services - NWP', 'வடமேல் மாகாண பொறியியல் சேவைகள் திணைக்களம்'],
            '213' => ['Department of Education - NWP', 'வடமேல் மாகாண கல்வித் திணைக்களம்'],
            '220' => ['Provincial Ministry of Co-operative Development & Trade, Land, Power & Energy, Sports & Youth Affairs, Cultural & Arts Affairs and Information Technology', 'வடமேல் மாகாண கூட்டுறவு அபிவிருத்தி மற்றும் வர்த்தகம், காணி, மின்சாரம் மற்றும் எரிசக்தி, விளையாட்டு மற்றும் இளைஞர் விவகாரம், கலாச்சார மற்றும் கலை விவகாரம் மற்றும் தகவல் தொழில்நுட்ப விவகாரங்களுக்கான மாகாண அமைச்சு'],
            '221' => ['Department of Co-operative Development - NWP', 'வடமேல் மாகாண கூட்டுறவு அபிவிருத்தித் திணைக்களம்'],
            '222' => ['Department of Land Commissioner - NWP', 'வடமேல் மாகாண காணி ஆணையாளர் திணைக்களம்'],
            '230' => ['Provincial Ministry of Health, Indigenous Medicine, Social Welfare, Probation & Child Care Services, Women Affairs and Provincial Administration', 'வடமேல் மாகாண சுகாதாரம், சுதேச மருத்துவம், சமூக நலன்புரி, நன்னடத்தை மற்றும் சிறுவர் பராமரிப்பு சேவைகள், மகளிர் விவகாரம் மற்றும் மாகாண நிர்வாகத்திற்கான மாகாண அமைச்சு'],
            '231' => ['Department of Health Services - NWP', 'வடமேல் மாகாண சுகாதார சேவைகள் திணைக்களம்'],
            '232' => ['Department of Ayurveda - NWP', 'வடமேல் மாகாண ஆயுர்வேதத் திணைக்களம்'],
            '233' => ['Department of Social Services - NWP', 'வடமேல் மாகாண சமூக சேவைகள் திணைக்களம்'],
            '234' => ['Department of Probation and Child Care Services - NWP', 'வடமேல் மாகாண நன்னடத்தை மற்றும் சிறுவர் பராமரிப்பு சேவைகள் திணைக்களம்'],
            '240' => ['Provincial Ministry of Roads, Transport, Housing & Construction, Industries and Rural Development', 'வடமேல் மாகாண வீதிகள், போக்குவரத்து, வீடமைப்பு மற்றும் நிர்மாணம், கைத்தொழில் மற்றும் கிராமிய அபிவிருத்தி விவகாரங்களுக்கான மாகாண அமைச்சு'],
            '241' => ['Department of Road Development - NWP', 'வடமேல் மாகாண வீதி அபிவிருத்தித் திணைக்களம்'],
            '242' => ['Department of Housing and Construction - NWP', 'வடமேல் மாகாண வீடமைப்பு மற்றும் நிர்மாணத் திணைக்களம்'],
            '243' => ['Department of Industrial Development - NWP', 'வடமேல் மாகாண கைத்தொழில் அபிவிருத்தித் திணைக்களம்'],
            '244' => ['Department of Rural Development - NWP', 'வடமேல் மாகாண கிராமிய அபிவிருத்தித் திணைக்களம்'],
            '250' => ['Provincial Ministry of Agriculture, Irrigation, Fisheries, Animal Production and Agrarian Development', 'வடமேல் மாகாண விவசாயம், நீர்ப்பாசனம், கடற்றொழில், கால்நடை உற்பத்தி மற்றும் கமநல அபிவிருத்தி விவகாரங்களுக்கான மாகாண அமைச்சு'],
            '251' => ['Department of Agriculture - NWP', 'வடமேல் மாகாண விவசாயத் திணைக்களம்'],
            '252' => ['Department of Animal Production and Health - NWP', 'வடமேல் மாகாண கால்நடை உற்பத்தி மற்றும் சுகாதாரத் திணைக்களம்'],
            '253' => ['Department of Irrigation - NWP', 'வடமேல் மாகாண நீர்ப்பாசனத் திணைக்களம்'],
            '260' => ['Chief Secretary\'s Office - NWP', 'வடமேல் மாகாண பிரதான செயலாளர் அலுவலகம்'],
            '261' => ['Department of Internal Audit - NWP', 'வடமேல் மாகாண உள் தணிக்கைத் திணைக்களம்'],
            '262' => ['Department of Administration, Plan Implementation and Monitoring - NWP', 'வடமேல் மாகாண நிர்வாகம், திட்டமிடல் மற்றும் நடைமுறைப்படுத்தல் திணைக்களம்'],
            '263' => ['Department of Planning - NWP', 'வடமேல் மாகாண திட்டமிடல் திணைக்களம்'],
            '264' => ['Advance Account Activities', 'முற்பணக் கணக்கு நடவடிக்கைகள்'],
        ];

        $count = (int)$db->query("SELECT COUNT(*) FROM `treasury_institutions`")->fetchColumn();
        if ($count === 0) {
            $institutions = [
                ['201', 'වයඹ ආණ්ඩුකාරවරයා', '01-08', 'LC-201-A7'],
                ['202', 'වයඹ පළාත් සභාව', '09-14', 'LC-202-K4'],
                ['203', 'වයඹ පළාත් රාජ්‍ය සේවා කොමිෂන් සභාව', '15-19', 'LC-203-M9'],
                ['210', 'වයඹ ප්‍රධාන අමාත්‍ය හා මුදල් හා ක්‍රමසම්පාදන, ඉංජිනේරු සේවා, නීතිය හා සාමය, අධ්‍යාපන, පළාත් පාලන හා පළාත් පරිපාලන, ආර්‍ථික ප්‍රවර්‍ධන, පරිසර කටයුතු, ජල සම්පාදන හා ජලාපවහන සහ සංචාරක කටයුතු පිළිබඳ පළාත් අමාත්‍යාංශය', '21-45', 'LC-210-P6'],
                ['211', 'වයඹ පළාත් පාලන දෙපාර්‍තමේන්තුව', '47-52', 'LC-211-R3'],
                ['212', 'වයඹ පළාත් ඉංජිනේරු දෙපාර්‍තමේන්තුව', '53-59', 'LC-212-B8'],
                ['213', 'වයඹ පළාත් අධ්‍යාපන දෙපාර්‍තමේන්තුව', '61-77', 'LC-213-X5'],
                ['220', 'වයඹ පළාත් සමුපකාර සංවර්‍ධන හා වෙළඳ, ඉඩම්, විදුලි බල හා බලශක්ති, ක්‍රීඩා හා යෞවන කටයුතු, සංස්කෘතික හා කලා කටයුතු සහ තොරතුරු තාක්ෂණ කටයුතු පිළිබඳ පළාත් අමාත්‍යාංශය', '79-99', 'LC-220-D2'],
                ['221', 'වයඹ පළාත් සමුපකාර සංවර්‍ධන දෙපාර්‍තමේන්තුව', '101-106', 'LC-221-N7'],
                ['222', 'වයඹ පළාත් ඉඩම් කොමසාරිස් දෙපාර්‍තමේන්තුව', '107-112', 'LC-222-F4'],
                ['230', 'වයඹ පළාත් සෞඛ්‍ය, දේශීය වෛද්‍ය, සමාජ සුබසාධන, පරිවාස හා ළමාරක්ෂක සේවා, කාන්තා කටයුතු හා පළාත් පරිපාලන පිළිබඳ පළාත් අමාත්‍යාංශය', '113-132', 'LC-230-H9'],
                ['231', 'වයඹ පළාත් සෞඛ්‍ය සේවා දෙපාර්‍තමේන්තුව', '133-142', 'LC-231-W3'],
                ['232', 'වයඹ පළාත් ආයුර්‍වේද දෙපාර්‍තමේන්තුව', '143-151', 'LC-232-C6'],
                ['233', 'වයඹ පළාත් සමාජ සේවා දෙපාර්‍තමේන්තුව', '153-159', 'LC-233-J8'],
                ['234', 'වයඹ පළාත් පරිවාස හා ළමාරක්ෂක සේවා දෙපාර්‍තමේන්තුව', '161-167', 'LC-234-Q5'],
                ['240', 'වයඹ පළාත් මාර්‍ග, ප්‍රවාහන, නිවාස හා ඉදිකිරීම්, කර්‍මාන්ත සහ ග්‍රාම සංවර්‍ධන කටයුතු පිළිබඳ පළාත් අමාත්‍යාංශය', '169-185', 'LC-240-E7'],
                ['241', 'වයඹ පළාත් මාර්‍ග සංවර්‍ධන දෙපාර්‍තමේන්තුව', '187-193', 'LC-241-V2'],
                ['242', 'වයඹ පළාත් නිවාස හා ඉදිකිරීම් දෙපාර්‍තමේන්තුව', '195-198', 'LC-242-G9'],
                ['243', 'වයඹ පළාත් කර්‍මාන්ත සංවර්‍ධන දෙපාර්‍තමේන්තුව', '199-205', 'LC-243-Y4'],
                ['244', 'වයඹ පළාත් ග්‍රාම සංවර්‍ධන දෙපාර්‍තමේන්තුව', '207-210', 'LC-244-L6'],
                ['250', 'වයඹ පළාත් කෘෂිකර්‍ම, වාරිමාර්‍ග, ධීවර, සත්ව නිෂ්පාදන හා ගොවිජන සංවර්‍ධන කටයුතු පිළිබඳ පළාත් අමාත්‍යාංශය', '211-230', 'LC-250-S8'],
                ['251', 'වයඹ පළාත් කෘෂිකර්‍ම දෙපාර්‍තමේන්තුව', '231-237', 'LC-251-A3'],
                ['252', 'වයඹ පළාත් සත්ව නිෂ්පාදන හා සෞඛ්‍ය දෙපාර්‍තමේන්තුව', '239-247', 'LC-252-T5'],
                ['253', 'වයඹ පළාත් වාරිමාර්‍ග දෙපාර්‍තමේන්තුව', '249-255', 'LC-253-Z7'],
                ['260', 'වයඹ ප්‍රධාන ලේකම් කාර්‍යාලය', '257-267', 'LC-260-B4'],
                ['261', 'වයඹ පළාත් අභ්‍යන්තර විගණන දෙපාර්‍තමේන්තුව', '269-272', 'LC-261-U9'],
                ['262', 'වයඹ පළාත් පරිපාලන, සැලසුම් සම්පාදන හා ක්‍රියාත්මක කිරීමේ දෙපාර්‍තමේන්තුව', '273-280', 'LC-262-D6'],
                ['263', 'වයඹ පළාත් ක්‍රමසම්පාදන දෙපාර්‍තමේන්තුව', '281-285', 'LC-263-P2'],
                ['264', 'අත්තිකාරම් ගිණුම් කටයුතු', '-', 'LC-264-K8'],
            ];

            $ins = $db->prepare("INSERT INTO `treasury_institutions` (`inst_code`, `name_si`, `name_en`, `name_ta`, `page_range`, `code_hash`) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($institutions as $row) {
                $hash = password_hash($row[3], PASSWORD_DEFAULT);
                $tr = $inst_translations[$row[0]] ?? [$row[1], $row[1]];
                $ins->execute([$row[0], $row[1], $tr[0], $tr[1], $row[2], $hash]);
            }
        } else {
            // Ensure 264 is added if table was already seeded with 28 rows
            $chk264 = $db->prepare("SELECT id FROM `treasury_institutions` WHERE inst_code = '264' LIMIT 1");
            $chk264->execute();
            if (!$chk264->fetch()) {
                $ins264 = $db->prepare("INSERT INTO `treasury_institutions` (`inst_code`, `name_si`, `name_en`, `name_ta`, `page_range`, `code_hash`) VALUES (?, ?, ?, ?, ?, ?)");
                $ins264->execute(['264', 'අත්තිකාරම් ගිණුම් කටයුතු', $inst_translations['264'][0], $inst_translations['264'][1], '-', password_hash('LC-264-K8', PASSWORD_DEFAULT)]);
            }

            // Backfill missing EN / TA translations on existing rows
            $missing = $db->query("SELECT COUNT(*) FROM `treasury_institutions` WHERE name_en IS NULL OR name_en = '' OR name_ta IS NULL OR name_ta = ''")->fetchColumn();
            if ((int)$missing > 0) {
                $upd = $db->prepare("UPDATE `treasury_institutions` SET name_en = ?, name_ta = ? WHERE inst_code = ?");
                foreach ($inst_translations as $code => $tr) {
                    $upd->execute([$tr[0], $tr[1], $code]);
                }
            }
        }
    } catch (Exception $e) {
        // Silent fail to avoid breaking public rendering if DB unavailable
    }
}

/**
 * Fetch all NWP institutions (without exposing code_hash)
 */
function get_all_treasury_institutions() {
    ensure_treasury_institutions_table();
    try {
        $db = get_db_connection();
        return $db->query("SELECT id, inst_code, name_si, name_en, name_ta, page_range FROM `treasury_institutions` ORDER BY CAST(inst_code AS UNSIGNED) ASC")->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Return localized institution name for the active language
 */
function get_localized_institution_name($inst, $lang = null) {
    if ($lang === null) {
        $lang = get_current_lang();
    }
    if ($lang === 'en' && !empty($inst['name_en'])) {
        return $inst['name_en'];
    }
    if ($lang === 'ta' && !empty($inst['name_ta'])) {
        return $inst['name_ta'];
    }
    return $inst['name_si'] ?? ($inst['name_en'] ?? '');
}

/**
 * Verify entered unique code against the document's assigned institution hash
 */
function verify_treasury_print_code($doc, $enteredCode) {
    ensure_treasury_institutions_table();
    $code = strtoupper(trim((string)$enteredCode));
    if ($code === '') return false;

    $instCode = trim((string)($doc['institution_code'] ?? ''));
    if ($instCode !== '') {
        try {
            $db = get_db_connection();
            $stmt = $db->prepare("SELECT code_hash FROM `treasury_institutions` WHERE inst_code = ? LIMIT 1");
            $stmt->execute([$instCode]);
            $hash = $stmt->fetchColumn();
            if ($hash && password_verify($code, $hash)) {
                return true;
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    // Legacy fallback for Treasury Print docs without an assigned institution
    return hash_equals(strtoupper(get_treasury_print_pin()), $code);
}

/**
 * Normalize Sinhala Rephaya (ර + ් + ZWJ + consonant) so Iskoola Pota renders it properly.
 */
function nwp_fix_sinhala_rephaya($text) {
    $text = (string)$text;
    if ($text === '') return '';
    $text = preg_replace(
        '/\x{0DBB}\x{0DCA}(?!\x{200D})([\x{0D9C}\x{0D9D}\x{0DA2}\x{0DAB}\x{0DAD}\x{0DAE}\x{0DB0}\x{0DB7}\x{0DB8}\x{0DBA}\x{0DC0}\x{0DC1}\x{0DC2}])/u',
        "\u{0DBB}\u{0DCA}\u{200D}$1",
        $text
    ) ?? $text;
    return preg_replace(
        '/\x{0DBB}\x{0DCA}(?![\x{200C}\x{200D}])([\x{0DBD}\x{0DA7}])/u',
        "\u{0DBB}\u{0DCA}\u{200C}$1",
        $text
    ) ?? $text;
}

/**
 * Server-side text translation helper (Google GTX + MyMemory fallback)
 * Ensures newly uploaded documents always save Sinhala, Tamil & English translations.
 */
function nwp_server_translate($text, $srcLang = 'auto', $targetLang = 'si') {
    $text = trim((string)$text);
    if ($text === '') return '';

    $hasSi = (bool)preg_match('/[\x{0D80}-\x{0DFF}]/u', $text);
    $hasTa = (bool)preg_match('/[\x{0B80}-\x{0BFF}]/u', $text);
    if ($targetLang === 'si' && $hasSi) return nwp_fix_sinhala_rephaya($text);
    if ($targetLang === 'ta' && $hasTa) return $text;
    if ($targetLang === 'en' && !$hasSi && !$hasTa) return $text;

    if ($srcLang === 'auto') {
        $srcLang = $hasSi ? 'si' : ($hasTa ? 'ta' : 'en');
    }

    // 1. Google GTX endpoint
    $gtxUrl = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=' . urlencode($srcLang) . '&tl=' . urlencode($targetLang) . '&dt=t&q=' . urlencode($text);
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($gtxUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0',
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $raw = @file_get_contents($gtxUrl, false, $ctx);
    }

    if ($raw !== false) {
        $data = json_decode($raw, true);
        if (is_array($data) && !empty($data[0])) {
            $out = '';
            foreach ($data[0] as $seg) {
                if (!empty($seg[0])) $out .= $seg[0];
            }
            $out = trim($out);
            if ($out !== '' && $out !== $text) return ($targetLang === 'si') ? nwp_fix_sinhala_rephaya($out) : $out;
        }
    }

    // 2. MyMemory fallback
    $memUrl = 'https://api.mymemory.translated.net/get?q=' . urlencode($text) . '&langpair=' . urlencode($srcLang . '|' . $targetLang);
    $raw2 = false;
    if (function_exists('curl_init')) {
        $ch2 = curl_init($memUrl);
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw2 = curl_exec($ch2);
        curl_close($ch2);
    } else {
        $ctx2 = stream_context_create(['http' => ['timeout' => 3]]);
        $raw2 = @file_get_contents($memUrl, false, $ctx2);
    }

    if ($raw2 !== false) {
        $data2 = json_decode($raw2, true);
        $out2 = trim((string)($data2['responseData']['translatedText'] ?? ''));
        if ($out2 !== '' && $out2 !== $text) return ($targetLang === 'si') ? nwp_fix_sinhala_rephaya($out2) : $out2;
    }

    return ($targetLang === 'si') ? nwp_fix_sinhala_rephaya($text) : $text;
}

/**
 * Default Website Settings (Social Media, Contact Info, RTI, Portal Links & Map)
 */
function get_default_site_settings(): array {
    return [
        // Social Media & Messaging
        'social_facebook'        => 'https://facebook.com',
        'social_whatsapp'        => '',
        'social_twitter'         => 'https://twitter.com',
        'social_instagram'       => 'https://instagram.com',
        'social_linkedin'        => 'https://linkedin.com',
        'social_youtube'         => '',
        // Contact & Office Details
        'contact_phone'          => '+94 (037) 222 3000 / +94 (037) 222 4500',
        'contact_fax'            => '+94 (037) 222 2345',
        'contact_email'          => 'treasury@nw.gov.lk',
        'contact_email_secondary'=> 'info@treasurynwp.gov.lk',
        'citizen_hotline'        => '1919',
        // RTI Officer Contact
        'rti_officer_phone'      => '+94 (037) 222 3000 / +94 (037) 222 4501',
        'rti_officer_email'      => 'rti@treasurynwp.gov.lk',
        // Map & Portal Quick Links
        'map_open_url'           => 'https://maps.google.com/?q=North+Western+Provincial+Council+Complex+Kurunegala',
        'map_embed_url'          => 'https://maps.google.com/maps?q=North%20Western%20Provincial%20Council%20Complex,%20Kurunegala&t=&z=14&ie=UTF8&iwloc=&output=embed',
        'link_prov_portal'       => 'http://www.nw.gov.lk',
        'link_gov_office'        => 'http://www.governor.nw.gov.lk',
        'link_chief_min'         => '#',
        'link_council_sec'       => '#',
        'link_prov_cab'          => '#',
        'link_chief_sec'         => 'http://www.cs.nw.gov.lk',
    ];
}

function ensure_treasury_settings_table(): void {
    static $ensured = false;
    if ($ensured) return;
    $ensured = true;
    try {
        $db = get_db_connection();
        $db->exec("CREATE TABLE IF NOT EXISTS `treasury_settings` (
            `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
            `setting_value` TEXT NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $defaults = get_default_site_settings();
        $ins = $db->prepare("INSERT IGNORE INTO `treasury_settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
        foreach ($defaults as $k => $v) {
            $ins->execute([$k, $v]);
        }
    } catch (Exception $e) {
        // Silent fail if DB unavailable
    }
}

function get_site_settings(bool $forceRefresh = false): array {
    static $cache = null;
    if ($cache !== null && !$forceRefresh) {
        return $cache;
    }
    $settings = get_default_site_settings();
    ensure_treasury_settings_table();
    try {
        $db = get_db_connection();
        $rows = $db->query("SELECT setting_key, setting_value FROM `treasury_settings`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $settings[$r['setting_key']] = (string)($r['setting_value'] ?? '');
        }
    } catch (Exception $e) {
        // Fallback to defaults
    }
    $cache = $settings;
    return $cache;
}

function get_site_setting(string $key, string $default = ''): string {
    $all = get_site_settings();
    return array_key_exists($key, $all) ? (string)$all[$key] : $default;
}

function nwp_format_whatsapp_url(string $input): string {
    $input = trim($input);
    if ($input === '') return '';
    if (preg_match('#^https?://#i', $input)) {
        return $input;
    }
    $digits = preg_replace('/\D+/', '', $input);
    if ($digits === '') return '';
    if (str_starts_with($digits, '0') && strlen($digits) === 10) {
        $digits = '94' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits;
}

function get_default_divisions_detail_data(): array {
    return [
        [
            'id' => 'budget',
            'badge' => '01',
            'badge_bg' => '',
            'tab_icon' => '📊',
            'tab_label' => [
                'en' => 'Budget Department',
                'si' => 'අයවැය දෙපාර්‍තමේන්තුව',
                'ta' => 'வரவுசெலவுத் திட்டம்',
            ],
            'title' => [
                'en' => 'Budget Department',
                'si' => 'අයවැය දෙපාර්‍තමේන්තුව',
                'ta' => 'வரவுசெலவுத் திட்டத் திணைக்களம்',
            ],
            'sub' => [
                'en' => 'Annual estimates, appropriation statutes & resource allocation',
                'si' => 'වාර්‍ෂික ඇස්තමේන්තු, විසර්‍ජන ප්‍රඥප්ති හා ප්‍රතිපාදන කළමනාකරණය',
                'ta' => 'வருடாந்த மதிப்பீடுகள் மற்றும் நிதி ஒதுக்கீடுகள்',
            ],
            'intro' => [
                'en' => 'The Budget Division prepares and implements the annual financial plan of the North Western Provincial Council. Key responsibilities include:',
                'si' => 'අයවැය අංශය මගින් වයඹ පළාත් සභාවේ වාර්‍ෂික මූල්‍ය සැලැස්ම සකස් කිරීම හා ක්‍රියාත්මක කිරීම සිදු කෙරේ. මෙහි ප්‍රධාන කාර්‍යයන්:',
                'ta' => 'வரவுசெலவுத் திட்டப் பிரிவு வடமேல் மாகாண சபையின் வருடாந்த நிதித் திட்டத்தை தயாரித்து செயல்படுத்துகிறது:',
            ],
            'items' => [
                [
                    'en' => 'Calling, analyzing, and synthesizing annual budget estimates of provincial ministries and departments.',
                    'si' => 'පළාත් අමාත්‍යාංශ හා දෙපාර්‍තමේන්තුවල වාර්‍ෂික අයවැය ඇස්තමේන්තු කැඳවීම, විශ්ලේෂණය හා සම්පාදනය.',
                    'ta' => 'மாகாண அமைச்சுக்கள் மற்றும் திணைக்களங்களின் வருடாந்த வரவுசெலவுத் திட்ட மதிப்பீடுகளைப் பெறுதல் மற்றும் தொகுத்தல்.',
                ],
                [
                    'en' => 'Drafting the Annual Appropriation Statute and facilitating its submission to the Provincial Council.',
                    'si' => 'වාර්‍ෂික විසර්‍ජන ප්‍රඥප්තිය කෙටුම්පත් කිරීම හා ගරු පළාත් සභාව වෙත ඉදිරිපත් කිරීමට කටයුතු සම්පාදනය.',
                    'ta' => 'வருடாந்த ஒதுக்கீட்டுச் சட்டத்தை வரைந்து மாகாண சபைக்கு சமர்ப்பித்தல்.',
                ],
                [
                    'en' => 'Investigating and granting approvals for supplementary estimates and resource reallocations (Virement Procedure).',
                    'si' => 'පරිපූරක ඇස්තමේන්තු හා ප්‍රතිපාදන මාරු කිරීම් (Virement Procedure) විමර්‍ශනය හා අනුමැතිය ලබාදීම.',
                    'ta' => 'மேலதிக மதிப்பீடுகள் மற்றும் நிதிப் பரிமாற்றங்களை ஆய்வு செய்து ஒப்புதல் அளித்தல்.',
                ],
                [
                    'en' => 'Determining recurrent and capital expenditures and managing fund allocations.',
                    'si' => 'පුනරාවර්‍තන හා ප්‍රාග්ධන වියදම් තීරණය කිරීම හා මුදල් වෙන්කිරීම් කළමනාකරණය.',
                    'ta' => 'மீளும் மற்றும் மூலதனச் செலவினங்களைத் தீர்மானித்தல் மற்றும் நிதியை நிர்வகித்தல்.',
                ],
                [
                    'en' => 'Budget monitoring, fiscal data compilation, analysis, and inter-departmental budget discussions.',
                    'si' => 'අයවැය කළමනාකරණය හා පාලනය, අයවැය දත්ත රැස් කිරීම හා විශ්ලේෂණය.',
                    'ta' => 'வரவுசெலவுத் திட்ட தரவு சேகரிப்பு, பகுப்பாய்வு மற்றும் வரவுசெலவுத் திட்டக் குழுக்கள்.',
                ],
                [
                    'en' => 'Aligning budgetary plans with national policy priorities and macroeconomic guidelines.',
                    'si' => 'ජාතික ප්‍රතිපත්ති ප්‍රමුඛතා හා සැළසුම් තොරතුරු තබා ගැනීම.',
                    'ta' => 'தேசிய கொள்கை முன்னுரிமைகளுடன் வரவுசெலவுத் திட்டங்களை ஒருங்கிணைத்தல்.',
                ],
            ],
            'sub_divisions' => [],
        ],
        [
            'id' => 'revenue',
            'badge' => '02',
            'badge_bg' => 'var(--secondary-blue)',
            'tab_icon' => '💰',
            'tab_label' => [
                'en' => 'Finance & Revenue',
                'si' => 'මුදල් හා ආදායම්',
                'ta' => 'நிதி மற்றும் வருமானம்',
            ],
            'title' => [
                'en' => 'Finance & Revenue Department',
                'si' => 'මුදල් හා ආදායම් දෙපාර්‍තමේන්තුව',
                'ta' => 'நிதி மற்றும் வருமான திணைக்களம்',
            ],
            'sub' => [
                'en' => 'Provincial revenue collection, treasury banking & cash flow management',
                'si' => 'පළාත් ආදායම් එකතුකිරීම්, බැංකු ගිණුම් හා මුදල් ලැබීම් පාලනය',
                'ta' => 'மாகாண வருவாய் சேகரிப்பு மற்றும் பண முகாமைத்துவம்',
            ],
            'intro' => [
                'en' => 'The Finance & Revenue Department operates under two specialized sections:',
                'si' => 'මුදල් හා ආදායම් දෙපාර්‍තමේන්තුව ප්‍රධාන අංශ දෙකකින් සමන්විතව ක්‍රියාත්මක වේ:',
                'ta' => 'நிதி மற்றும் வருமான திணைக்களம் இரண்டு பிரதான பிரிவுகளின் கீழ் செயல்படுகிறது:',
            ],
            'items' => [],
            'sub_divisions' => [
                [
                    'id' => 'revenue-section',
                    'icon' => '💰',
                    'is_license' => false,
                    'title' => [
                        'en' => 'Revenue Section',
                        'si' => 'ආදායම් අංශය',
                        'ta' => 'வருவாய் பிரிவு',
                    ],
                    'items' => [
                        [
                            'en' => 'Supervision and monitoring of deed fees, court fines, stamp duty, and provincial tax revenues.',
                            'si' => 'ඔප්පු ගාස්තු, උසාවි දඩ හා වෙනත් පළාත් බදු ආදායම් එකතු කිරීම අධීක්ෂණය.',
                            'ta' => 'பத்திரக் கட்டணங்கள், நீதிமன்ற அபராதங்கள் மற்றும் முத்திரை வரிகள் போன்ற வருவாயை மேற்பார்வையிடல்.',
                        ],
                        [
                            'en' => 'Treasury principal bank account operations and daily cash-flow management.',
                            'si' => 'භාණ්ඩාගාර ප්‍රධාන බැංකු ගිණුම් මෙහෙයුම් හා දෛනික මුදල් ප්‍රවාහ කළමනාකරණය.',
                            'ta' => 'திறைசேரி பிரதான வங்கிக் கணக்கு நடவடிக்கைகள் மற்றும் பணப்புழக்க முகாமைத்துவம்.',
                        ],
                        [
                            'en' => 'Revenue forecasting and formulation of revenue policy reforms.',
                            'si' => 'පළාත් ආදායම් පුරෝකථනය හා ආදායම් ප්‍රතිපත්ති සංශෝධන යෝජනා සකස් කිරීම.',
                            'ta' => 'வருவாய் மதிப்பீடுகள் மற்றும் வருவாய் அறிக்கைகளைத் தயாரித்தல்.',
                        ],
                        [
                            'en' => 'Monthly performance review of provincial revenue collecting officers.',
                            'si' => 'ආදායම් එකතුකරන නිලධාරීන්ගේ මාසික ප්‍රගතිය සමාලෝචනය කිරීම.',
                            'ta' => 'வருவாய் சேகரிக்கும் அதிகாரிகளின் மாதாந்த முன்னேற்றத்தை மதிப்பாய்வு செய்தல்.',
                        ],
                    ],
                ],
                [
                    'id' => 'admin-treasury-section',
                    'icon' => '🏢',
                    'is_license' => false,
                    'title' => [
                        'en' => 'Admin Section (Treasury)',
                        'si' => 'පරිපාලන අංශය (භාණ්ඩාගාර)',
                        'ta' => 'நிர்வாகப் பிரிவு (திறைசேரி)',
                    ],
                    'items' => [
                        [
                            'en' => 'General administration, human resource management, and staff establishment affairs of the Provincial Treasury.',
                            'si' => 'වයඹ පළාත් භාණ්ඩාගාරයේ සාමාන්‍ය පරිපාලනය, මානව සම්පත් කළමනාකරණය හා ආයතනික කටයුතු.',
                            'ta' => 'மாகாண திறைசேரியின் பொது நிர்வாகம், மனிதவள முகாமைத்துவம் மற்றும் ஊழியர் சேவை விவகாரங்கள்.',
                        ],
                        [
                            'en' => 'Formulation and revision of financial rules, circulars, and delegated authorities.',
                            'si' => 'මූල්‍ය රීති, චක්‍රලේඛ සහ බලතල පැවරීමේ නියෝග සකස් කිරීම හා සංශෝධනය.',
                            'ta' => 'நிதி விதிகள், சுற்றறிக்கைகள் மற்றும் அதிகாரப் பகிர்வுகளை உருவாக்குதல் மற்றும் திருத்துதல்.',
                        ],
                        [
                            'en' => 'Office logistics, procurement coordination, asset maintenance, and record management.',
                            'si' => 'කාර්‍යාලීය සැපයුම්, ප්‍රසම්පාදන සම්බන්ධීකරණය, වත්කම් නඩත්තුව හා ලේඛන කළමනාකරණය.',
                            'ta' => 'அலுவலக தளவாடங்கள், கொள்முதல் ஒருங்கிணைப்பு, சொத்து பராமரிப்பு மற்றும் ஆவண முகாமைத்துவம்.',
                        ],
                        [
                            'en' => 'Institutional coordination across provincial ministries, departments, and statutory bodies.',
                            'si' => 'පළාත් අමාත්‍යාංශ, දෙපාර්‍තමේන්තු හා ආයතන අතර පරිපාලන සම්බන්ධීකරණය.',
                            'ta' => 'மாகாண அமைச்சுக்கள், திணைக்களங்கள் மற்றும் நிறுவனங்களுக்கிடையிலான ஒருங்கிணைப்பு.',
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'accounts',
            'badge' => '03',
            'badge_bg' => 'var(--gov-maroon)',
            'tab_icon' => '📑',
            'tab_label' => [
                'en' => 'Accounts & Payments',
                'si' => 'ගිණුම් හා ගෙවීම්',
                'ta' => 'கணக்குகள் & கொடுப்பனவுகள்',
            ],
            'title' => [
                'en' => 'Accounts & Payments Department',
                'si' => 'ගිණුම් හා ගෙවීම් දෙපාර්‍තමේන්තුව',
                'ta' => 'கணக்குகள் மற்றும் கொடுப்பனவுகள் திணைக்களம்',
            ],
            'sub' => [
                'en' => 'Annual financial statements, monthly summaries & provincial payments',
                'si' => 'වාර්‍ෂික මූල්‍ය ප්‍රකාශන, මාසික ගිණුම් සාරාංශ හා ගෙවීම්',
                'ta' => 'வருடாந்த நிதி அறிக்கைகள் மற்றும் கொடுப்பனவுகள்',
            ],
            'intro' => [
                'en' => 'The Accounts & Payments Department operates through two main specialized sections:',
                'si' => 'ගිණුම් හා ගෙවීම් දෙපාර්‍තමේන්තුව ප්‍රධාන අංශ දෙකකින් සමන්විතව ක්‍රියාත්මක වේ:',
                'ta' => 'கணக்குகள் மற்றும் கொடுப்பனவுகள் திணைக்களம் இரண்டு பிரதான பிரிவுகளின் கீழ் செயல்படுகிறது:',
            ],
            'items' => [],
            'sub_divisions' => [
                [
                    'id' => 'accounts-section',
                    'icon' => '📑',
                    'is_license' => false,
                    'title' => [
                        'en' => 'Accounts Section (Treasury)',
                        'si' => 'ගිණුම් අංශය (භාණ්ඩාගාර)',
                        'ta' => 'கணக்குகள் பிரிவு (திறைசேரி)',
                    ],
                    'items' => [
                        [
                            'en' => 'Preparation and submission of Annual Financial Statements of the NWPC to the Auditor General.',
                            'si' => 'වයඹ පළාත් සභාවේ වාර්‍ෂික අවසන් මූල්‍ය ප්‍රකාශන පිළියෙළ කිරීම හා විගණකාධිපති වෙත ඉදිරිපත් කිරීම.',
                            'ta' => 'வருடாந்த இறுதி நிதி அறிக்கைகளைத் தயாரித்து கணக்காய்வாளர் நாயகத்திற்கு சமர்ப்பித்தல்.',
                        ],
                        [
                            'en' => 'Preparation of monthly accounting summaries and forwarding to the General Treasury of Sri Lanka.',
                            'si' => 'සියලුම පළාත් වියදම් පිළිබඳ මාසික ගිණුම් සාරාංශ සකස් කිරීම හා ශ්‍රී ලංකා මහා භාණ්ඩාගාරය වෙත යොමු කිරීම.',
                            'ta' => 'அனைத்து மாகாண செலவினங்கள் மீதான மாதாந்த கணக்கு சுருக்கங்களை தயாரித்து இலங்கை திறைசேரிக்கு அனுப்புதல்.',
                        ],
                        [
                            'en' => 'Advance accounts administration, staff loans, and public deposit accounts reconciliation.',
                            'si' => 'අත්තිකාරම් ගිණුම් පාලනය, නිලධාරී ණය ගිණුම් හා තැන්පතු ගිණුම් නිරවුල් කිරීම්.',
                            'ta' => 'முன்பணக் கணக்குகள், பணியாளர் கடன்கள் மற்றும் பொது வைப்புக் கணக்குகளை நிர்வகித்தல்.',
                        ],
                        [
                            'en' => 'Parliamentary and Provincial Public Accounts Committee (COPA) reporting.',
                            'si' => 'පාර්‌ලිමේන්තු හා පළාත් රාජ්‍ය ගිණුම් කාරක සභා (COPA) වාර්‍තාකරණ කටයුතු.',
                            'ta' => 'பாராளுமன்ற மற்றும் மாகாண பொதுக் கணக்குக் குழு (COPA) அறிக்கையிடல்.',
                        ],
                    ],
                ],
                [
                    'id' => 'revenue-license',
                    'icon' => '🚗',
                    'is_license' => true,
                    'title' => [
                        'en' => 'Motor Vehicle Revenue License Section',
                        'si' => 'වාහන ආදායම් බලපත්‍ර අංශය',
                        'ta' => 'வாகன வருவாய் உரிமப் பிரிவு',
                    ],
                    'items' => [
                        [
                            'en' => 'Issuance and renewal of Motor Vehicle Revenue Licenses across the North Western Province.',
                            'si' => 'වයඹ පළාත පුරා මෝටර් වාහන ආදායම් බලපත්‍ර නිකුත් කිරීම හා අලුත් කිරීමේ කටයුතු.',
                            'ta' => 'வடமேல் மாகாணம் முழுவதும் வாகன வருவாய் உரிமங்களை வழங்குதல் மற்றும் புதுப்பித்தல்.',
                        ],
                        [
                            'en' => 'Administration of online e-Revenue License services and digital license verification.',
                            'si' => 'විද්‍යුත් වාහන ආදායම් බලපත්‍ර (e-Revenue License) මාර්‍ගගත සේවාව ක්‍රියාත්මක කිරීම හා අධීක්ෂණය.',
                            'ta' => 'இணையவழி இ-வருவாய் உரிமச் (e-Revenue License) சேவைகள் மற்றும் டிஜிட்டல் சரிபார்ப்புகளை நிர்வகித்தல்.',
                        ],
                        [
                            'en' => 'Coordination with Divisional Secretariats and accounting for provincial motor vehicle license revenue.',
                            'si' => 'ප්‍රාදේශීය ලේකම් කාර්‍යාල සමඟ සම්බන්ධීකරණයෙන් වාහන බලපත්‍ර ආදායම් ගිණුම්කරණය.',
                            'ta' => 'பிரதேச செயலகங்களுடன் ஒருங்கிணைந்து வாகன உரிம வருவாயைக் கணக்கிடுதல்.',
                        ],
                        [
                            'en' => 'Processing vehicle ownership updates, duplicate revenue licenses, and arrears recovery.',
                            'si' => 'වාහන හිමිකම් යාවත්කාලීන කිරීම්, අනුපිටපත් බලපත්‍ර නිකුත් කිරීම හා හිඟ ආදායම් අයකරගැනීම.',
                            'ta' => 'வாகன உரிமை மாற்றங்கள், நகல் உரிமங்கள் மற்றும் நிலுவை வசூலிப்பு நடவடிக்கைகளை மேற்கொள்ளுதல்.',
                        ],
                    ],
                ],
            ],
        ],
    ];
}

function get_divisions_detail_data(): array {
    $raw = get_site_setting('divisions_detail_content', '');
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && count($decoded) > 0) {
            return $decoded;
        }
    }
    return get_default_divisions_detail_data();
}
