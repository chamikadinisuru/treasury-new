<?php
/**
 * Department of Provincial Treasury - North Western Province
 * Super Admin Management Dashboard
 * Pure PHP + MySQL Architecture
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../includes/admin_translations.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Enforce Super Admin / Staff Authentication
if (empty($_SESSION['admin_user']) || !is_array($_SESSION['admin_user']) || empty($_SESSION['admin_user']['id'])) {
    unset($_SESSION['admin_user']);
    header('Location: ' . base_url('admin/login.php'));
    exit;
}

$db = get_db_connection();
require_once __DIR__ . '/../includes/analytics.php';
$live_analytics = ['views' => ['total' => 0, 'today' => 0], 'usage' => ['active_now' => 0, 'unique_today' => 0], 'downloads' => ['total' => 0, 'today' => 0, 'top_file' => '—'], 'engagement' => ['top_page' => 'home', 'top_page_views' => 0, 'today_events' => 0], 'updated_at' => date('H:i:s')];
try { $live_analytics = nwp_get_live_analytics($db); } catch (Throwable $e) {}

$public_downloads_list = [];
try {
    $db->exec("
        CREATE TABLE IF NOT EXISTS treasury_public_downloads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            doc_id INT NOT NULL,
            doc_ref VARCHAR(100) NOT NULL DEFAULT '',
            doc_title VARCHAR(255) NOT NULL DEFAULT '',
            full_name VARCHAR(150) NOT NULL,
            nic VARCHAR(30) NOT NULL,
            mobile VARCHAR(30) NOT NULL,
            email VARCHAR(180) NOT NULL,
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_downloaded_at (downloaded_at),
            INDEX idx_doc_id (doc_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $public_downloads_list = $db->query("SELECT * FROM treasury_public_downloads ORDER BY downloaded_at DESC, id DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    if (isset($_GET['mark_pub_dl_seen']) && $_GET['mark_pub_dl_seen'] === '1') {
        $max_pub_id = (int)$db->query("SELECT COALESCE(MAX(id), 0) FROM treasury_public_downloads")->fetchColumn();
        $stSeen = $db->prepare("INSERT INTO treasury_settings (setting_key, setting_value) VALUES ('admin_last_seen_pub_dl_id', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stSeen->execute([(string)$max_pub_id]);
        header('Content-Type: text/plain');
        echo 'ok';
        exit;
    }
    $last_seen_pub_dl_id = (int)get_site_setting('admin_last_seen_pub_dl_id', '0');
    $stNewPub = $db->prepare("SELECT COUNT(*) FROM treasury_public_downloads WHERE id > ?");
    $stNewPub->execute([$last_seen_pub_dl_id]);
    $new_public_downloads = (int)$stNewPub->fetchColumn();
} catch (Throwable $e) {
    $new_public_downloads = 0;
}
$total_public_downloads = count($public_downloads_list);

// Refresh admin session data from DB
$stmtFresh = $db->prepare("SELECT * FROM treasury_admins WHERE id = ?");
$stmtFresh->execute([$_SESSION['admin_user']['id']]);
$freshAdmin = $stmtFresh->fetch(PDO::FETCH_ASSOC);
if (!$freshAdmin) {
    unset($_SESSION['admin_user']);
    header('Location: ' . base_url('admin/login.php'));
    exit;
}
$_SESSION['admin_user'] = [
    'id' => $freshAdmin['id'],
    'username' => $freshAdmin['username'],
    'name' => $freshAdmin['full_name'],
    'email' => $freshAdmin['email'],
    'phone' => $freshAdmin['phone'] ?? '',
    'designation' => $freshAdmin['designation'] ?? 'Provincial Treasury (All Units)',
    'profile_image' => $freshAdmin['profile_image'] ?? null,
    'role' => $freshAdmin['role']
];
$current_admin = $_SESSION['admin_user'];

// Admin Dashboard Language Controller
$admin_lang = $_GET['lang'] ?? $_SESSION['admin_lang'] ?? $_COOKIE['admin_lang'] ?? 'en';
if (!in_array($admin_lang, ['en', 'si', 'ta'])) {
    $admin_lang = 'en';
}
$_SESSION['admin_lang'] = $admin_lang;
setcookie('admin_lang', $admin_lang, time() + (86400 * 30), '/');
$GLOBALS['admin_lang'] = $admin_lang;

$admin_lang_names = [
    'en' => 'English',
    'si' => 'සිංහල',
    'ta' => 'தமிழ்'
];
$current_admin_lang_name = $admin_lang_names[$admin_lang] ?? 'English';

/**
 * Localized inquiry text resolver
 * Intelligently separates bilingual entries such as "Sinhala (English)" or "English (Sinhala)"
 * and translates known inquiries across Sinhala, English and Tamil.
 */
if (!function_exists('get_localized_inquiry_text')) {
    function get_localized_inquiry_text($text, $lang = 'en') {
        if (empty($text)) return '';
        $trimmed = trim($text);

        // Pre-defined / Known demo or standard translations for immediate server-side rendering
        $known_translations = [
            'Citizen Test' => [
                'si' => 'ටෙස්ට් පුරවැසි (Citizen Test)',
                'en' => 'Citizen Test',
                'ta' => 'சோதனை குடிமகன் (Citizen Test)'
            ],
            'ටෙස්ට් පුරවැසි' => [
                'si' => 'ටෙස්ට් පුරවැසි',
                'en' => 'Citizen Test',
                'ta' => 'சோதனை குடிமகன்'
            ],
            'This is an official test inquiry submitted through the public citizen contact portal.' => [
                'si' => 'මෙය පොදු පුරවැසි සම්බන්ධතා ද්වාරය හරහා ඉදිරිපත් කරන ලද නිල පරීක්ෂණ විමසීමකි.',
                'en' => 'This is an official test inquiry submitted through the public citizen contact portal.',
                'ta' => 'இது பொது மக்கள் தொடர்பு போர்டல் மூலம் சமர்ப்பிக்கப்பட்ட அதிகாரப்பூர்வ சோதனை விசாரணையாகும்.'
            ],
            'මෙය පරීක්ෂණ විමසීමකි' => [
                'si' => 'මෙය පරීක්ෂණ විමසීමකි',
                'en' => 'This is an official test inquiry submitted through the public citizen contact portal.',
                'ta' => 'இது ஒரு சோதனை விசாரணை'
            ],
            'This is a test inquiry' => [
                'si' => 'මෙය පරීක්ෂණ විමසීමකි',
                'en' => 'This is a test inquiry',
                'ta' => 'இது ஒரு சோதனை விசாரணை'
            ]
        ];

        foreach ($known_translations as $src => $trans) {
            if (strcasecmp($trimmed, $src) === 0 && isset($trans[$lang])) {
                return $trans[$lang];
            }
        }

        // Check for format: "Text1 (Text2)" with optional trailing punctuation
        if (preg_match('/^(.*?)\s*\(([^)]+)\)\.?$/us', $trimmed, $m)) {
            $part1 = trim($m[1]);
            $part2 = trim($m[2]);
            
            $isPart1Latin = preg_match('/^[A-Za-z0-9\s.,!?:;\'-]+$/u', $part1);
            $isPart2Latin = preg_match('/^[A-Za-z0-9\s.,!?:;\'-]+$/u', $part2);
            $isPart1Sinhala = preg_match('/[\x{0D80}-\x{0DFF}]/u', $part1);
            $isPart2Sinhala = preg_match('/[\x{0D80}-\x{0DFF}]/u', $part2);
            $isPart1Tamil = preg_match('/[\x{0B80}-\x{0BFF}]/u', $part1);
            $isPart2Tamil = preg_match('/[\x{0B80}-\x{0BFF}]/u', $part2);
            
            if ($lang === 'en') {
                if ($isPart2Latin) return $part2 . (str_ends_with($trimmed, '.') && !str_ends_with($part2, '.') ? '.' : '');
                if ($isPart1Latin) return $part1;
            } elseif ($lang === 'si') {
                if ($isPart1Sinhala) return $part1 . (str_ends_with($trimmed, '.') && !str_ends_with($part1, '.') ? '.' : '');
                if ($isPart2Sinhala) return $part2;
                if (!$isPart1Latin) return $part1;
            } elseif ($lang === 'ta') {
                if ($isPart1Tamil) return $part1;
                if ($isPart2Tamil) return $part2;
            }
        }
        
        return $trimmed;
    }
}

/**
 * Localizes Treasury Division title and description across English, Sinhala and Tamil
 */
if (!function_exists('get_localized_division_data')) {
    function get_localized_division_data($div, $lang = 'en') {
        if (is_string($div)) {
            $div = ['title' => $div, 'description' => '', 'division_order' => 0];
        }
        $title = trim($div['title'] ?? '');
        $desc = trim($div['description'] ?? '');
        $order = (int)($div['division_order'] ?? 0);

        // Pre-defined official government translations for the 3 Treasury Departments
        $division_i18n = [
            1 => [ // Finance & Revenue Department
                'en' => [
                    'title' => 'Finance & Revenue Department',
                    'description' => 'Supervises provincial revenue collection, tax policies, court fines, and stamp duties across North Western Province.'
                ],
                'si' => [
                    'title' => "මුදල් හා ආදායම් දෙපාර්\u{200D}තමේන්තුව",
                    'description' => "වයඹ පළාත් සභාවේ ආදායම් කළමනාකරණය, මූල්‍ය ප්‍රතිපත්ති සම්පාදනය, මුදල් ප්‍රතිපාදන මුදාහැරීම සහ බැංකු ගිණුම් මෙහෙයුම්."
                ],
                'ta' => [
                    'title' => 'நிதி மற்றும் வருமான திணைக்களம்',
                    'description' => 'வடமேல் மாகாணம் முழுவதிலும் மாகாண வருவாய் சேகரிப்பு, வரிக் கொள்கைகள், நீதிமன்ற அபராதங்கள் மற்றும் முத்திரைத் தீர்வைகளை மேற்பார்வையிடுகிறது.'
                ]
            ],
            2 => [ // Accounts & Payments Department
                'en' => [
                    'title' => 'Accounts & Payments Department',
                    'description' => 'Maintains central provincial ledger, monthly treasury reconciliation, public officer loan accounts, motor vehicle revenue licenses, and annual financial statements.'
                ],
                'si' => [
                    'title' => "ගිණුම් හා ගෙවීම් දෙපාර්\u{200D}තමේන්තුව",
                    'description' => "පළාත් සභා වාර්\u{200D}ෂික මූල්‍ය ප්‍රකාශන පිළියෙළ කිරීම, මාසික ගිණුම් සාරාංශ සැකසීම, වාහන ආදායම් බලපත්‍ර කටයුතු හා රාජ්‍ය ගිණුම් කාරක සභා (COPA) වාර්\u{200D}තාකරණය."
                ],
                'ta' => [
                    'title' => 'கணக்குகள் மற்றும் கொடுப்பனவுகள் திணைக்களம்',
                    'description' => 'மத்திய மாகாண பேரேடு, மாதாந்த திறைசேரி நல்லிணக்கம், அரச உத்தியோகத்தர் கடன் கணக்குகள், வாகன வருவாய் உரிமம் மற்றும் வருடாந்த நிதி அறிக்கைகளை பராமரிக்கிறது.'
                ]
            ],
            3 => [ // Budget Department
                'en' => [
                    'title' => 'Budget Department',
                    'description' => 'Formulates annual provincial budget estimates, fund allocations, supplementary grants, and capital development funding.'
                ],
                'si' => [
                    'title' => "අයවැය දෙපාර්\u{200D}තමේන්තුව",
                    'description' => "වාර්\u{200D}ෂික පළාත් අයවැය ඇස්තමේන්තු සකස් කිරීම, විසර්\u{200D}ජන ප්‍රඥප්ති සම්පාදනය, පරිපූරක ප්‍රතිපාදන සැපයීම සහ මූල්‍ය සැලසුම්කරණය."
                ],
                'ta' => [
                    'title' => 'வரவுசெலவுத் திட்டத் திணைக்களம்',
                    'description' => 'வருடாந்த மாகாண வரவுசெலவுத் திட்ட மதிப்பீடுகள், நிதி ஒதுக்கீடுகள், குறைநிரப்பு மானியங்கள் மற்றும் மூலதன அபிவிருத்தி நிதியுதவி ஆகியவற்றை உருவாக்குகிறது.'
                ]
            ]
        ];

        $matched_key = null;
        $t = mb_strtolower($title . ' ' . ($div['link'] ?? ''), 'UTF-8');
        if (strpos($t, '#account') !== false || strpos($t, 'account') !== false || strpos($t, 'ගිණුම්') !== false || strpos($t, 'கணக்கு') !== false) {
            $matched_key = 2;
        } elseif (strpos($t, '#revenue') !== false || strpos($t, 'revenue') !== false || strpos($t, 'ආදායම්') !== false || strpos($t, 'வருமான') !== false) {
            $matched_key = 1;
        } elseif (strpos($t, '#budget') !== false || strpos($t, 'budget') !== false || strpos($t, 'අයවැය') !== false || strpos($t, 'வரவுசெலவு') !== false) {
            $matched_key = 3;
        } elseif ($order >= 1 && $order <= 3 && isset($division_i18n[$order])) {
            $matched_key = $order;
        }

        if ($matched_key && isset($division_i18n[$matched_key][$lang])) {
            return [
                'title' => $division_i18n[$matched_key][$lang]['title'],
                'description' => (!empty($division_i18n[$matched_key][$lang]['description'])) ? $division_i18n[$matched_key][$lang]['description'] : $desc
            ];
        }

        return [
            'title' => $title,
            'description' => $desc
        ];
    }
}

/**
 * Localizes Directive / Circular Title across English, Sinhala and Tamil
 */
if (!function_exists('get_localized_directive_title')) {
    function get_localized_directive_title($doc, $lang = 'en') {
        if (is_string($doc)) {
            $doc = ['title' => $doc];
        }
        $raw_title = trim($doc['title'] ?? '');
        
        // 1. If explicit title_si / title_ta exists in DB record
        if ($lang === 'si' && !empty($doc['title_si'])) {
            return $doc['title_si'];
        }
        if ($lang === 'ta' && !empty($doc['title_ta'])) {
            return $doc['title_ta'];
        }
        if ($lang === 'en' && !empty($doc['title'])) {
            return $doc['title'];
        }

        // 2. Pre-defined dictionary for all 13 standard official Treasury directives
        $known_titles = [
            'Provincial Standard Building Schedule of Rates Book (BSR 2026)' => [
                'si' => 'පළාත් ඉංජිනේරු හා ඉදිකිරීම් සම්මත මිල අනුපාත පොත (BSR 2026)',
                'en' => 'Provincial Standard Building Schedule of Rates Book (BSR 2026)',
                'ta' => 'மாகாண பொறியியல் மற்றும் கட்டுமான நிலையான விலை வீதப் புத்தகம் (BSR 2026)'
            ],
            'Wayamba Provincial Financial Rules & Regulations (FR Code)' => [
                'si' => 'වයඹ පළාත් මූල්‍ය රීති සහ පරිපාලන නියෝග සංග්‍රහය (FR Code)',
                'en' => 'Wayamba Provincial Financial Rules & Regulations (FR Code)',
                'ta' => 'வடமேல் மாகாண நிதி ஒழுங்குவிதிகள் மற்றும் நிர்வாகக் கட்டளைகள் (FR Code)'
            ],
            'RTI Appeal Application to Designated Officer (RTI 10)' => [
                'si' => 'නම් කළ නිලධාරී වෙත අභියාචනා ඉදිරිපත් කිරීමේ ආකෘතිය (RTI 10)',
                'en' => 'RTI Appeal Application to Designated Officer (RTI 10)',
                'ta' => 'குறிக்கப்பட்ட அதிகாரிக்கு மேல்முறையீட்டு விண்ணப்பப் படிவம் (RTI 10)'
            ],
            'Right to Information Official Application Form (RTI 01)' => [
                'si' => 'තොරතුරු ලබාගැනීමේ නිල අයදුම්පත්‍රය (RTI 01)',
                'en' => 'Right to Information Official Application Form (RTI 01)',
                'ta' => 'தகவல் அறியும் உரிமை உத்தியோகபூர்வ விண்ணப்பப் படிவம் (RTI 01)'
            ],
            'Monthly Provincial Revenue Return & Remittance Schedule' => [
                'si' => 'මාසික පළාත් ආදායම් වාර්‍තාව හා ප්‍රේෂණ කාලසටහන',
                'en' => 'Monthly Provincial Revenue Return & Remittance Schedule',
                'ta' => 'மாதாந்திர மாகாண வருவாய் அறிக்கை மற்றும் பணப்பரிமாற்ற அட்டவணை'
            ],
            'Advance Payment Voucher (General 35)' => [
                'si' => 'පොදු 35 අත්තිකාරම් ගෙවීම් වවුචර ආකෘතිය (General 35)',
                'en' => 'Advance Payment Voucher (General 35)',
                'ta' => 'முற்பணக் கொடுப்பනவு உறுதிச்சீட்டு (பொது 35)'
            ],
            'Staff Distress Loan Application & Guarantee Agreement' => [
                'si' => 'කාර්‍ය මණ්ඩල ආපදා ණය හා ඇපකර ගිවිසුම් අයදුම්පත',
                'en' => 'Staff Distress Loan Application & Guarantee Agreement',
                'ta' => 'ஊழியர் அவசரக் கடன் விண்ணப்பப் படிவம் மற்றும் உத்தரவாத ஒப்பந்தம்'
            ],
            'Provincial Revenue Estimates & Expenditure Forecasting Format' => [
                'si' => 'පළාත් ආදායම් ඇස්තමේන්තු හා වියදම් පුරෝකථන ආකෘතිය',
                'en' => 'Provincial Revenue Estimates & Expenditure Forecasting Format',
                'ta' => 'மாகாண வருவாய் மதிப்பீடுகள் மற்றும் செலவு முன்னறிவிப்பு படிவம்'
            ],
            'Virement Request Application Format (Appropriations Transfer)' => [
                'si' => 'විසර්‍ජන මාරුකිරීම් ඉල්ලුම්පත්‍ර ආකෘතිය (Virement Request)',
                'en' => 'Virement Request Application Format (Appropriations Transfer)',
                'ta' => 'ஒதுக்கீட்டு மாற்ற விண்ணப்பப் படிவம் (Virement Request)'
            ],
            'Internal Audit Standards & Financial Compliance Manual' => [
                'si' => 'රාජ්‍ය මූල්‍ය විනය හා අභ්‍යන්තර විගණන ප්‍රමිතීන්',
                'en' => 'Internal Audit Standards & Financial Compliance Manual',
                'ta' => 'உள் தணிக்கை தரநிலைகள் மற்றும் நிதி இணக்கக் கையேடு'
            ],
            'Monthly Financial Accounts & Advance Account Limits Order' => [
                'si' => 'මාසික ගිණුම් අවසන් කිරීම් සහ අත්තිකාරම් ගිණුම් සීමා නියෝග',
                'en' => 'Monthly Financial Accounts & Advance Account Limits Order',
                'ta' => 'மாதாந்திர நிதிக் கணக்குகள் மற்றும் முற்பணக் கணக்கு எல்லைகள்'
            ],
            'Provincial Revenue Collection & Stamp Duty Directives' => [
                'si' => 'පළාත් ආදායම් එකතුකිරීම් සහ මුද්දර ගාස්තු මාර්‍ගෝපදේශ',
                'en' => 'Provincial Revenue Collection & Stamp Duty Directives',
                'ta' => 'மாகாண வருவாய் சேகரிப்பு மற்றும் முத்திரை வரி வழிகாட்டுதல்கள்'
            ],
            'Provincial Annual Budget Estimates & Appropriations 2027' => [
                'si' => '2027 පළාත් වාර්‍ෂික අයවැය ඇස්තමේන්තු සහ විසර්‍ජන නියෝග',
                'en' => 'Provincial Annual Budget Estimates & Appropriations 2027',
                'ta' => 'மாகாண வருடாந்த வரவுசெலவுத் திட்ட மதிப்பீடுகள் 2027'
            ]
        ];

        foreach ($known_titles as $key => $tr) {
            if (strcasecmp($raw_title, $key) === 0 && isset($tr[$lang])) {
                return $tr[$lang];
            }
        }

        return $raw_title;
    }
}

/**
 * Auto-generate Next Sequential Directive Reference Number
 */
function get_next_directive_ref_no($db, $category = 'circular', $division_id = 1, $issue_date = null) {
    $year = $issue_date ? date('Y', strtotime($issue_date)) : date('Y');
    if (!$year || (int)$year < 2000) $year = date('Y');
    
    // Fetch all existing ref_nos
    $stmt = $db->query("SELECT ref_no, category, division_id FROM treasury_downloads");
    $all_docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Division letter map (1: Revenue, 2: Payment/Accounts, 3: Budget, 4: Audit, 5: IT)
    $div_letters = [
        1 => 'R',
        2 => 'P',
        3 => 'B',
        4 => 'A',
        5 => 'IT',
    ];
    $div_letter = $div_letters[(int)$division_id] ?? 'G';

    if ($category === 'circular') {
        $max_seq = 0;
        foreach ($all_docs as $doc) {
            $r = trim($doc['ref_no'] ?? '');
            if (preg_match('/PT\/(?:[A-Z]+)\/' . $year . '\/(\d+)/i', $r, $m)) {
                $num = (int)$m[1];
                if ($num > $max_seq) $max_seq = $num;
            } elseif (preg_match('/(?:^|\/)(\d{1,4})\/' . $year . '$/', $r, $m)) {
                $num = (int)$m[1];
                if ($num > $max_seq) $max_seq = $num;
            }
        }
        $next_seq = str_pad($max_seq + 1, 2, '0', STR_PAD_LEFT);
        return "PT/CIR/{$year}/{$next_seq}";
    } elseif ($category === 'rate_book') {
        $has_year = false;
        foreach ($all_docs as $doc) {
            if (stripos($doc['ref_no'] ?? '', "NWP/RB/{$year}") !== false) {
                $has_year = true;
                break;
            }
        }
        return $has_year ? "NWP/RB/{$year}-SUPP" : "NWP/RB/{$year}";
    } elseif ($category === 'form') {
        $max_form = 0;
        foreach ($all_docs as $doc) {
            if (preg_match('/FORM-' . $div_letter . '-(\d+)/i', $doc['ref_no'] ?? '', $m)) {
                $num = (int)$m[1];
                if ($num > $max_form) $max_form = $num;
            }
        }
        $next_form = str_pad($max_form + 1, 2, '0', STR_PAD_LEFT);
        return "FORM-{$div_letter}-{$next_form}";
    } elseif ($category === 'payment') {
        $max_pay = 0;
        foreach ($all_docs as $doc) {
            if (preg_match('/FORM-P-(\d+)/i', $doc['ref_no'] ?? '', $m)) {
                $num = (int)$m[1];
                if ($num > $max_pay) $max_pay = $num;
            }
        }
        $next_pay = str_pad($max_pay + 1, 2, '0', STR_PAD_LEFT);
        return "FORM-P-{$next_pay}";
    } elseif ($category === 'rti') {
        $max_rti = 0;
        foreach ($all_docs as $doc) {
            $r = trim($doc['ref_no'] ?? '');
            if (preg_match('/RTI-FORM-(\d+)/i', $r, $m) || preg_match('/RTI-(\d+)/i', $r, $m)) {
                $num = (int)$m[1];
                if ($num > $max_rti) $max_rti = $num;
            }
        }
        $next_rti = str_pad($max_rti + 1, 2, '0', STR_PAD_LEFT);
        return "RTI-FORM-{$next_rti}";
    } elseif ($category === 'gazette') {
        $max_gaz = 0;
        foreach ($all_docs as $doc) {
            if (preg_match('/PT\/GAZ\/' . $year . '\/(\d+)/i', $doc['ref_no'] ?? '', $m)) {
                $num = (int)$m[1];
                if ($num > $max_gaz) $max_gaz = $num;
            }
        }
        $next_gaz = str_pad($max_gaz + 1, 2, '0', STR_PAD_LEFT);
        return "PT/GAZ/{$year}/{$next_gaz}";
    } else {
        $max_gen = 0;
        foreach ($all_docs as $doc) {
            if (preg_match('/PT\/DIR\/' . $year . '\/(\d+)/i', $doc['ref_no'] ?? '', $m)) {
                $num = (int)$m[1];
                if ($num > $max_gen) $max_gen = $num;
            }
        }
        $next_gen = str_pad($max_gen + 1, 2, '0', STR_PAD_LEFT);
        return "PT/DIR/{$year}/{$next_gen}";
    }
}

$flash_msg = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
$active_tab = $_SESSION['active_tab'] ?? 'view-overview';

// One-time flash consumption: clear immediately so subsequent page refreshes never re-trigger
unset($_SESSION['flash_msg'], $_SESSION['flash_type'], $_SESSION['active_tab']);

$action = '';

// Handle Action Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Resolve Inquiry
    if ($action === 'resolve_inquiry') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("UPDATE treasury_inquiries SET status = 'Resolved' WHERE id = ?");
            $stmt->execute([$id]);
            $flash_msg = 'Inquiry #' . $id . ' has been marked as Resolved.';
        }
    }

    // 2. Delete Inquiry
    if ($action === 'delete_inquiry') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM treasury_inquiries WHERE id = ?");
            $stmt->execute([$id]);
            $flash_msg = 'Inquiry #' . $id . ' was removed successfully.';
        }
    }

    // 3. Add Directive / Download
    if ($action === 'add_directive') {
        $category = trim($_POST['category'] ?? 'circular');
        $division_id = (int)($_POST['division_id'] ?? 1);
        $institution_code = ($category === 'treasury_print') ? trim($_POST['institution_code'] ?? '') : null;
        if ($institution_code === '') $institution_code = null;
        $issue_date = trim($_POST['issue_date'] ?? date('Y-m-d'));
        $issue_year = trim($_POST['issue_year'] ?? '');
        $issue_month = trim($_POST['issue_month'] ?? '');
        if ($category === 'treasury_print' && preg_match('/^\d{4}$/', $issue_year) && preg_match('/^(0[1-9]|1[0-2])$/', $issue_month)) {
            $day = '01';
            if (preg_match('/^\d{4}-\d{2}-(\d{2})$/', $issue_date, $dm)) {
                $maxDay = (int)date('t', strtotime("$issue_year-$issue_month-01"));
                $d = min((int)$dm[1], $maxDay);
                $day = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
            }
            $issue_date = "$issue_year-$issue_month-$day";
        }
        $ref_no = trim($_POST['ref_no'] ?? '');
        if (empty($ref_no)) {
            $ref_no = get_next_directive_ref_no($db, $category, $division_id, $issue_date);
        }
        $title = trim($_POST['title'] ?? '');
        $applicable = trim($_POST['applicable'] ?? 'All Provincial Departments');
        if ($category === 'treasury_print' && !empty($institution_code)) {
            $instStmt = $db->prepare("SELECT name_si FROM treasury_institutions WHERE inst_code = ? LIMIT 1");
            $instStmt->execute([$institution_code]);
            $instName = $instStmt->fetchColumn();
            if ($instName && ($applicable === '' || $applicable === 'All Provincial Departments')) {
                $applicable = $institution_code . ' - ' . $instName;
            }
        }
        $file_type = trim($_POST['file_type'] ?? 'PDF');
        $file_size = trim($_POST['file_size'] ?? '450 KB');
        $file_path = trim($_POST['file_path'] ?? 'assets/topbar/nwp-logo.png');

        // Handle uploaded document/circular file with PHP GD compression for images
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $docFile = $_FILES['document_file'];
            $docExt = strtolower(pathinfo($docFile['name'], PATHINFO_EXTENSION));
            $allowedDocs = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'jpg', 'jpeg', 'png', 'webp'];

            if (in_array($docExt, $allowedDocs) && $docFile['size'] <= 30 * 1024 * 1024) {
                $isProtectedPrint = ($category === 'treasury_print');
                $subFolder = $isProtectedPrint ? 'uploads/protected_prints/' : 'uploads/documents/';
                $docDir = __DIR__ . '/../' . $subFolder;
                if (!is_dir($docDir)) {
                    mkdir($docDir, 0777, true);
                }

                $safeRef = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $ref_no);
                $docFileName = 'doc_' . ($safeRef ?: 'ref') . '_' . time() . '.' . $docExt;
                $destPath = $docDir . $docFileName;

                // If file is an image (scanned directive, notification, document photo), compress using GD
                $isImage = in_array($docExt, ['jpg', 'jpeg', 'png', 'webp']);
                if ($isImage) {
                    $compressed = compress_image_gd($docFile['tmp_name'], $destPath, 1800, 82);
                    if (!$compressed) {
                        move_uploaded_file($docFile['tmp_name'], $destPath);
                    }
                } else {
                    move_uploaded_file($docFile['tmp_name'], $destPath);
                }

                if (file_exists($destPath)) {
                    $file_path = $subFolder . $docFileName;
                    $file_size = format_file_size(filesize($destPath));
                    $file_type = strtoupper($docExt);
                }
            }
        }

        $division_id = (int)($_POST['division_id'] ?? 1);

        $title_en = trim($_POST['title_en'] ?? '');
        $title_si = trim($_POST['title_si'] ?? '');
        $title_ta = trim($_POST['title_ta'] ?? '');
        $hasSiTitle = (bool)preg_match('/[\x{0D80}-\x{0DFF}]/u', $title);
        $hasTaTitle = (bool)preg_match('/[\x{0B80}-\x{0BFF}]/u', $title);
        $srcTitleLang = $hasSiTitle ? 'si' : ($hasTaTitle ? 'ta' : 'en');
        if (empty($title_en) || ($title_en === $title && $srcTitleLang !== 'en')) {
            $title_en = nwp_server_translate($title, $srcTitleLang, 'en');
        }
        if (empty($title_si) || ($title_si === $title && $srcTitleLang !== 'si')) {
            $title_si = nwp_server_translate($title, $srcTitleLang, 'si');
        }
        if (empty($title_ta) || ($title_ta === $title && $srcTitleLang !== 'ta')) {
            $title_ta = nwp_server_translate($title, $srcTitleLang, 'ta');
        }

        $applicable_en = trim($_POST['applicable_en'] ?? '');
        $applicable_si = trim($_POST['applicable_si'] ?? '');
        $applicable_ta = trim($_POST['applicable_ta'] ?? '');
        $hasSiApp = (bool)preg_match('/[\x{0D80}-\x{0DFF}]/u', $applicable);
        $hasTaApp = (bool)preg_match('/[\x{0B80}-\x{0BFF}]/u', $applicable);
        $srcAppLang = $hasSiApp ? 'si' : ($hasTaApp ? 'ta' : 'en');
        if (empty($applicable_en) || ($applicable_en === $applicable && $srcAppLang !== 'en')) {
            $applicable_en = nwp_server_translate($applicable, $srcAppLang, 'en');
        }
        if (empty($applicable_si) || ($applicable_si === $applicable && $srcAppLang !== 'si')) {
            $applicable_si = nwp_server_translate($applicable, $srcAppLang, 'si');
        }
        if (empty($applicable_ta) || ($applicable_ta === $applicable && $srcAppLang !== 'ta')) {
            $applicable_ta = nwp_server_translate($applicable, $srcAppLang, 'ta');
        }

        if (!empty($ref_no) && !empty($title)) {
            $description = trim($_POST['description'] ?? '');
            // Auto-save category in treasury_categories if not already exists
            if (!empty($category)) {
                try {
                    $chkCat = $db->prepare("SELECT id FROM treasury_categories WHERE category_key = ?");
                    $chkCat->execute([$category]);
                    if (!$chkCat->fetch()) {
                        $cName = ucwords(str_replace(['_', '-'], ' ', $category));
                        $maxOrd = (int)$db->query("SELECT MAX(display_order) FROM treasury_categories")->fetchColumn();
                        $insCat = $db->prepare("INSERT INTO treasury_categories (category_key, name, name_si, name_ta, icon, display_order) VALUES (?, ?, ?, ?, '📁', ?)");
                        $insCat->execute([$category, $cName, $cName, $cName, $maxOrd + 1]);
                    }
                } catch(Exception $e) {}
            }

            ensure_treasury_institutions_table();
            $stmt = $db->prepare("INSERT INTO treasury_downloads (ref_no, title, title_en, title_si, title_ta, category, division_id, institution_code, issue_date, applicable, applicable_en, applicable_si, applicable_ta, file_type, file_size, file_path, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$ref_no, $title, $title_en, $title_si, $title_ta, $category, $division_id, $institution_code, $issue_date, $applicable, $applicable_en, $applicable_si, $applicable_ta, $file_type, $file_size, $file_path, $description]);
            $flash_msg = 'New Directive [' . htmlspecialchars($ref_no) . '] published successfully! (File: ' . htmlspecialchars($file_type) . ', ' . htmlspecialchars($file_size) . ')';
        } else {
            $flash_msg = 'Please provide both Reference Number and Title.';
            $flash_type = 'error';
        }
    }

    // 4. Delete Directive
    if ($action === 'delete_directive') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM treasury_downloads WHERE id = ?");
            $stmt->execute([$id]);
            $flash_msg = 'Directive #' . $id . ' was deleted.';
        }
    }

    // 4b. Add / Save Category
    if ($action === 'add_category') {
        $cat_name    = trim($_POST['category_name'] ?? '');
        $cat_name_si = trim($_POST['category_name_si'] ?? '');
        $cat_name_ta = trim($_POST['category_name_ta'] ?? '');
        $cat_icon    = trim($_POST['category_icon'] ?? '📁');
        $cat_key     = trim($_POST['category_key'] ?? '');

        if (!empty($cat_name)) {
            if (empty($cat_key)) {
                $cat_key = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $cat_name));
                $cat_key = trim($cat_key, '_');
            } else {
                $cat_key = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', $cat_key));
                $cat_key = trim($cat_key, '_');
            }
            if (empty($cat_key)) $cat_key = 'cat_' . time();
            if (empty($cat_name_si)) $cat_name_si = $cat_name;
            if (empty($cat_name_ta)) $cat_name_ta = $cat_name;

            try {
                get_all_categories(); // ensure table exists
                $stmt = $db->prepare("SELECT id FROM treasury_categories WHERE category_key = ?");
                $stmt->execute([$cat_key]);
                if ($existing = $stmt->fetch()) {
                    $upd = $db->prepare("UPDATE treasury_categories SET name = ?, name_si = ?, name_ta = ?, icon = ? WHERE id = ?");
                    $upd->execute([$cat_name, $cat_name_si, $cat_name_ta, $cat_icon, $existing['id']]);
                    $cat_id = $existing['id'];
                } else {
                    $maxOrd = (int)$db->query("SELECT MAX(display_order) FROM treasury_categories")->fetchColumn();
                    $ins = $db->prepare("INSERT INTO treasury_categories (category_key, name, name_si, name_ta, icon, display_order) VALUES (?, ?, ?, ?, ?, ?)");
                    $ins->execute([$cat_key, $cat_name, $cat_name_si, $cat_name_ta, $cat_icon, $maxOrd + 1]);
                    $cat_id = $db->lastInsertId();
                }

                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' || isset($_POST['ajax'])) {
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'success' => true,
                        'message' => 'Category saved successfully!',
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
                }

                $flash_msg = 'New Category [' . htmlspecialchars($cat_name) . '] created successfully!';
                $flash_type = 'success';
            } catch (Exception $e) {
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' || isset($_POST['ajax'])) {
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                    exit;
                }
                $flash_msg = 'Error creating category: ' . $e->getMessage();
                $flash_type = 'error';
            }
        } else {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' || isset($_POST['ajax'])) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => 'Category name is required.']);
                exit;
            }
            $flash_msg = 'Category Name is required.';
            $flash_type = 'error';
        }
    }

    // 5. Update / Save Announcement
    if ($action === 'save_announcement') {
        $title_si = trim($_POST['title_si'] ?? '');
        $title_en = trim($_POST['title_en'] ?? '');
        $title_ta = trim($_POST['title_ta'] ?? '');

        if (!empty($title_si) || !empty($title_en) || !empty($title_ta)) {
            if (empty($title_si)) $title_si = $title_en ?: $title_ta;
            if (empty($title_en)) $title_en = $title_si ?: $title_ta;
            if (empty($title_ta)) $title_ta = $title_si ?: $title_en;

            $db->exec("UPDATE treasury_announcements SET is_active = 0");
            $stmt = $db->prepare("INSERT INTO treasury_announcements (title_si, title_en, title_ta, is_active) VALUES (?, ?, ?, 1)");
            $stmt->execute([$title_si, $title_en, $title_ta]);
            $flash_msg = 'Live announcement ticker updated successfully in all languages.';
            $flash_type = 'success';
        } else {
            $flash_msg = 'Please enter announcement text in at least one language!';
            $flash_type = 'error';
        }
    }

    // 6. Add Staff / Admin
    if ($action === 'add_user') {
        $name = trim($_POST['full_name'] ?? '');
        $user = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = trim($_POST['password'] ?? '');
        $role = trim($_POST['role'] ?? 'staff');

        if (!empty($name) && !empty($user) && !empty($pass)) {
            // Check existing
            $check = $db->prepare("SELECT id FROM treasury_admins WHERE username = ? OR email = ?");
            $check->execute([$user, $email]);
            if ($check->fetch()) {
                $flash_msg = 'Username or email already exists.';
                $flash_type = 'error';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $ins = $db->prepare("INSERT INTO treasury_admins (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
                $ins->execute([$name, $user, $email, $hash, $role]);
                $flash_msg = 'New administrator [' . htmlspecialchars($user) . '] added successfully!';
            }
        }
    }

    // 7. Update Super Admin Profile & Photo
    if ($action === 'update_profile') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $designation = trim($_POST['designation'] ?? ($current_admin['designation'] ?? 'Provincial Treasury (All Units)'));

        if (!empty($name) && !empty($email)) {
            $avatar_path = $current_admin['profile_image'] ?? null;

            // Handle Profile Image Upload with PHP GD Compression
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['profile_image'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                
                if (in_array($ext, $allowed) && $file['size'] <= 10 * 1024 * 1024) {
                    $avatarDir = __DIR__ . '/../uploads/avatars/';
                    if (!is_dir($avatarDir)) {
                        mkdir($avatarDir, 0777, true);
                    }
                    $targetExt = ($ext === 'png') ? 'png' : 'jpg';
                    $newFileName = 'avatar_' . $current_admin['id'] . '_' . time() . '.' . $targetExt;
                    $targetPath = $avatarDir . $newFileName;

                    // Automatically compress and resize with PHP GD (max 500x500 avatar, 85% quality)
                    $compressed = compress_image_gd($file['tmp_name'], $targetPath, 500, 85);
                    if (!$compressed) {
                        move_uploaded_file($file['tmp_name'], $targetPath);
                    }
                    if (file_exists($targetPath)) {
                        $avatar_path = 'uploads/avatars/' . $newFileName;
                    }
                }
            } elseif (isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1') {
                $avatar_path = null;
            }

            $stmt = $db->prepare("UPDATE treasury_admins SET full_name = ?, email = ?, phone = ?, designation = ?, profile_image = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $designation, $avatar_path, $current_admin['id']]);
            $flash_msg = 'Officer profile details updated successfully!';
            $flash_type = 'success';

            // Refresh session
            $_SESSION['admin_user']['name'] = $name;
            $_SESSION['admin_user']['email'] = $email;
            $_SESSION['admin_user']['phone'] = $phone;
            $_SESSION['admin_user']['designation'] = $designation;
            $_SESSION['admin_user']['profile_image'] = $avatar_path;
            $current_admin = $_SESSION['admin_user'];
        } else {
            $flash_msg = 'Full Name and Official Email are required fields!';
            $flash_type = 'error';
        }
    }

    // 8. Update Account Security & Password
    if ($action === 'update_password') {
        $curr_pass = trim($_POST['current_password'] ?? '');
        $new_pass = trim($_POST['new_password'] ?? '');
        $confirm_pass = trim($_POST['confirm_password'] ?? '');

        if (empty($curr_pass) || empty($new_pass) || empty($confirm_pass)) {
            $flash_msg = 'Please fill in all password fields (Current, New, and Confirm Password)!';
            $flash_type = 'error';
        } elseif ($new_pass !== $confirm_pass) {
            $flash_msg = 'New password and confirmation password do not match!';
            $flash_type = 'error';
        } elseif (strlen($new_pass) < 6) {
            $flash_msg = 'New password must be at least 6 characters in length!';
            $flash_type = 'error';
        } else {
            // Verify current password against database
            $stmt = $db->prepare("SELECT password_hash FROM treasury_admins WHERE id = ?");
            $stmt->execute([$current_admin['id']]);
            $admin_row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin_row && !empty($admin_row['password_hash']) && !password_verify($curr_pass, $admin_row['password_hash'])) {
                $flash_msg = 'Current password is incorrect! Please try again.';
                $flash_type = 'error';
            } else {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE treasury_admins SET password_hash = ? WHERE id = ?");
                $stmt->execute([$hash, $current_admin['id']]);
                $flash_msg = 'Account security credentials updated successfully!';
                $flash_type = 'success';
            }
        }
    }

    // 9. Add New Treasury Division
    if ($action === 'add_division') {
        $title = trim($_POST['title'] ?? '');
        $icon = trim($_POST['icon'] ?? '🏛️');
        $desc = trim($_POST['description'] ?? '');
        $order = (int)($_POST['division_order'] ?? 1);
        $link = trim($_POST['link'] ?? '');

        if (!empty($title)) {
            $stmt = $db->prepare("INSERT INTO treasury_divisions (division_order, icon, title, description, link) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$order, $icon, $title, $desc, $link]);
            $flash_msg = 'New treasury division [' . htmlspecialchars($title) . '] added successfully!';
            $flash_type = 'success';
        } else {
            $flash_msg = 'Division title is required!';
            $flash_type = 'error';
        }
    }

    // 10. Delete Treasury Division
    if ($action === 'delete_division') {
        $del_id = (int)($_POST['division_id'] ?? 0);
        if ($del_id > 0) {
            $stmt = $db->prepare("DELETE FROM treasury_divisions WHERE id = ?");
            $stmt->execute([$del_id]);
            $flash_msg = 'Treasury division removed successfully!';
            $flash_type = 'success';
        }
    }

    // 11. Save Website Settings (Social Media, Contact, RTI, Portal Links, Map & Page i18n)
    if ($action === 'save_site_settings') {
        ensure_treasury_settings_table();
        $allowedKeys = array_keys(get_default_site_settings());
        $postedSettings = $_POST['settings'] ?? [];
        if (is_array($postedSettings)) {
            $upsert = $db->prepare("INSERT INTO `treasury_settings` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
            foreach ($postedSettings as $key => $rawVal) {
                $keyStr = (string)$key;
                $isAllowed = in_array($keyStr, $allowedKeys, true) || (bool)preg_match('/^i18n_(en|si|ta)_[a-zA-Z0-9_]+$/', $keyStr);
                if ($isAllowed) {
                    $val = trim((string)$rawVal);
                    $upsert->execute([$keyStr, $val]);
                }
            }
            get_site_settings(true);
            $flash_msg = ($admin_lang === 'si')
                ? 'වෙබ් අඩවි සැකසුම් සාර්ථකව යාවත්කාලීන කරන ලදී!'
                : (($admin_lang === 'ta') ? 'இணையதள அமைப்புகள் வெற்றிகரமாக புதுப்பிக்கப்பட்டன!' : 'Website settings updated successfully!');
            $flash_type = 'success';
        }
        if (!empty($_POST['ws_tab'])) {
            $_SESSION['active_ws_tab'] = preg_replace('/[^a-z]/', '', (string)$_POST['ws_tab']);
        }
    }

    // 12. Hero Slideshow CRUD (Add / Delete Slide)
    if ($action === 'add_hero_slide') {
        ensure_treasury_settings_table();
        $defaultSlides = [
            'assets/topbar/hero/1.jpg', 'assets/topbar/hero/2.jpg',
            'assets/topbar/hero/3.jpg', 'assets/topbar/hero/4.jpg', 'assets/topbar/hero/5.jpg',
            'assets/topbar/hero/6.jpg', 'assets/topbar/hero/7.jpg', 'assets/topbar/hero/8.jpg',
            'assets/topbar/hero/9.jpg'
        ];
        $curJson = get_site_setting('home_hero_slides', '');
        $slides = ($curJson !== '' && is_array(json_decode($curJson, true))) ? json_decode($curJson, true) : $defaultSlides;

        if (isset($_FILES['hero_slide_file']) && $_FILES['hero_slide_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['hero_slide_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $heroDir = __DIR__ . '/../assets/topbar/hero/';
                if (!is_dir($heroDir)) mkdir($heroDir, 0777, true);
                $fname = 'slide_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
                $dest = $heroDir . $fname;
                if (!compress_image_gd($_FILES['hero_slide_file']['tmp_name'], $dest, 1920, 84)) {
                    move_uploaded_file($_FILES['hero_slide_file']['tmp_name'], $dest);
                }
                if (file_exists($dest)) {
                    array_unshift($slides, 'assets/topbar/hero/' . $fname);
                    $db->prepare("INSERT INTO `treasury_settings` (`setting_key`, `setting_value`) VALUES ('home_hero_slides', ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)")->execute([json_encode(array_values($slides))]);
                    get_site_settings(true);
                    $flash_msg = 'New hero slideshow image added!';
                    $flash_type = 'success';
                }
            } else {
                $flash_msg = 'Invalid image format. Use JPG, PNG, or WEBP.';
                $flash_type = 'error';
            }
        }
        $_SESSION['active_ws_tab'] = 'home';
    }

    if ($action === 'delete_hero_slide') {
        ensure_treasury_settings_table();
        $defaultSlides = [
            'assets/topbar/hero/1.jpg', 'assets/topbar/hero/2.jpg',
            'assets/topbar/hero/3.jpg', 'assets/topbar/hero/4.jpg', 'assets/topbar/hero/5.jpg',
            'assets/topbar/hero/6.jpg', 'assets/topbar/hero/7.jpg', 'assets/topbar/hero/8.jpg',
            'assets/topbar/hero/9.jpg'
        ];
        $curJson = get_site_setting('home_hero_slides', '');
        $slides = ($curJson !== '' && is_array(json_decode($curJson, true))) ? json_decode($curJson, true) : $defaultSlides;
        $delIdx = (int)($_POST['slide_index'] ?? -1);
        if (isset($slides[$delIdx]) && count($slides) > 1) {
            array_splice($slides, $delIdx, 1);
            $db->prepare("INSERT INTO `treasury_settings` (`setting_key`, `setting_value`) VALUES ('home_hero_slides', ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)")->execute([json_encode(array_values($slides))]);
            get_site_settings(true);
            $flash_msg = 'Hero slide removed!';
            $flash_type = 'success';
        } else {
            $flash_msg = 'At least 1 hero slide must remain.';
            $flash_type = 'error';
        }
        $_SESSION['active_ws_tab'] = 'home';
    }

    // =========================================================================
    // POST/REDIRECT/GET (PRG) PATTERN: Prevent form resubmission on F5 refresh
    // =========================================================================
    if (!empty($flash_msg)) {
        $_SESSION['flash_msg'] = $flash_msg;
        $_SESSION['flash_type'] = $flash_type;
    }

    $target_tab = 'view-overview';
    if ($action === 'update_profile' || $action === 'update_password') {
        $target_tab = 'view-profile';
    } elseif ($action === 'add_directive' || $action === 'delete_directive' || $action === 'add_category') {
        $target_tab = 'view-documents';
    } elseif ($action === 'add_division' || $action === 'delete_division') {
        if (!empty($_POST['return_to_ws'])) {
            $target_tab = 'view-site-settings';
            $_SESSION['active_ws_tab'] = 'divisions';
        } else {
            $target_tab = 'view-divisions';
        }
    } elseif ($action === 'save_announcement') {
        $target_tab = 'view-announcements';
    } elseif ($action === 'add_user') {
        $target_tab = 'view-users';
    } elseif ($action === 'resolve_inquiry' || $action === 'delete_inquiry') {
        $target_tab = 'view-inquiries';
    } elseif ($action === 'save_site_settings' || $action === 'add_hero_slide' || $action === 'delete_hero_slide') {
        $target_tab = 'view-site-settings';
    }

    $_SESSION['active_tab'] = $target_tab;

    header('Location: ' . base_url('admin/index.php'));
    exit;
}

// Fetch Real Database Metrics
$total_docs = (int)$db->query("SELECT COUNT(*) FROM treasury_downloads")->fetchColumn();
$total_inquiries = (int)$db->query("SELECT COUNT(*) FROM treasury_inquiries")->fetchColumn();
$pending_inquiries = (int)$db->query("SELECT COUNT(*) FROM treasury_inquiries WHERE status = 'Pending'")->fetchColumn();
$total_announcements = (int)$db->query("SELECT COUNT(*) FROM treasury_announcements WHERE is_active = 1")->fetchColumn();
$total_users = (int)$db->query("SELECT COUNT(*) FROM treasury_admins")->fetchColumn();
$total_divisions = (int)$db->query("SELECT COUNT(*) FROM treasury_divisions")->fetchColumn();

// Fetch Data for Tables and Charts
$inquiries_list = $db->query("SELECT * FROM treasury_inquiries ORDER BY created_at DESC")->fetchAll();
ensure_treasury_institutions_table();
$downloads_list = $db->query("SELECT dl.*, ti.name_si AS inst_name_si FROM treasury_downloads dl LEFT JOIN treasury_institutions ti ON ti.inst_code COLLATE utf8mb4_unicode_ci = dl.institution_code COLLATE utf8mb4_unicode_ci ORDER BY dl.id DESC LIMIT 50")->fetchAll();
$users_list = $db->query("SELECT id, full_name, username, email, role, created_at FROM treasury_admins ORDER BY id ASC")->fetchAll();
$divisions_list = $db->query("SELECT * FROM treasury_divisions ORDER BY division_order ASC, id ASC")->fetchAll();
$active_announcement = $db->query("SELECT * FROM treasury_announcements WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetch();
$default_ref_no = get_next_directive_ref_no($db, 'circular', 1);
$site_settings = get_site_settings();

// Categorization Counts for Donut Chart (Synchronized with Real DB Data)
$cat_counts = [];
$stmt_cats = $db->query("SELECT category, COUNT(*) as cnt FROM treasury_downloads GROUP BY category");
while ($r = $stmt_cats->fetch(PDO::FETCH_ASSOC)) {
    $cat_counts[strtolower($r['category'])] = (int)$r['cnt'];
}

$rate_books_count = (int)$db->query("SELECT COUNT(*) FROM treasury_downloads WHERE category IN ('prints', 'rate_book')")->fetchColumn();
$circulars_count = (int)$db->query("SELECT COUNT(*) FROM treasury_downloads WHERE category = 'circular'")->fetchColumn();
$apps_count = (int)$db->query("SELECT COUNT(*) FROM treasury_downloads WHERE category IN ('formats', 'form', 'application')")->fetchColumn();
$gazettes_count = (int)$db->query("SELECT COUNT(*) FROM treasury_downloads WHERE category IN ('payment', 'rti', 'gazette', 'report')")->fetchColumn();

// Synchronize remaining or unmapped categories with circulars
$total_classified = $rate_books_count + $circulars_count + $apps_count + $gazettes_count;
if ($total_classified < $total_docs) {
    $circulars_count += ($total_docs - $total_classified);
    $total_classified = $total_docs;
}

if ($total_classified > 0) {
    $pct_rate_books = (int)round(($rate_books_count / $total_classified) * 100);
    $pct_circulars = (int)round(($circulars_count / $total_classified) * 100);
    $pct_apps = (int)round(($apps_count / $total_classified) * 100);
    $pct_gazettes = max(0, 100 - ($pct_rate_books + $pct_circulars + $pct_apps));
} else {
    $pct_rate_books = 0;
    $pct_circulars = 0;
    $pct_apps = 0;
    $pct_gazettes = 0;
}

// Fetch Real Division Document Statistics for Column Bar Chart
$division_stats = $db->query("
    SELECT d.id, d.title, d.icon, d.division_order, COUNT(dl.id) as doc_count 
    FROM treasury_divisions d 
    LEFT JOIN treasury_downloads dl ON (dl.division_id = d.id) 
    GROUP BY d.id, d.title, d.icon, d.division_order 
    ORDER BY d.division_order ASC
")->fetchAll(PDO::FETCH_ASSOC);

$max_div_docs = 1;
foreach ($division_stats as $ds) {
    if ((int)$ds['doc_count'] > $max_div_docs) {
        $max_div_docs = (int)$ds['doc_count'];
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($admin_lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ta('nav_dashboard'); ?> | <?php echo ta('brand_main'); ?> - <?php echo ta('brand_sub'); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo base_url('assets/topbar/Emblem_of_Sri_Lanka.svg'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Sinhala:wght@400;500;600;700&family=Noto+Sans+Tamil:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            /* Department of Provincial Treasury NWP Theme */
            --bg-canvas: #F8FAFC;
            --bg-sidebar: #3D0912;
            --bg-sidebar-hover: rgba(255, 255, 255, 0.08);
            --bg-card: #FFFFFF;
            --border-soft: #E2E8F0;
            --border-subtle: #CBD5E1;
            
            --text-main: #0F172A;
            --text-muted: #64748B;
            --text-subtle: #94A3B8;
            
            /* Official Treasury Palette */
            --color-navy: #6E1320;
            --color-blue: #881337;
            --color-blue-dark: #6E1320;
            --color-blue-light: #FFE4E8;
            --color-gold: #ECAC58;
            --color-gold-dark: #D97706;
            --color-maroon: #6E1320;
            --color-emerald: #059669;
            --color-emerald-dark: #047857;
            
            --radius-xl: 24px;
            --radius-lg: 16px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --radius-pill: 9999px;
            
            --shadow-card: 0 4px 20px -2px rgba(78, 13, 23, 0.06), 0 2px 6px -1px rgba(78, 13, 23, 0.03);
            --shadow-hover: 0 12px 28px -4px rgba(78, 13, 23, 0.12), 0 4px 10px -2px rgba(78, 13, 23, 0.05);
            --transition-smooth: all 0.25s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        @font-face {
            font-family: 'Iskoola Pota';
            src: local('Iskoola Pota'), local('IskoolaPota'), url('<?php echo base_url('assets/fonts/iskpota.ttf'); ?>') format('truetype');
            font-weight: 100 900;
            font-style: normal;
            unicode-range: U+0D80-0DFF, U+200C-200D;
            font-display: swap;
        }

        html {
            font-size: 17px;
        }

        body {
            font-family: 'Iskoola Pota', 'Plus Jakarta Sans', 'Noto Sans Sinhala', 'Noto Sans Tamil', sans-serif;
            background-color: var(--bg-canvas);
            color: var(--text-main);
            height: 100vh;
            max-height: 100vh;
            display: flex;
            overflow: hidden; /* Complete No-Scroll App Canvas */
        }

        button, input, select, textarea {
            font-family: inherit;
        }

        /* ==========================================================================
           1. SIDEBAR (COMPACT NO-SCROLL EXECUTIVE DESIGN)
           ========================================================================== */
        .app-sidebar {
            width: 280px;
            height: 100vh;
            max-height: 100vh;
            background: linear-gradient(180deg, #3D0912 0%, #4E0D17 100%);
            color: #FFFFFF;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 4px 0 24px rgba(61, 9, 18, 0.2);
            overflow: hidden; /* 100% No Scrollbar */
            box-sizing: border-box;
        }

        .sidebar-brand {
            padding: 14px 16px 10px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            flex-shrink: 0;
        }

        .sidebar-emblems {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .sidebar-crest {
            height: 36px;
            width: auto;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.3));
            object-fit: contain;
        }

        .sidebar-logo {
            height: 38px;
            width: auto;
            max-width: 42px;
            border-radius: 0 !important;
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.35));
            object-fit: contain;
        }

        .sidebar-title {
            font-size: 0.82rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #FFFFFF;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .sidebar-sub {
            font-size: 0.68rem;
            color: var(--color-gold);
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* Sidebar Profile Card */
        .sidebar-user-card {
            margin: 8px 12px 6px 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: var(--radius-md);
            padding: 8px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .sidebar-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--color-blue) 0%, var(--color-navy) 100%);
            border: 1.5px solid var(--color-gold);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }

        .sidebar-user-info {
            overflow: hidden;
            flex: 1;
            min-width: 0;
        }

        .sidebar-user-name {
            font-size: 0.8rem;
            font-weight: 700;
            color: #FFFFFF;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.2;
        }

        .sidebar-role-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: rgba(236, 172, 88, 0.18);
            color: var(--color-gold);
            font-size: 0.62rem;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: var(--radius-pill);
            letter-spacing: 0.4px;
            margin-top: 2px;
            line-height: 1.2;
        }

        .sidebar-user-dept {
            font-size: 0.66rem;
            color: #94A3B8;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.1;
        }

        /* Navigation Menu - Compact & Guaranteed No Scroll */
        .sidebar-nav {
            list-style: none;
            padding: 4px 10px 10px 10px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-evenly;
            overflow: hidden; /* No scrollbar */
            margin: 0;
        }

        .nav-item {
            margin-bottom: 2px;
        }

        .nav-btn {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: transparent;
            border: none;
            border-radius: var(--radius-md);
            color: #CBD5E1;
            font-size: 0.82rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: var(--transition-smooth);
            text-align: left;
            position: relative;
            line-height: 1.3;
        }

        .nav-btn span:not(.nav-icon):not(.nav-badge) {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .nav-btn:hover {
            background: var(--bg-sidebar-hover);
            color: #FFFFFF;
            transform: translateX(3px);
        }

        .nav-btn.active {
            background: linear-gradient(90deg, rgba(136, 19, 55, 0.28) 0%, rgba(136, 19, 55, 0.08) 100%);
            color: #FFFFFF;
            font-weight: 700;
            border-left: 3.5px solid var(--color-blue);
        }

        .nav-icon {
            font-size: 1.05rem;
            width: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .nav-badge {
            margin-left: auto;
            background: var(--color-gold);
            color: #3D0912;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 1px 7px;
            border-radius: var(--radius-pill);
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }

        .sidebar-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.08);
            margin: 4px 10px;
            flex-shrink: 0;
        }

        .nav-btn-signout:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #FCA5A5;
        }
        
        /* ==========================================================================
           2. MAIN APP CONTENT CONTAINER
           ========================================================================== */
        .app-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
            background-color: #F8D7DC;
            background-image:
                radial-gradient(ellipse 68% 60% at 14% 28%, rgba(232, 165, 174, 0.88) 0%, rgba(248, 215, 220, 0.45) 48%, transparent 75%),
                radial-gradient(ellipse 70% 58% at 84% 26%, rgba(255, 255, 255, 0.92) 0%, rgba(255, 245, 246, 0.65) 45%, transparent 78%),
                radial-gradient(ellipse 75% 55% at 72% 88%, rgba(240, 188, 196, 0.85) 0%, rgba(252, 224, 228, 0.4) 55%, transparent 80%),
                radial-gradient(ellipse 55% 45% at 22% 90%, rgba(255, 245, 246, 0.85) 0%, transparent 70%),
                linear-gradient(128deg, #E8A5AE 0%, #FBE8EB 36%, #FFF7F8 62%, #F4C6CD 100%);
        }

        /* Topbar Header */
        .main-topbar {
            height: 64px;
            background: #FFFFFF;
            border-bottom: 1px solid var(--border-soft);
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            z-index: 90;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }

        .topbar-welcome {
            display: flex;
            flex-direction: column;
        }

        .topbar-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--color-navy);
            display: flex;
            align-items: center;
            gap: 8px;
            line-height: 1.2;
        }

        .topbar-sub {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
            margin-top: 3px;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        /* Language Pill Dropdown */
        .lang-pill-wrap {
            position: relative;
        }

        .lang-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 12px;
            background: #F1F5F9;
            border: 1px solid var(--border-soft);
            border-radius: var(--radius-pill);
            color: var(--text-main);
            font-size: 0.78rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            transition: var(--transition-smooth);
        }

        .lang-pill-btn:hover {
            background: #E2E8F0;
            border-color: #CBD5E1;
        }

        .lang-dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background: #FFFFFF;
            border: 1px solid var(--border-soft);
            border-radius: var(--radius-md);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            min-width: 140px;
            padding: 6px;
            z-index: 1000;
        }

        .lang-dropdown-menu.show {
            display: block;
            animation: fadeInDown 0.2s ease;
        }

        .lang-opt-btn {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: transparent;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--text-main);
            cursor: pointer;
            text-align: left;
            transition: var(--transition-smooth);
        }

        .lang-opt-btn:hover {
            background: #F1F5F9;
            color: var(--color-blue);
        }

        .lang-opt-btn.active {
            background: #FFE4E8;
            color: #6E1320;
            font-weight: 700;
        }

        /* Admin Font Size Selector Pill */
        .admin-font-aa {
            font-weight: 800;
            color: #881337;
            letter-spacing: -0.4px;
        }

        .admin-font-menu {
            min-width: 195px;
            padding: 8px;
        }

        .admin-font-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.74rem;
            font-weight: 700;
            color: #0F172A;
            padding: 2px 6px 7px 6px;
            margin-bottom: 5px;
            border-bottom: 1px solid var(--border-soft);
        }

        .admin-font-badge {
            background: #FFE4E8;
            color: #881337;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
        }

        .admin-font-tag {
            margin-left: auto;
            font-size: 0.75rem;
            font-weight: 800;
            opacity: 0.8;
        }

        /* Profile Pill Button */
        .profile-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 34px;
            padding: 0 12px 0 5px;
            background: #F8FAFC;
            border: 1px solid var(--border-soft);
            border-radius: var(--radius-pill);
            white-space: nowrap;
            cursor: pointer;
            transition: var(--transition-smooth);
        }

        .profile-pill-btn:hover {
            background: #F1F5F9;
            border-color: #CBD5E1;
        }

        .profile-pill-avatar {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--color-blue);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.74rem;
            font-weight: 700;
        }

        .profile-pill-name {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-main);
            text-transform: capitalize;
        }

        /* Signout Pill */
        .signout-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 12px;
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FEE2E2;
            border-radius: var(--radius-pill);
            font-size: 0.78rem;
            font-weight: 700;
            white-space: nowrap;
            cursor: pointer;
            text-decoration: none;
            transition: var(--transition-smooth);
        }

        .signout-pill-btn:hover {
            background: #FEE2E2;
            color: #B91C1C;
            transform: translateY(-1px);
        }

        /* Content Views Body */
        .dashboard-content {
            padding: 20px 28px 24px 28px;
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .dashboard-content::-webkit-scrollbar {
            width: 6px;
        }
        .dashboard-content::-webkit-scrollbar-track {
            background: transparent;
        }
        .dashboard-content::-webkit-scrollbar-thumb {
            background: rgba(78, 13, 23, 0.15);
            border-radius: 10px;
        }
        .dashboard-content::-webkit-scrollbar-thumb:hover {
            background: rgba(78, 13, 23, 0.3);
        }

        .content-view {
            display: none;
        }

        .content-view.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        /* Flash Message Banner */
        .alert-banner {
            padding: 14px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .alert-banner.success {
            background: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }

        .alert-banner.error {
            background: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        /* ==========================================================================
           3. 4 3D CLAYMORPHIC GRADIENT METRIC CARDS (Exact match to reference)
           ========================================================================== */
        .metric-cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 20px;
            align-items: stretch;
        }

        .metric-card {
            border-radius: var(--radius-xl);
            padding: 14px 16px;
            position: relative;
            overflow: hidden;
            color: #FFFFFF;
            min-height: 132px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 10px 25px -4px rgba(0, 0, 0, 0.12), 0 4px 10px -2px rgba(0, 0, 0, 0.06);
            transition: var(--transition-smooth);
        }

        .metric-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px -4px rgba(0, 0, 0, 0.18), 0 6px 14px -2px rgba(0, 0, 0, 0.08);
        }

        /* Card 1: Deep Treasury Navy - Circulars & Rate Books */
        .metric-card.card-navy {
            background: linear-gradient(135deg, #6E1320 0%, #4E0D17 50%, #3D0912 100%);
            border-top: 3px solid #ECAC58;
        }

        /* Card 2: Treasury Gold - Citizen Inquiries */
        .metric-card.card-amber {
            background: linear-gradient(135deg, #EAA023 0%, #D97706 100%);
            border-top: 3px solid #FDE68A;
        }

        /* Card 3: Treasury Ocean Blue - Announcements */
        .metric-card.card-maroon {
            background: linear-gradient(135deg, #881337 0%, #6E1320 50%, #5A101B 100%);
            border-top: 3px solid #FDA4AF;
        }

        /* Card 4: Treasury Teal / Emerald - Divisions */
        .metric-card.card-emerald {
            background: linear-gradient(135deg, #00B896 0%, #0d9488 50%, #0f766e 100%);
            border-top: 3px solid #6EE7B7;
        }

        .metric-val {
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 4px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .metric-label {
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: 0.2px;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 18px;
            line-height: 1.3;
        }

        .metric-sub {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
            line-height: 1.35;
            max-width: 72%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }

        .metric-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(8px);
            border-radius: var(--radius-pill);
            color: #FFFFFF;
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            width: fit-content;
            position: relative;
            z-index: 2;
            transition: var(--transition-smooth);
        }

        .metric-action-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(2px);
        }

        /* Real-Time Website Analytics Panel (4 Categories) */
        .rt-analytics-panel {
            background: #FFFFFF;
            border: 1.5px solid #FECDD3;
            border-radius: var(--radius-lg);
            padding: 14px 18px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-card);
        }
        .rt-analytics-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }
        .rt-analytics-title {
            font-size: 0.98rem;
            font-weight: 800;
            color: #3D0912;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .rt-live-meta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.74rem;
            color: #64748B;
            font-weight: 600;
        }
        .rt-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #047857;
            font-weight: 800;
            font-size: 0.70rem;
            letter-spacing: 0.4px;
        }
        .rt-analytics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
        }
        .rt-stat-card {
            background: linear-gradient(135deg, #FFFDFD 0%, #FFF5F6 100%);
            border: 1.5px solid #FECDD3;
            border-radius: 14px;
            padding: 10px 14px;
            display: flex;
            flex-direction: column;
            gap: 3px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .rt-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(78, 13, 23, 0.10);
        }
        .rt-stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .rt-stat-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: #6E1320;
        }
        .rt-stat-icon {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: linear-gradient(135deg, #4E0D17 0%, #881337 100%);
            color: #FDE68A;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.92rem;
            flex-shrink: 0;
        }
        .rt-stat-val {
            font-size: 2.05rem;
            font-weight: 800;
            color: #3D0912;
            line-height: 1.05;
        }
        .rt-stat-sub {
            font-size: 0.74rem;
            color: #64748B;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .rt-stat-sub strong {
            color: #881337;
        }
        @media (max-width: 1100px) {
            .rt-analytics-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 600px) {
            .rt-analytics-grid { grid-template-columns: 1fr; }
        }

        /* 3D Claymorphic Icons positioned on the right */
        .clay-3d-graphic {
            position: absolute;
            right: 12px;
            bottom: 12px;
            width: 56px;
            height: 56px;
            pointer-events: none;
            filter: drop-shadow(0 8px 14px rgba(0, 0, 0, 0.25));
        }

        /* ==========================================================================
           4. VISUAL DISTRIBUTION & ANALYTICS SECTION (Donut + Bar Chart)
           ========================================================================== */
        .analytics-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
            margin-bottom: 28px;
        }

        .chart-card {
            background: linear-gradient(145deg, #FFFFFF 0%, #FFF5F6 58%, #FFE4E8 100%);
            border-radius: var(--radius-xl);
            border: 1px solid #FECDD3;
            padding: 24px 26px;
            box-shadow: var(--shadow-card);
            position: relative;
        }

        .chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--color-navy);
            line-height: 1.2;
        }

        .chart-sub {
            font-size: 0.78rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .live-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            background: #F0FDF4;
            color: #166534;
            border: 1px solid #DCFCE7;
            border-radius: var(--radius-pill);
            font-size: 0.74rem;
            font-weight: 700;
        }

        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #22C55E;
            animation: pulse 1.8s infinite;
        }

        /* Donut Chart Presentation */
        .donut-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 24px;
            padding: 10px 0;
        }

        .donut-svg-box {
            position: relative;
            width: 170px;
            height: 170px;
            flex-shrink: 0;
        }

        .donut-center-badge {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            pointer-events: none;
        }

        .donut-center-num {
            font-size: 1.7rem;
            font-weight: 800;
            color: var(--color-navy);
            line-height: 1;
        }

        .donut-center-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            margin-top: 2px;
        }

        .donut-legend {
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }

        .legend-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-main);
        }

        .legend-dot-label {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .legend-color-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .legend-val {
            font-weight: 700;
            color: var(--text-muted);
            font-size: 0.78rem;
        }

        /* Bar Chart Presentation */
        .bar-chart-wrap {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            height: 170px;
            padding: 16px 10px 0 10px;
            border-bottom: 2px solid #E2E8F0;
            gap: 12px;
        }

        .bar-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            justify-content: flex-end;
            position: relative;
        }

        .bar-val-badge {
            font-size: 0.72rem;
            font-weight: 800;
            color: var(--color-navy);
            margin-bottom: 6px;
        }

        .bar-pill {
            width: 36px;
            border-radius: 8px 8px 3px 3px;
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            cursor: pointer;
        }

        .bar-pill:hover {
            opacity: 0.92;
            transform: scaleY(1.04);
            transform-origin: bottom;
        }

        .bar-pill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            border-radius: 8px 8px 0 0;
            background: rgba(255, 255, 255, 0.4);
        }

        .bar-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            text-align: center;
            margin-top: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 80px;
        }

        /* ==========================================================================
           5. DATA TABLES & CONTENT CARDS
           ========================================================================== */
        .content-card {
            background: linear-gradient(145deg, #FFFFFF 0%, #FFF5F6 58%, #FFE4E8 100%);
            border-radius: var(--radius-xl);
            border: 1px solid #FECDD3;
            padding: 26px 28px;
            box-shadow: var(--shadow-card);
            margin-bottom: 28px;
        }

        .card-head-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 14px;
        }

        .card-head-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--color-navy);
        }

        .card-head-sub {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .btn-action-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            background: linear-gradient(135deg, var(--color-blue) 0%, var(--color-blue-dark) 100%);
            color: #FFFFFF;
            border: none;
            border-radius: var(--radius-pill);
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition-smooth);
            box-shadow: 0 4px 12px rgba(136, 19, 55, 0.25);
        }

        .btn-action-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(136, 19, 55, 0.35);
        }

        /* Modern Table Style */
        .data-table-wrap {
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-soft);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
            text-align: left;
        }

        .data-table th {
            background: #F8FAFC;
            color: var(--color-navy);
            font-weight: 700;
            padding: 13px 16px;
            border-bottom: 1px solid var(--border-soft);
            white-space: nowrap;
        }

        .data-table td {
            padding: 13px 16px;
            border-bottom: 1px solid #F1F5F9;
            color: var(--text-main);
            vertical-align: middle;
        }

        .data-table tr:hover td {
            background-color: #F8FAFC;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: var(--radius-pill);
            font-size: 0.74rem;
            font-weight: 700;
        }

        .status-pill.Pending {
            background: #FEF3C7;
            color: #92400E;
        }

        .status-pill.Resolved {
            background: #D1FAE5;
            color: #065F46;
        }

        .btn-tbl-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            transition: var(--transition-smooth);
        }

        .btn-tbl-resolve {
            background: #10B981;
            color: #FFFFFF;
        }

        .btn-tbl-resolve:hover {
            background: #059669;
        }

        .btn-tbl-delete {
            background: #FEE2E2;
            color: #DC2626;
        }

        .btn-tbl-delete:hover {
            background: #FCA5A5;
        }

        /* Form Controls */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 800;
            color: #3D0912;
            margin-bottom: 6px;
            letter-spacing: 0.1px;
        }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #FDA4AF;
            border-radius: var(--radius-md);
            font-size: 0.88rem;
            font-weight: 600;
            font-family: inherit;
            color: #0F172A;
            background: #FFFFFF;
            box-shadow: 0 2px 6px rgba(78, 13, 23, 0.06), inset 0 1px 2px rgba(15, 23, 42, 0.03);
            transition: var(--transition-smooth);
        }

        .form-control::placeholder {
            color: #64748B;
            font-weight: 500;
        }

        .form-control:hover {
            border-color: #ECAC58;
        }

        .form-control:focus {
            outline: none;
            border-color: #881337;
            background: #FFFFFF;
            box-shadow: 0 0 0 3.5px rgba(136, 19, 55, 0.2), 0 4px 12px rgba(136, 19, 55, 0.12);
        }

        textarea.form-control {
            min-height: 80px;
            resize: vertical;
        }

        /* Modal Dialog */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(61, 9, 18, 0.6);
            backdrop-filter: blur(8px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-overlay.show {
            display: flex;
            animation: fadeIn 0.2s ease;
        }

        .modal-box {
            background: #FFFFFF;
            border-radius: var(--radius-xl);
            max-width: 540px;
            width: 100%;
            padding: 28px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-soft);
            padding-bottom: 14px;
        }

        .modal-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--color-navy);
        }

        .modal-close {
            background: transparent;
            border: none;
            font-size: 1.25rem;
            cursor: pointer;
            color: var(--text-muted);
        }

        /* Toast Welcome Banner at Bottom Right */
        .toast-notify {
            position: fixed;
            bottom: 24px;
            right: 28px;
            background: #6E1320;
            color: #FFFFFF;
            border: 1px solid var(--color-blue);
            padding: 12px 20px;
            border-radius: var(--radius-pill);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.86rem;
            font-weight: 700;
            z-index: 9999;
            animation: slideUpToast 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideUpToast {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        /* Responsive Breakpoints */
        @media (max-width: 1200px) {
            .metric-cards-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .analytics-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            .app-sidebar {
                display: none;
            }
            .metric-cards-grid {
                grid-template-columns: 1fr;
            }
            .main-topbar {
                padding: 0 16px;
            }
            .dashboard-content {
                padding: 20px 16px;
            }
        }
    
        /* ==========================================================================
           OFFICER PROFILE & SECURITY (TWIN CARD SYSTEM THEME)
           ========================================================================== */
        .officer-page-header {
            margin-bottom: 18px;
        }
        .officer-main-title {
            font-size: 1.35rem;
            font-weight: 800;
            color: #3D0912;
            line-height: 1.2;
            margin-bottom: 4px;
        }
        .officer-main-sub {
            font-size: 0.82rem;
            color: #64748B;
            margin: 0;
        }
        .officer-twin-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            max-width: 1240px;
            align-items: stretch;
        }
        @media (max-width: 980px) {
            .officer-twin-cards {
                grid-template-columns: 1fr;
            }
        }
        .directive-form-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.95fr;
            gap: 18px;
            align-items: stretch;
        }
        @media (max-width: 980px) {
            .directive-form-grid {
                grid-template-columns: 1fr;
            }
        }
        /* Directive Category Filter Bar */
        .directive-filter-bar {
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: linear-gradient(145deg, #FFF9FA 0%, #FDF2F4 100%);
            border: 1px solid #FECDD3;
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }
        .directive-search-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #FFFFFF;
            border: 1.5px solid #CBD5E1;
            border-radius: 10px;
            padding: 9px 14px;
            width: 100%;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .directive-search-box:focus-within {
            border-color: #881337;
            box-shadow: 0 0 0 3px rgba(136, 19, 55, 0.12);
        }
        .directive-search-box input {
            font-family: inherit;
            border: none;
            outline: none;
            font-size: 0.85rem;
            color: #1E293B;
            width: 100%;
            background: transparent;
        }
        .directive-search-box input::placeholder {
            color: #94A3B8;
        }
        .directive-search-box .search-icon {
            font-size: 0.95rem;
            color: #64748B;
            flex-shrink: 0;
        }
        .category-pills-wrap {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 7px;
            width: 100%;
            padding-top: 2px;
        }
        .cat-pill-btn {
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #FFFFFF;
            color: #475569;
            border: 1px solid #CBD5E1;
            border-radius: 999px;
            padding: 5px 11px;
            font-size: 0.78rem;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .cat-pill-btn:hover {
            background: #F1F5F9;
            color: var(--color-navy);
            border-color: #94A3B8;
            transform: translateY(-1px);
        }
        .cat-pill-btn.active {
            background: linear-gradient(135deg, #3D0912, #6E1320);
            color: #FFFFFF;
            border-color: #3D0912;
            box-shadow: 0 2px 6px rgba(61, 9, 18, 0.2);
        }
        .cat-pill-badge {
            background: #F1F5F9;
            color: #3D0912;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            line-height: 1.3;
            transition: all 0.2s ease;
        }
        .cat-pill-btn.active .cat-pill-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #FFFFFF;
        }
        .officer-white-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 18px;
            padding: 24px 26px;
            box-shadow: 0 4px 20px rgba(61, 9, 18, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .officer-card-head {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 18px;
            padding-bottom: 16px;
            border-bottom: 1px solid #F1F5F9;
        }
        .officer-avatar-box {
            position: relative;
            width: 76px;
            height: 76px;
            flex-shrink: 0;
        }
        .officer-avatar-frame {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            border: 2.5px solid #881337;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(136, 19, 55, 0.22);
            background: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .officer-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }
        .officer-avatar-placeholder {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: linear-gradient(135deg, #881337 0%, #3D0912 100%);
            color: #FFFFFF;
            font-size: 1.8rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .officer-camera-badge {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #3D0912;
            border: 2px solid #FFFFFF;
            color: #FFFFFF;
            font-size: 0.72rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
            transition: all 0.2s ease;
        }
        .officer-camera-badge:hover {
            background: #881337;
            transform: scale(1.1);
        }
        .officer-title-area {
            flex: 1;
            min-width: 0;
        }
        .officer-name-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #3D0912;
            margin: 0 0 6px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .officer-badge-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }
        .officer-role-pill {
            background: #3D0912;
            color: #FFFFFF;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .officer-unit-text {
            font-size: 0.8rem;
            color: #64748B;
            font-weight: 600;
        }
        .officer-photo-btn-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-officer-photo {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            background: #F1F5F9;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            font-size: 0.76rem;
            font-weight: 700;
            color: #334155;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-officer-photo:hover {
            background: #E2E8F0;
            color: #3D0912;
        }
        .officer-remove-photo {
            font-size: 0.74rem;
            color: #EF4444;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
        }
        .officer-field {
            margin-bottom: 13px;
        }
        .officer-label {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #334155;
            margin-bottom: 5px;
            display: block;
        }
        .officer-input {
            width: 100%;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 0.88rem;
            color: #0F172A;
            background: #FFFFFF;
            font-family: inherit;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }
        .officer-input:focus {
            border-color: #881337;
            outline: none;
            box-shadow: 0 0 0 3px rgba(136, 19, 55, 0.15);
        }
        .officer-input-disabled {
            background: #F8FAFC !important;
            color: #64748B !important;
            cursor: not-allowed;
        }
        .officer-field-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .btn-officer-action {
            width: 100%;
            padding: 12px 24px;
            border-radius: 50px;
            background: linear-gradient(135deg, #3D0912 0%, #6E1320 100%);
            color: #FFFFFF;
            font-size: 0.92rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(61, 9, 18, 0.25);
            transition: all 0.2s ease;
            margin-top: 10px;
        }
        .btn-officer-action:hover {
            background: linear-gradient(135deg, #881337 0%, #3D0912 100%);
            box-shadow: 0 6px 18px rgba(136, 19, 55, 0.35);
            transform: translateY(-1px);
        }
        .security-card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .security-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #3D0912;
            margin: 0 0 3px 0;
        }
        .security-sub {
            font-size: 0.78rem;
            color: #64748B;
            margin: 0;
        }
        .badge-2fa-pill {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FCD34D;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 4px 12px;
            border-radius: 20px;
            white-space: nowrap;
        }
        .security-notice-banner {
            background: #FFF5F6;
            border: 1px solid #FECDD3;
            color: #6E1320;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.78rem;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 15px;
        }
        .officer-pass-box {
            position: relative;
            display: flex;
            align-items: center;
        }
        .officer-input-pass {
            padding-right: 42px !important;
        }
        .btn-eye-toggle {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            font-size: 0.95rem;
            cursor: pointer;
            color: #64748B;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
        }
        .btn-eye-toggle:hover {
            color: #881337;
        }

        /* Auto-Translate Announcement Styles */
        .ticker-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 16px;
        }
        .btn-auto-translate-all {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            background: linear-gradient(135deg, #6E1320 0%, #3D0912 100%);
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(61, 9, 18, 0.2);
            transition: all 0.2s ease;
        }
        .btn-auto-translate-all:hover {
            background: linear-gradient(135deg, #881337 0%, #3D0912 100%);
            transform: translateY(-1px);
            box-shadow: 0 5px 14px rgba(136, 19, 55, 0.3);
        }
        .smart-translate-banner {
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 11px 16px;
            font-size: 0.8rem;
            color: #92400E;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            line-height: 1.45;
        }
        .smart-translate-banner strong {
            color: #78350F;
        }
        .ticker-field-box {
            margin-bottom: 18px;
        }
        .ticker-field-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .ticker-lang-label {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #334155;
        }
        .btn-translate-single {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 700;
            color: #334155;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-translate-single:hover {
            background: #E2E8F0;
            color: #3D0912;
            border-color: #94A3B8;
        }

        /* Website Settings Sub-Navigation Panel (Standalone Section Pills) */
        .ws-subnav-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            padding: 0 0 14px 0;
            background: transparent;
            border: none;
            border-bottom: 1px solid #F1F5F9;
            border-radius: 0;
            margin-bottom: 18px;
            box-shadow: none;
        }
        .ws-subnav-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            border-radius: 999px;
            border: 1.5px solid #E2E8F0;
            background: #FFFFFF;
            color: #3D0912;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }
        .ws-subnav-btn:hover {
            background: #FFF1F2;
            border-color: #881337;
            color: #4E0D17;
        }
        .ws-subnav-btn.active {
            background: linear-gradient(135deg, #4E0D17 0%, #6E1320 100%);
            border-color: #ECAC58;
            color: #FFFFFF;
            font-weight: 700;
            box-shadow: 0 3px 10px rgba(78, 13, 23, 0.22);
        }
        .ws-subpanel {
            display: none;
            flex-direction: column;
            gap: 16px;
        }
        .ws-subpanel.active {
            display: flex;
        }
        .ws-subpanel .form-row {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)) !important;
            gap: 12px !important;
            align-items: start;
        }
        .ws-subpanel .form-row > div {
            min-width: 0;
        }
        @media (max-width: 768px) {
            .ws-subpanel .form-row {
                grid-template-columns: 1fr !important;
            }
        }
        .ws-hero-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 12px;
        }
        .ws-hero-thumb {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            border: 1.5px solid #FECDD3;
            background: #0F172A;
            height: 92px;
        }
        .ws-hero-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .ws-hero-del {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(220, 38, 38, 0.9);
            color: #FFFFFF;
            border: none;
            border-radius: 6px;
            padding: 2px 7px;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
        }
        .ticker-textarea {
            width: 100%;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 0.88rem;
            font-family: inherit;
            color: #0F172A;
            background: #FFFFFF;
            line-height: 1.5;
            box-sizing: border-box;
            transition: all 0.2s ease;
            resize: vertical;
            min-height: 72px;
        }
        .ticker-textarea:focus {
            border-color: #881337;
            outline: none;
            box-shadow: 0 0 0 3px rgba(136, 19, 55, 0.15);
        }

        /* ==========================================================================
           FULL SCREEN NO-SCROLL PUBLISH DIRECTIVE VIEW
           ========================================================================== */
        #view-publish-directive.active {
            display: flex;
            flex-direction: column;
            height: calc(100vh - 116px);
            max-height: calc(100vh - 116px);
            width: 100%;
        }

        .publish-fullscreen-card {
            width: 100% !important;
            max-width: 100% !important;
            height: 100% !important;
            max-height: 100% !important;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 14px 20px !important;
            margin-bottom: 0 !important;
            box-sizing: border-box;
            overflow: hidden;
        }

        .publish-fullscreen-card .card-head-row {
            margin-bottom: 10px !important;
            padding-bottom: 8px !important;
        }

        .publish-fullscreen-form {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
            margin: 0;
        }

        .publish-fullscreen-grid {
            flex: 1;
            display: grid;
            grid-template-columns: 1.15fr 0.95fr;
            gap: 16px;
            align-items: stretch;
            min-height: 0;
        }

        .publish-panel-box {
            background: linear-gradient(145deg, #FFFFFF 0%, #FFF5F6 60%, #FCE7EA 100%);
            border: 1px solid #FECDD3;
            border-radius: 14px;
            padding: 12px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 7px;
            min-height: 0;
            box-sizing: border-box;
        }

        .publish-fullscreen-form .form-label {
            font-size: 0.77rem !important;
            margin-bottom: 2px !important;
        }

        .publish-fullscreen-form .form-control {
            padding: 6px 10px !important;
            font-size: 0.81rem !important;
        }

        .publish-panel-head {
            font-weight: 800;
            color: var(--color-navy);
            font-size: 0.84rem;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 6px;
            border-bottom: 1.5px solid #E2E8F0;
        }

        .publish-upload-zone {
            background: #FFFFFF;
            border: 1.5px dashed #881337;
            border-radius: 12px;
            padding: 14px 16px;
            transition: var(--transition-smooth);
        }

        .publish-upload-zone:hover {
            border-color: #6E1320;
            background: #FFF5F6;
        }

        /* No-scroll styling for Category Modal */
        #modal-add-category .modal-box {
            max-width: 860px !important;
            width: 95% !important;
            padding: 22px 26px !important;
            max-height: 94vh !important;
            overflow-y: hidden !important;
        }

        #modal-add-category .cat-modal-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.95fr;
            gap: 22px;
            align-items: stretch;
        }

        #modalExistingCatsList::-webkit-scrollbar {
            width: 5px;
        }
        #modalExistingCatsList::-webkit-scrollbar-track {
            background: #F1F5F9;
            border-radius: 4px;
        }
        #modalExistingCatsList::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 4px;
        }

        @media (max-width: 768px) {
            #modal-add-category .modal-box {
                max-height: 90vh !important;
                overflow-y: auto !important;
                padding: 18px !important;
            }
            #modal-add-category .cat-modal-grid {
                grid-template-columns: 1fr !important;
                gap: 16px !important;
            }
        }

    </style>
</head>
<body>

    <!-- 1. LEFT SIDEBAR NAVIGATION -->
    <aside class="app-sidebar">
        <!-- Brand Crest & Header -->
        <div class="sidebar-brand">
            <div class="sidebar-emblems">
                <img src="<?php echo base_url('assets/topbar/Emblem_of_Sri_Lanka.svg'); ?>" alt="Sri Lanka Emblem" class="sidebar-crest">
                <img src="<?php echo base_url('assets/topbar/nwp-logo.png?v=' . filemtime(__DIR__ . '/../assets/topbar/nwp-logo.png')); ?>" alt="NWP Logo" class="sidebar-logo">
            </div>
            <div class="sidebar-title"><?php echo ta('brand_main'); ?></div>
            <div class="sidebar-sub"><?php echo ta('brand_sub'); ?></div>
        </div>

        <!-- Super Admin Profile Card -->
        <div class="sidebar-user-card">
            <?php if (!empty($current_admin['profile_image'])): ?>
                <img src="<?php echo base_url($current_admin['profile_image']); ?>" alt="Admin Avatar" class="sidebar-avatar" style="object-fit:cover; padding:0;">
            <?php else: ?>
                <div class="sidebar-avatar"><?php echo strtoupper(substr($current_admin['name'], 0, 1)); ?></div>
            <?php endif; ?>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo htmlspecialchars($current_admin['name']); ?></div>
                <div class="sidebar-role-badge">👑 <?php echo ta('super_admin'); ?></div>
                <div class="sidebar-user-dept"><?php echo htmlspecialchars($current_admin['designation'] ?? ta('all_units')); ?></div>
            </div>
        </div>

        <!-- Navigation Menu -->
        <ul class="sidebar-nav">
            <li class="nav-item">
                <button class="nav-btn active" onclick="switchTab('view-overview', this)">
                    <span class="nav-icon">📊</span>
                    <span><?php echo ta('nav_dashboard'); ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-documents', this)">
                    <span class="nav-icon">📑</span>
                    <span><?php echo ta('nav_directives'); ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-publish-directive', this)">
                    <span class="nav-icon">➕</span>
                    <span><?php echo ta('nav_publish'); ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-announcements', this)">
                    <span class="nav-icon">📢</span>
                    <span><?php echo ta('nav_announcements'); ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-inquiries', this)">
                    <span class="nav-icon">📥</span>
                    <span><?php echo ta('nav_inquiries'); ?></span>
                    <?php if ($pending_inquiries > 0): ?>
                        <span class="nav-badge"><?php echo $pending_inquiries; ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-public-downloads', this)">
                    <span class="nav-icon">👤</span>
                    <span><?php echo $admin_lang === 'si' ? 'මහජන බාගත කිරීම්' : ($admin_lang === 'ta' ? 'பொது பதிவிறக்கங்கள்' : 'Public Downloads'); ?></span>
                    <?php if (!empty($new_public_downloads) && $new_public_downloads > 0): ?>
                        <span class="nav-badge" id="pubDlNavBadge"><?php echo $new_public_downloads; ?></span>
                    <?php endif; ?>
                </button>
            </li>

            <li class="sidebar-divider"></li>

            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-users', this)">
                    <span class="nav-icon">👥</span>
                    <span><?php echo ta('nav_users'); ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-divisions', this)">
                    <span class="nav-icon">🏛️</span>
                    <span><?php echo ta('nav_divisions'); ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-profile', this)">
                    <span class="nav-icon">🪪</span>
                    <span><?php echo ta('nav_profile'); ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-btn" onclick="switchTab('view-site-settings', this)">
                    <span class="nav-icon">⚙️</span>
                    <span><?php echo ta('nav_settings'); ?></span>
                </button>
            </li>

            <li class="sidebar-divider"></li>

            <li class="nav-item">
                <button class="nav-btn" onclick="window.open('<?php echo base_url(); ?>', '_blank')">
                    <span class="nav-icon">🌐</span>
                    <span><?php echo ta('nav_portal'); ?> ↗</span>
                </button>
            </li>
            <li class="nav-item">
                <a href="<?php echo base_url('admin/logout.php'); ?>" class="nav-btn nav-btn-signout" style="text-decoration:none;">
                    <span class="nav-icon">🚪</span>
                    <span><?php echo ta('nav_signout'); ?></span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- 2. MAIN APP CONTAINER -->
    <main class="app-main">

        <!-- Topbar Header -->
        <header class="main-topbar">
            <div class="topbar-welcome">
                <h1 class="topbar-title">
                    <?php echo ta('top_welcome'); ?>, <?php echo htmlspecialchars($current_admin['name']); ?> 👋
                </h1>
            </div>

            <div class="topbar-actions">
                <!-- Font Size Selector Pill Dropdown -->
                <div class="lang-pill-wrap" id="admin-font-wrap">
                    <button type="button" class="lang-pill-btn" onclick="toggleAdminFontMenu(event)" title="<?php echo $admin_lang === 'si' ? 'අකුරු ප්‍රමාණය වෙනස් කරන්න' : ($admin_lang === 'ta' ? 'எழுத்து அளவை மாற்றுக' : 'Adjust Font Size'); ?>">
                        <span class="admin-font-aa">Aa</span>
                        <span>⌵</span>
                    </button>
                    <div class="lang-dropdown-menu admin-font-menu" id="admin-font-menu">
                        <div class="admin-font-head">
                            <span><?php echo $admin_lang === 'si' ? 'අකුරු ප්‍රමාණය' : ($admin_lang === 'ta' ? 'எழுத்து அளவு' : 'Font Size'); ?></span>
                            <span class="admin-font-badge" id="admin-font-badge">100%</span>
                        </div>
                        <button type="button" class="lang-opt-btn admin-font-opt" data-size="14" onclick="setAdminFontSize(14, event)">
                            <span><?php echo $admin_lang === 'si' ? 'කුඩා (Small)' : ($admin_lang === 'ta' ? 'சிறியது (Small)' : 'Small'); ?></span>
                            <span class="admin-font-tag">A-</span>
                        </button>
                        <button type="button" class="lang-opt-btn admin-font-opt active" data-size="16" onclick="setAdminFontSize(16, event)">
                            <span><?php echo $admin_lang === 'si' ? 'සාමාන්‍ය (Medium)' : ($admin_lang === 'ta' ? 'நடுத்தரம் (Medium)' : 'Medium'); ?></span>
                            <span class="admin-font-tag">A</span>
                        </button>
                        <button type="button" class="lang-opt-btn admin-font-opt" data-size="18" onclick="setAdminFontSize(18, event)">
                            <span><?php echo $admin_lang === 'si' ? 'විශාල (Large)' : ($admin_lang === 'ta' ? 'பெரியது (Large)' : 'Large'); ?></span>
                            <span class="admin-font-tag">A+</span>
                        </button>
                    </div>
                </div>

                <!-- Language Selector Pill Dropdown -->
                <div class="lang-pill-wrap">
                    <button type="button" class="lang-pill-btn" onclick="toggleLangMenu()">
                        <span>🌐</span>
                        <span id="top-lang-text"><?php echo htmlspecialchars($current_admin_lang_name); ?></span>
                        <span>⌵</span>
                    </button>
                    <div class="lang-dropdown-menu" id="lang-menu">
                        <button type="button" class="lang-opt-btn <?php echo $admin_lang === 'en' ? 'active' : ''; ?>" onclick="setLang('en')">
                            <span>🇬🇧 English</span>
                            <?php if ($admin_lang === 'en'): ?><span style="margin-left:auto; color:var(--color-blue); font-weight:800;">✓</span><?php endif; ?>
                        </button>
                        <button type="button" class="lang-opt-btn <?php echo $admin_lang === 'si' ? 'active' : ''; ?>" onclick="setLang('si')">
                            <span>🇱🇰 සිංහල</span>
                            <?php if ($admin_lang === 'si'): ?><span style="margin-left:auto; color:var(--color-blue); font-weight:800;">✓</span><?php endif; ?>
                        </button>
                        <button type="button" class="lang-opt-btn <?php echo $admin_lang === 'ta' ? 'active' : ''; ?>" onclick="setLang('ta')">
                            <span>🇱🇰 தமிழ்</span>
                            <?php if ($admin_lang === 'ta'): ?><span style="margin-left:auto; color:var(--color-blue); font-weight:800;">✓</span><?php endif; ?>
                        </button>
                    </div>
                </div>

                <!-- Profile Pill -->
                <button type="button" class="profile-pill-btn" onclick="switchTab('view-profile', null)">
                    <?php if (!empty($current_admin['profile_image'])): ?>
                        <img src="<?php echo base_url($current_admin['profile_image']); ?>" alt="Admin" class="profile-pill-avatar" style="object-fit:cover; border-radius:50%; width:28px; height:28px;">
                    <?php else: ?>
                        <div class="profile-pill-avatar"><?php echo strtoupper(substr($current_admin['name'], 0, 1)); ?></div>
                    <?php endif; ?>
                    <span class="profile-pill-name"><?php echo htmlspecialchars(ucfirst($current_admin['username'])); ?></span>
                </button>

                <!-- Signout Pill -->
                <a href="<?php echo base_url('admin/logout.php'); ?>" class="signout-pill-btn" title="Sign Out">
                    <span>⎋</span>
                    <span><?php echo ta('top_signout'); ?></span>
                </a>
            </div>
        </header>

        <!-- Dashboard Content Body -->
        <div class="dashboard-content">

            <?php if (!empty($flash_msg)): ?>
                <div class="alert-banner <?php echo $flash_type; ?>">
                    <span><?php echo ($flash_type === 'success' ? '✅' : '⚠️') . ' ' . htmlspecialchars($flash_msg); ?></span>
                    <button type="button" onclick="this.parentElement.style.display='none'" style="background:none; border:none; cursor:pointer; font-weight:700;">✕</button>
                </div>
            <?php endif; ?>

            <!-- ======================================================================
                 TAB 1: OVERVIEW DASHBOARD (Cards & Charts from Reference Image)
                 ====================================================================== -->
            <div id="view-overview" class="content-view active">

                <!-- 4 3D Claymorphic Gradient Metric Cards -->
                <section class="metric-cards-grid">
                    <!-- Card 1 (Navy Blue): Circulars & Rate Books -->
                    <div class="metric-card card-navy">
                        <div>
                            <div class="metric-val"><?php echo $total_docs; ?></div>
                            <div class="metric-label"><?php echo ta('metric_circulars_title'); ?></div>
                            <div class="metric-sub"><?php echo ta('metric_circulars_sub'); ?></div>
                        </div>
                        <button class="metric-action-btn" onclick="switchTab('view-documents', null)">
                            <span><?php echo ta('metric_circulars_btn'); ?></span>
                        </button>
                        <!-- 3D Clay Coins SVG -->
                        <svg class="clay-3d-graphic" viewBox="0 0 100 100" fill="none">
                            <defs>
                                <linearGradient id="discG1" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#FFFDF5" />
                                    <stop offset="50%" stop-color="#FDE68A" />
                                    <stop offset="100%" stop-color="#F59E0B" />
                                </linearGradient>
                                <linearGradient id="discG2" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#FFFFFF" />
                                    <stop offset="60%" stop-color="#FEF3C7" />
                                    <stop offset="100%" stop-color="#FBBF24" />
                                </linearGradient>
                            </defs>
                            <!-- Disc 1 -->
                            <g>
                                <ellipse cx="50" cy="72" rx="28" ry="9" fill="url(#discG1)" />
                                <path d="M22 64 C22 56 78 56 78 64 L78 72 C78 80 22 80 22 72 Z" fill="#B45309" opacity="0.4"/>
                            </g>
                            <!-- Disc 2 -->
                            <g>
                                <ellipse cx="50" cy="52" rx="28" ry="9" fill="url(#discG2)" />
                                <path d="M22 44 C22 36 78 36 78 44 L78 52 C78 60 22 60 22 52 Z" fill="#D97706" opacity="0.3"/>
                            </g>
                            <!-- Disc 3 -->
                            <g>
                                <ellipse cx="50" cy="32" rx="28" ry="9" fill="#FFFFFF" opacity="0.9" />
                                <ellipse cx="50" cy="32" rx="25" ry="8" fill="url(#discG1)" />
                            </g>
                        </svg>
                    </div>

                    <!-- Card 2 (Amber Gold): Citizen Inquiries Received -->
                    <div class="metric-card card-amber">
                        <div>
                            <div class="metric-val"><?php echo $total_inquiries; ?></div>
                            <div class="metric-label"><?php echo ta('metric_inquiries_title'); ?></div>
                            <div class="metric-sub"><?php echo ta('metric_inquiries_sub'); ?></div>
                        </div>
                        <button class="metric-action-btn" onclick="switchTab('view-inquiries', null)">
                            <span><?php echo ta('metric_inquiries_btn'); ?></span>
                        </button>
                        <!-- 3D Clay Folders SVG -->
                        <svg class="clay-3d-graphic" viewBox="0 0 100 100" fill="none">
                            <defs>
                                <linearGradient id="foldG1" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#FFFFFF" />
                                    <stop offset="100%" stop-color="#FEF3C7" />
                                </linearGradient>
                            </defs>
                            <path d="M20 30 L45 30 L52 38 L80 38 C84 38 86 41 86 45 L86 70 C86 75 84 78 80 78 L20 78 C16 78 14 75 14 70 L14 38 C14 34 16 30 20 30 Z" fill="url(#foldG1)" opacity="0.95"/>
                            <rect x="22" y="44" width="56" height="26" rx="4" fill="#FFFFFF" opacity="0.8"/>
                        </svg>
                    </div>

                    <!-- Card 3 (Wayamba Crimson): Live Announcements -->
                    <div class="metric-card card-maroon">
                        <div>
                            <div class="metric-val"><?php echo max(1, $total_announcements); ?></div>
                            <div class="metric-label"><?php echo ta('metric_announcements_title'); ?></div>
                            <div class="metric-sub"><?php echo ta('metric_announcements_sub'); ?></div>
                        </div>
                        <button class="metric-action-btn" onclick="switchTab('view-announcements', null)">
                            <span><?php echo ta('metric_announcements_btn'); ?></span>
                        </button>
                        <!-- 3D Glowing Megaphone SVG -->
                        <svg class="clay-3d-graphic" viewBox="0 0 100 100" fill="none">
                            <circle cx="50" cy="50" r="28" fill="#F43F5E" opacity="0.4"/>
                            <circle cx="50" cy="50" r="18" fill="#FFE4E6"/>
                            <path d="M42 38 L60 44 L60 56 L42 62 Z" fill="#E11D48"/>
                        </svg>
                    </div>

                    <!-- Card 4 (Emerald Green): Treasury Divisions -->
                    <div class="metric-card card-emerald">
                        <div>
                            <div class="metric-val"><?php echo $total_divisions; ?></div>
                            <div class="metric-label"><?php echo ta('metric_divisions_title'); ?></div>
                            <div class="metric-sub"><?php echo ta('metric_divisions_sub'); ?></div>
                        </div>
                        <button class="metric-action-btn" onclick="switchTab('view-divisions', null)">
                            <span><?php echo ta('metric_divisions_btn'); ?></span>
                        </button>
                        <!-- 3D Flower / Gem Badge SVG -->
                        <svg class="clay-3d-graphic" viewBox="0 0 100 100" fill="none">
                            <rect x="30" y="30" width="40" height="40" rx="12" transform="rotate(45 50 50)" fill="#6EE7B7" opacity="0.85"/>
                            <circle cx="50" cy="50" r="12" fill="#FFFFFF"/>
                        </svg>
                    </div>
                </section>

                <!-- Real-Time Website Analytics (4 Categories) -->
                <section class="rt-analytics-panel" aria-label="Live Website Analytics">
                    <div class="rt-analytics-header">
                        <div class="rt-analytics-title">
                            <span>📊</span>
                            <span><?php echo $admin_lang === 'si' ? 'වෙබ් අඩවි සජීවී විශ්ලේෂණ (Real-Time Analytics)' : ($admin_lang === 'ta' ? 'இணையதள நேரடி பகுப்பாய்வு (Real-Time)' : 'Live Website Analytics (Real-Time)'); ?></span>
                        </div>
                        <div class="rt-live-meta">
                            <span class="rt-live-pill"><span class="live-dot"></span> LIVE</span>
                            <span id="rt-updated-at"><?php echo htmlspecialchars($live_analytics['updated_at']); ?></span>
                        </div>
                    </div>
                    <div class="rt-analytics-grid">
                        <!-- 1. Website Views -->
                        <div class="rt-stat-card">
                            <div class="rt-stat-top">
                                <span class="rt-stat-label"><?php echo $admin_lang === 'si' ? 'වෙබ් නැරඹුම් (Views)' : ($admin_lang === 'ta' ? 'பார்வைகள் (Views)' : 'Website Views'); ?></span>
                                <span class="rt-stat-icon">👁️</span>
                            </div>
                            <div class="rt-stat-val" id="rt-views-total"><?php echo number_format((int)$live_analytics['views']['total']); ?></div>
                            <div class="rt-stat-sub"><?php echo $admin_lang === 'si' ? 'අද දින:' : ($admin_lang === 'ta' ? 'இன்று:' : 'Today:'); ?> <strong id="rt-views-today"><?php echo number_format((int)$live_analytics['views']['today']); ?></strong></div>
                        </div>

                        <!-- 2. Active Usage (Live Visitors) -->
                        <div class="rt-stat-card">
                            <div class="rt-stat-top">
                                <span class="rt-stat-label"><?php echo $admin_lang === 'si' ? 'සජීවී භාවිතය (Active Usage)' : ($admin_lang === 'ta' ? 'நேரடி பயன்பாடு (Usage)' : 'Active Usage (Live)'); ?></span>
                                <span class="rt-stat-icon">⚡</span>
                            </div>
                            <div class="rt-stat-val" id="rt-usage-active"><?php echo number_format((int)$live_analytics['usage']['active_now']); ?></div>
                            <div class="rt-stat-sub"><?php echo $admin_lang === 'si' ? 'අද අනන්‍ය පරිශීලකයින්:' : ($admin_lang === 'ta' ? 'இன்றைய பயனர்கள்:' : 'Unique Today:'); ?> <strong id="rt-usage-unique"><?php echo number_format((int)$live_analytics['usage']['unique_today']); ?></strong></div>
                        </div>

                        <!-- 3. Document Downloads -->
                        <div class="rt-stat-card">
                            <div class="rt-stat-top">
                                <span class="rt-stat-label"><?php echo $admin_lang === 'si' ? 'බාගත කිරීම් (Downloads)' : ($admin_lang === 'ta' ? 'பதிவிறக்கங்கள் (Downloads)' : 'Total Downloads'); ?></span>
                                <span class="rt-stat-icon">📥</span>
                            </div>
                            <div class="rt-stat-val" id="rt-dl-total"><?php echo number_format((int)$live_analytics['downloads']['total']); ?></div>
                            <div class="rt-stat-sub"><?php echo $admin_lang === 'si' ? 'අද දින:' : ($admin_lang === 'ta' ? 'இன்று:' : 'Today:'); ?> <strong id="rt-dl-today"><?php echo number_format((int)$live_analytics['downloads']['today']); ?></strong></div>
                        </div>

                        <!-- 4. Top Page & Engagement -->
                        <div class="rt-stat-card">
                            <div class="rt-stat-top">
                                <span class="rt-stat-label"><?php echo $admin_lang === 'si' ? 'වැඩිම පිවිසුම් පිටුව (Top Usage)' : ($admin_lang === 'ta' ? 'அதிகம் பார்க்கப்பட்ட பக்கம்' : 'Top Page & Activity'); ?></span>
                                <span class="rt-stat-icon">🔥</span>
                            </div>
                            <div class="rt-stat-val" id="rt-top-page-views"><?php echo number_format((int)$live_analytics['engagement']['top_page_views']); ?></div>
                            <div class="rt-stat-sub"><strong id="rt-top-page-name"><?php echo htmlspecialchars(strtoupper($live_analytics['engagement']['top_page'])); ?></strong> &bull; <?php echo $admin_lang === 'si' ? 'අද ක්‍රියා:' : ($admin_lang === 'ta' ? 'இன்று:' : 'Today:'); ?> <strong id="rt-today-events"><?php echo number_format((int)$live_analytics['engagement']['today_events']); ?></strong></div>
                        </div>
                    </div>
                </section>

                <!-- Analytics Row: Donut Chart + Column Bar Chart -->
                <section class="analytics-grid">
                    <!-- Widget 1: Directives by Classification -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <div>
                                <h3 class="chart-title"><?php echo ta('chart_directives_title'); ?></h3>
                                <p class="chart-sub"><?php echo ta('chart_directives_sub'); ?></p>
                            </div>
                            <span class="live-badge"><span class="live-dot"></span> <?php echo ta('chart_live_dist'); ?></span>
                        </div>

                        <div class="donut-wrap">
                            <div class="donut-svg-box">
                                <svg viewBox="0 0 42 42" width="170" height="170">
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#E2E8F0" stroke-width="4.5"></circle>
                                    <!-- Segment 1: Rate Books & Codes (Amber) -->
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#EAA023" stroke-width="4.8"
                                            stroke-dasharray="<?php echo $pct_rate_books; ?> <?php echo (100 - $pct_rate_books); ?>" stroke-dashoffset="25"></circle>
                                    <!-- Segment 2: Circulars (Ocean Sky Blue) -->
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#881337" stroke-width="4.8"
                                            stroke-dasharray="<?php echo $pct_circulars; ?> <?php echo (100 - $pct_circulars); ?>" stroke-dashoffset="<?php echo (25 - $pct_rate_books); ?>"></circle>
                                    <!-- Segment 3: Applications & Forms (Teal) -->
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#00B896" stroke-width="4.8"
                                            stroke-dasharray="<?php echo $pct_apps; ?> <?php echo (100 - $pct_apps); ?>" stroke-dashoffset="<?php echo (25 - ($pct_rate_books + $pct_circulars)); ?>"></circle>
                                    <!-- Segment 4: Vouchers & RTI (Navy) -->
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#6E1320" stroke-width="4.8"
                                            stroke-dasharray="<?php echo $pct_gazettes; ?> <?php echo (100 - $pct_gazettes); ?>" stroke-dashoffset="<?php echo (25 - ($pct_rate_books + $pct_circulars + $pct_apps)); ?>"></circle>
                                </svg>
                                <div class="donut-center-badge">
                                    <div class="donut-center-num"><?php echo $total_docs; ?></div>
                                    <div class="donut-center-label"><?php echo ta('chart_center_directives'); ?></div>
                                </div>
                            </div>

                            <div class="donut-legend">
                                <div class="legend-item">
                                    <div class="legend-dot-label">
                                        <span class="legend-color-dot" style="background:#EAA023;"></span>
                                        <span><?php echo ta('chart_legend_ratebooks'); ?></span>
                                    </div>
                                    <span class="legend-val"><?php echo $rate_books_count; ?> (<?php echo $pct_rate_books; ?>%)</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-dot-label">
                                        <span class="legend-color-dot" style="background:#881337;"></span>
                                        <span><?php echo ta('chart_legend_circulars'); ?></span>
                                    </div>
                                    <span class="legend-val"><?php echo $circulars_count; ?> (<?php echo $pct_circulars; ?>%)</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-dot-label">
                                        <span class="legend-color-dot" style="background:#00B896;"></span>
                                        <span><?php echo ta('chart_legend_forms'); ?></span>
                                    </div>
                                    <span class="legend-val"><?php echo $apps_count; ?> (<?php echo $pct_apps; ?>%)</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-dot-label">
                                        <span class="legend-color-dot" style="background:#6E1320;"></span>
                                        <span><?php echo ta('chart_legend_vouchers'); ?></span>
                                    </div>
                                    <span class="legend-val"><?php echo $gazettes_count; ?> (<?php echo $pct_gazettes; ?>%)</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Widget 2: Circulars by Division -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <div>
                                <h3 class="chart-title"><?php echo ta('chart_circulars_div_title'); ?></h3>
                                <p class="chart-sub"><?php echo ta('chart_circulars_div_sub'); ?></p>
                            </div>
                            <span class="live-badge"><span class="live-dot"></span> <?php echo ta('chart_live_count'); ?></span>
                        </div>

                        <div class="bar-chart-wrap">
                            <?php 
                            $barGradients = [
                                'linear-gradient(180deg, #881337 0%, #6E1320 100%)', // Ocean Blue
                                'linear-gradient(180deg, #6E1320 0%, #3D0912 100%)', // Navy Blue
                                'linear-gradient(180deg, #EAA023 0%, #D97706 100%)', // Amber Gold
                                'linear-gradient(180deg, #059669 0%, #047857 100%)', // Emerald Green
                                'linear-gradient(180deg, #6366F1 0%, #4F46E5 100%)', // Indigo Purple
                            ];
                            $bIdx = 0;
                            foreach ($division_stats as $div):
                                $dCount = (int)$div['doc_count'];
                                $dHeight = ($dCount > 0 && $max_div_docs > 0) ? min(115, max(28, round(($dCount / $max_div_docs) * 105))) : 14;
                                $dBg = ($dCount > 0) ? $barGradients[$bIdx % count($barGradients)] : '#E2E8F0';
                                
                                $fullTitle = $div['title'];
                                if (stripos($fullTitle, 'revenue') !== false) $sTitle = ta('div_revenue');
                                elseif (stripos($fullTitle, 'accounts') !== false) $sTitle = ta('div_accounts');
                                elseif (stripos($fullTitle, 'budget') !== false) $sTitle = ta('div_budget');
                                elseif (stripos($fullTitle, 'audit') !== false) $sTitle = ta('div_audit');
                                elseif (stripos($fullTitle, 'admin') !== false) $sTitle = ta('div_admin_it');
                                else {
                                    $w = explode(' ', $fullTitle);
                                    $sTitle = $w[0];
                                }
                                $bIdx++;
                            ?>
                                <div class="bar-col">
                                    <div class="bar-val-badge" style="<?php echo $dCount > 0 ? 'color:var(--color-navy); font-weight:800;' : 'color:#94A3B8; font-weight:600;'; ?>"><?php echo $dCount; ?></div>
                                    <div class="bar-pill" style="height: <?php echo $dHeight; ?>px; background: <?php echo $dBg; ?>;" title="<?php echo htmlspecialchars($div['title']); ?>: <?php echo $dCount; ?> Directive(s)"></div>
                                    <div class="bar-label" title="<?php echo htmlspecialchars($div['title']); ?>"><?php echo htmlspecialchars($sTitle); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <!-- Recent Citizen Inquiries Quick Preview Card -->
                <div class="content-card">
                    <div class="card-head-row">
                        <div>
                            <h3 class="card-head-title"><?php echo ta('recent_inquiries_title'); ?></h3>
                            <p class="card-head-sub"><?php echo ta('recent_inquiries_sub'); ?></p>
                        </div>
                        <button class="btn-action-primary" onclick="switchTab('view-inquiries', null)">
                            <span><?php echo ta('btn_view_all_inquiries'); ?></span>
                        </button>
                    </div>

                    <div class="data-table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 60px; text-align: center;"><?php echo ta('tbl_id'); ?></th>
                                    <th style="width: 140px;"><?php echo ta('tbl_datetime'); ?></th>
                                    <th style="width: 190px;"><?php echo ta('tbl_citizen_name'); ?></th>
                                    <th style="width: 210px;"><?php echo ta('tbl_contact'); ?></th>
                                    <th style="width: 140px;"><?php echo ta('tbl_division'); ?></th>
                                    <th><?php echo ta('tbl_message_details'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($inquiries_list)): ?>
                                    <?php foreach (array_slice($inquiries_list, 0, 5) as $inq): ?>
                                        <tr>
                                            <td style="text-align: center;"><strong>#<?php echo $inq['id']; ?></strong></td>
                                            <td style="color: #64748B; font-size: 0.82rem; white-space: nowrap;">
                                                📅 <?php echo date('Y-m-d', strtotime($inq['created_at'])); ?><br>
                                                <span style="font-size: 0.74rem; color: #94A3B8;">⏰ <?php echo date('H:i A', strtotime($inq['created_at'])); ?></span>
                                            </td>
                                            <td style="font-weight: 700; color: #3D0912;">
                                                <span class="inquiry-name-text"><?php echo htmlspecialchars(get_localized_inquiry_text($inq['name'], $admin_lang)); ?></span>
                                            </td>
                                            <td>
                                                <div style="font-weight: 600; color: #881337; font-size: 0.82rem;">✉️ <?php echo htmlspecialchars($inq['email']); ?></div>
                                                <?php if (!empty($inq['phone'])): ?>
                                                    <div style="font-size: 0.74rem; color: #64748B; margin-top: 2px;">📞 <?php echo htmlspecialchars($inq['phone']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                    $loc_inq_div = get_localized_division_data(['title' => $inq['division'] ?: 'General', 'division_order' => 0], $admin_lang);
                                                ?>
                                                <span style="background: #FFE4E8; color: #6E1320; padding: 4px 10px; border-radius: 12px; font-weight: 700; font-size: 0.76rem; display: inline-block;">
                                                    🏛️ <?php echo htmlspecialchars($loc_inq_div['title']); ?>
                                                </span>
                                            </td>
                                            <td style="line-height: 1.5; color: #334155;">
                                                <?php 
                                                    $display_msg = get_localized_inquiry_text($inq['message'], $admin_lang);
                                                    $has_sinhala = preg_match('/[\x{0D80}-\x{0DFF}]/u', $display_msg);
                                                    $has_tamil = preg_match('/[\x{0B80}-\x{0BFF}]/u', $display_msg);
                                                    $is_latin = preg_match('/^[A-Za-z0-9\s.,!?:;\'"()\-]+$/u', $display_msg);
                                                    $needs_trans = false;
                                                    $src_l = 'en';
                                                    $btn_t = '✨ Translate';
                                                    if ($admin_lang === 'si' && ($is_latin || $has_tamil)) {
                                                        $needs_trans = true;
                                                        $src_l = $is_latin ? 'en' : 'ta';
                                                        $btn_t = '✨ සිංහලට පරිවර්‍තනය';
                                                    } elseif ($admin_lang === 'en' && ($has_sinhala || $has_tamil)) {
                                                        $needs_trans = true;
                                                        $src_l = $has_sinhala ? 'si' : 'ta';
                                                        $btn_t = '✨ Translate to English';
                                                    } elseif ($admin_lang === 'ta' && ($is_latin || $has_sinhala)) {
                                                        $needs_trans = true;
                                                        $src_l = $has_sinhala ? 'si' : 'en';
                                                        $btn_t = '✨ மொழிபெයர்க்க';
                                                    }
                                                ?>
                                                <span class="inquiry-msg-text" data-orig="<?php echo htmlspecialchars($inq['message']); ?>"><?php echo htmlspecialchars($display_msg); ?></span>
                                                <?php if ($needs_trans): ?>
                                                    <button type="button" class="btn-translate-inquiry" onclick="translateInquiry(this, '<?php echo $src_l; ?>', '<?php echo $admin_lang; ?>')" title="Translate to <?php echo $current_admin_lang_name; ?>" style="margin-left:6px; font-size:0.72rem; padding:2px 7px; background:#FFF5F6; color:#881337; border:1px solid #FECDD3; border-radius:6px; cursor:pointer;"><?php echo $btn_t; ?></button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center; padding:30px; color:#64748B;"><?php echo ta('tbl_no_recent_inquiries'); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- ======================================================================
                 TAB 2: ALL DIRECTIVES & CIRCULARS MANAGEMENT
                 ====================================================================== -->
            <div id="view-documents" class="content-view">
                <div class="content-card">
                    <div class="card-head-row">
                        <div>
                            <h2 class="card-head-title"><?php echo ta('directives_head_title'); ?></h2>
                            <p class="card-head-sub"><?php echo ta('directives_head_sub'); ?> • <?php echo ta('directives_showing'); ?> <strong id="directive-visible-counter"><?php echo count($downloads_list); ?></strong> <?php echo ta('directives_of'); ?> <?php echo $total_docs; ?> <?php echo ta('directives_total'); ?></p>
                        </div>
                        <button class="btn-action-primary" onclick="switchTab('view-publish-directive', document.querySelector('button[onclick*=\'view-publish-directive\']'))">
                            <span><?php echo ta('btn_publish_directive'); ?></span>
                        </button>
                    </div>

                    <!-- Category Filter & Search Section -->
                    <div class="directive-filter-bar">
                        <!-- Quick Search + Month Filter Row -->
                        <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; width:100%;">
                            <div class="directive-search-box" style="flex:1; min-width:240px;">
                                <span class="search-icon">🔍</span>
                                <input type="text" id="directive-search-input" placeholder="<?php echo htmlspecialchars(ta('filter_search_placeholder')); ?>" oninput="filterDirectiveSearch(this.value)">
                                <button type="button" onclick="clearDirectiveSearch()" id="directive-search-clear" style="display:none; background:none; border:none; color:#94A3B8; cursor:pointer; font-size:0.85rem; padding:0 4px;">✕</button>
                            </div>
                            <div class="directive-search-box" style="width:auto; min-width:210px; padding:6px 12px; gap:8px;">
                                <span style="font-size:0.85rem;">📅</span>
                                <input type="month" id="directive-month-input" onchange="filterDirectiveMonth(this.value)" title="Filter by Published Month" style="border:none; outline:none; background:transparent; font-family:inherit; font-size:0.85rem; color:#4E0D17; font-weight:600; cursor:pointer;">
                                <button type="button" onclick="clearDirectiveMonth()" id="directive-month-clear" style="display:none; background:none; border:none; color:#881337; cursor:pointer; font-size:0.85rem; font-weight:700; padding:0 4px;" title="Clear Month Filter">✕</button>
                            </div>
                        </div>

                        <div class="category-pills-wrap">
                            <button type="button" class="cat-pill-btn active" onclick="filterDirectiveCategory('all', this)">
                                <span><?php echo ta('filter_all'); ?></span>
                                <span class="cat-pill-badge"><?php echo $total_docs; ?></span>
                            </button>
                            <?php 
                            $admin_cats_list = get_all_categories();
                            $rendered_admin_keys = [];
                            foreach ($admin_cats_list as $act):
                                $ak = $act['category_key'];
                                if (in_array($ak, $rendered_admin_keys)) continue;
                                $rendered_admin_keys[] = $ak;
                                $cnt = $cat_counts[$ak] ?? 0;
                                if ($ak === 'prints') $cnt += ($cat_counts['rate_book'] ?? 0);
                                if ($ak === 'formats') $cnt += ($cat_counts['form'] ?? 0);

                                $c_title = $act['name'];
                                if ($admin_lang === 'si' && !empty($act['name_si'])) {
                                    $c_title = $act['name_si'];
                                } elseif ($admin_lang === 'ta' && !empty($act['name_ta'])) {
                                    $c_title = $act['name_ta'];
                                }
                                $icon = !empty($act['icon']) ? $act['icon'] . ' ' : '';
                            ?>
                            <button type="button" class="cat-pill-btn" onclick="filterDirectiveCategory('<?php echo htmlspecialchars($ak); ?>', this)">
                                <span><?php echo htmlspecialchars($icon . $c_title); ?></span>
                                <span class="cat-pill-badge"><?php echo (int)$cnt; ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="data-table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><?php echo ta('tbl_ref_no'); ?></th>
                                    <th><?php echo ta('tbl_directive_title'); ?></th>
                                    <th><?php echo ta('tbl_category'); ?></th>
                                    <th><?php echo ta('tbl_issue_date'); ?></th>
                                    <th><?php echo ta('tbl_file_type'); ?></th>
                                    <th><?php echo ta('tbl_action'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($downloads_list as $doc): ?>
                                    <?php 
                                        $cat = strtolower($doc['category']);
                                        $badge_style = 'background:#F1F5F9; color:#475569; border: 1px solid #E2E8F0;';
                                        $cat_display = ucfirst($doc['category']);
                                        if ($cat === 'circular') {
                                            $badge_style = 'background:#FFE4E8; color:#6E1320; border: 1px solid #FECDD3;';
                                            $cat_display = ($admin_lang === 'si' ? '📜 චක්‍රලේඛ' : ($admin_lang === 'ta' ? '📜 சுற்றறிக்கை' : '📜 Circular'));
                                        } elseif ($cat === 'prints' || $cat === 'rate_book') {
                                            $badge_style = 'background:#FEF3C7; color:#92400E; border: 1px solid #FDE68A;';
                                            $cat_display = ($admin_lang === 'si' ? '📖 මුද්‍රණ' : ($admin_lang === 'ta' ? '📖 அச்சிட்டுகள்' : '📖 Prints'));
                                        } elseif ($cat === 'payment') {
                                            $badge_style = 'background:#DCFCE7; color:#166534; border: 1px solid #BBF7D0;';
                                            $cat_display = ($admin_lang === 'si' ? '💳 ගෙවීම්' : ($admin_lang === 'ta' ? '💳 கொடுப்பනவுகள்' : '💳 Payment'));
                                        } elseif ($cat === 'formats' || $cat === 'form') {
                                            $badge_style = 'background:#F3E8FF; color:#6B21A8; border: 1px solid #E9D5FF;';
                                            $cat_display = ($admin_lang === 'si' ? '📝 ආකෘති' : ($admin_lang === 'ta' ? '📝 படிவங்கள்' : '📝 Formats'));
                                        } elseif ($cat === 'rti') {
                                            $badge_style = 'background:#E0E7FF; color:#3730A3; border: 1px solid #C7D2FE;';
                                            $cat_display = '⚖️ RTI';
                                        } elseif ($cat === 'treasury_print') {
                                            $badge_style = 'background:#FFE4E8; color:#6E1320; border: 1px solid #FDA4AF;';
                                            $cat_display = ($admin_lang === 'si' ? '📁 භාණ්ඩාගාර මුද්‍රිත' : ($admin_lang === 'ta' ? '📁 திறைசேரி அச்சு' : '📁 Treasury Print'));
                                        }

                                        $display_title = get_localized_directive_title($doc, $admin_lang);
                                        $inst_code_val = trim((string)($doc['institution_code'] ?? ''));
                                        $inst_name_val = trim((string)($doc['inst_name_si'] ?? ''));
                                        $inst_label = $inst_code_val !== ''
                                            ? ('[' . $inst_code_val . ']' . ($inst_name_val !== '' ? ' ' . $inst_name_val : ''))
                                            : '';
                                        $raw_doc_date = trim((string)($doc['issue_date'] ?? ''));
                                        if ($raw_doc_date === '') $raw_doc_date = trim((string)($doc['created_at'] ?? ''));
                                        $doc_month = (strlen($raw_doc_date) >= 7) ? substr($raw_doc_date, 0, 7) : '';
                                    ?>
                                    <tr class="directive-row" data-category="<?php echo htmlspecialchars($cat); ?>" data-month="<?php echo htmlspecialchars($doc_month); ?>" data-search="<?php echo strtolower(htmlspecialchars($doc['ref_no'] . ' ' . $doc['title'] . ' ' . ($doc['title_si'] ?? '') . ' ' . ($doc['title_ta'] ?? '') . ' ' . $display_title . ' ' . $doc['category'] . ' ' . $doc['file_type'] . ' ' . $inst_label)); ?>">
                                        <td><strong style="color:var(--color-navy);"><?php echo htmlspecialchars($doc['ref_no']); ?></strong></td>
                                        <td style="font-weight:600;">
                                            <span class="directive-title-text" data-orig="<?php echo htmlspecialchars($doc['title']); ?>"><?php echo htmlspecialchars($display_title); ?></span>
                                            <?php if ($inst_label !== ''): ?>
                                                <div style="margin-top:4px;">
                                                    <span style="display:inline-flex; align-items:center; gap:4px; background:#FFF5F6; color:#881337; border:1px solid #FECDD3; padding:2px 8px; border-radius:999px; font-size:0.72rem; font-weight:700;">
                                                        🏛️ <?php echo htmlspecialchars($inst_label); ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span style="<?php echo $badge_style; ?> padding:3px 10px; border-radius:12px; font-weight:700; font-size:0.75rem; display:inline-block;">
                                                <?php echo $cat_display; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($doc['issue_date']); ?></td>
                                        <td><span style="color:#881337; font-weight:700;"><?php echo htmlspecialchars($doc['file_type'] ?: 'PDF'); ?></span></td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Delete this directive?');" style="display:inline;">
                                                <input type="hidden" name="action" value="delete_directive">
                                                <input type="hidden" name="id" value="<?php echo $doc['id']; ?>">
                                                <button type="submit" class="btn-tbl-action btn-tbl-delete"><?php echo ta('btn_delete'); ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="directive-empty-filter-row" style="display: none;">
                                    <td colspan="6" style="text-align: center; padding: 40px 20px; color: #64748B;">
                                        <div style="font-size: 2rem; margin-bottom: 8px;">📂</div>
                                        <div style="font-weight: 700; color: var(--color-navy); font-size: 0.95rem;"><?php echo ta('msg_no_directives'); ?></div>
                                        <div style="font-size: 0.82rem; color: #94A3B8; margin-top: 4px;"><?php echo ta('msg_no_directives_sub'); ?></div>
                                        <button type="button" class="btn-action-primary" style="margin-top: 12px; padding: 6px 14px; font-size: 0.8rem; background: #F1F5F9; color: #334155; border: 1px solid #CBD5E1;" onclick="resetDirectiveFilters()"><?php echo ta('btn_reset_filters'); ?></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 2.5: PUBLISH NEW TREASURY DIRECTIVE (DIRECT CONTENT VIEW - NO SCROLL)
                 ====================================================================== -->
            <div id="view-publish-directive" class="content-view">
                <div class="content-card publish-fullscreen-card">
                    <div class="card-head-row" style="margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #F1F5F9; flex-shrink: 0;">
                        <div>
                            <h2 class="card-head-title" style="font-size: 1.28rem;"><?php echo ta('pub_title'); ?></h2>
                            <p class="card-head-sub" style="font-size: 0.82rem;"><?php echo ta('pub_sub'); ?></p>
                        </div>
                        <button type="button" class="btn-action-primary" style="background:#F1F5F9; color:#334155; border:1px solid #CBD5E1; padding: 7px 16px; font-size: 0.82rem;" onclick="switchTab('view-documents', document.querySelector('button[onclick*=\'view-documents\']'))">
                            <span>📑</span> <span><?php echo ta('btn_view_all_docs'); ?> (<?php echo $total_docs; ?>)</span>
                        </button>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="publish-fullscreen-form" onsubmit="return handlePublishDirectiveSubmit(this, event)">
                        <input type="hidden" name="action" value="add_directive">
                        <input type="hidden" id="directive_title_en" name="title_en" value="">
                        <input type="hidden" id="directive_title_si" name="title_si" value="">
                        <input type="hidden" id="directive_title_ta" name="title_ta" value="">
                        <input type="hidden" id="directive_applicable_en" name="applicable_en" value="">
                        <input type="hidden" id="directive_applicable_si" name="applicable_si" value="">
                        <input type="hidden" id="directive_applicable_ta" name="applicable_ta" value="">

                        <div class="publish-fullscreen-grid">
                            <!-- LEFT PANEL: Directive Metadata -->
                            <div class="publish-panel-box">
                                <div class="publish-panel-head">
                                    <span style="font-size: 1.15rem;">📋</span> <span><?php echo ta('panel_meta'); ?></span>
                                </div>

                                <div class="form-row" style="margin: 0; gap: 14px; align-items: flex-end;">
                                    <div style="flex: 1; min-width: 0;">
                                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px; min-height: 24px; display: flex; align-items: center; justify-content: space-between; gap: 6px; white-space: nowrap;">
                                            <span><?php echo ta('lbl_ref_no'); ?></span>
                                            <span id="ref-auto-badge" style="font-size: 0.68rem; font-weight: 700; color: #881337; background: #FFE4E8; border: 1px solid #FECDD3; padding: 2px 7px; border-radius: 12px; display: inline-flex; align-items: center; gap: 4px; cursor: pointer; transition: all 0.2s ease; white-space: nowrap;" title="Click to regenerate sequential reference number" onclick="regenerateRefNo(true)">
                                                ⚡ Auto-Generated
                                            </span>
                                        </label>
                                        <div style="position: relative;">
                                            <input type="text" id="directive_ref_no" name="ref_no" value="<?php echo htmlspecialchars($default_ref_no); ?>" class="form-control" placeholder="e.g. PT/CIR/2026/06 or 06/2026" required style="height: 36px; box-sizing: border-box; padding: 6px 36px 6px 12px; font-size: 0.84rem; border-radius: 8px; font-family: 'Consolas', 'Courier New', monospace; font-weight: 700; letter-spacing: 0.3px; color: #6E1320; background: #FFFFFF;">
                                            <button type="button" onclick="regenerateRefNo(true)" title="Regenerate Reference Number" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 0.95rem; color: #881337; padding: 3px; display: flex; align-items: center; justify-content: center;" onmouseover="this.style.opacity='0.6'" onmouseout="this.style.opacity='1'">
                                                🔄
                                            </button>
                                        </div>
                                    </div>
                                    <div style="flex: 1.15; min-width: 0;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 4px; min-height: 24px;">
                                            <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo ta('lbl_category'); ?></label>
                                            <div style="display: flex; align-items: center; gap: 4px; flex-shrink: 0;">
                                                <button type="button" id="btnEditCurrentCat" onclick="editSelectedCategory()" style="background: rgba(245, 158, 11, 0.12); color: #B45309; border: 1px solid rgba(245, 158, 11, 0.35); border-radius: 6px; padding: 2px 6px; font-size: 0.69rem; font-weight: 700; cursor: pointer; transition: all 0.2s ease; white-space: nowrap; display: inline-flex; align-items: center; gap: 3px;" title="Edit selected category">
                                                    ✏️ Edit
                                                </button>
                                                <button type="button" id="btnDeleteCurrentCat" onclick="deleteSelectedCategory()" style="display: none; background: rgba(239, 68, 68, 0.12); color: #DC2626; border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 6px; padding: 2px 6px; font-size: 0.69rem; font-weight: 700; cursor: pointer; transition: all 0.2s ease; white-space: nowrap; align-items: center; gap: 3px;" title="Delete this selected category">
                                                    🗑️ Delete
                                                </button>
                                                <button type="button" onclick="openAddCategoryModal()" style="background: rgba(136, 19, 55, 0.1); color: #881337; border: 1px solid rgba(136, 19, 55, 0.35); border-radius: 6px; padding: 2px 6px; font-size: 0.69rem; font-weight: 700; cursor: pointer; transition: all 0.2s ease; white-space: nowrap; display: inline-flex; align-items: center; gap: 3px;" title="Add or Manage Categories">
                                                    ➕ Add New
                                                </button>
                                            </div>
                                        </div>
                                        <select id="directive_category" name="category" class="form-control" onchange="handleDirectiveCategoryChange(this)" required style="height: 36px; box-sizing: border-box; padding: 6px 12px; font-size: 0.84rem; border-radius: 8px;">
                                            <?php 
                                            $all_db_cats = get_all_categories();
                                            foreach ($all_db_cats as $c): 
                                                $c_label = $c['name'];
                                                if ($admin_lang === 'si' && !empty($c['name_si'])) {
                                                    $c_label = $c['name_si'] . ' (' . $c['name'] . ')';
                                                } elseif ($admin_lang === 'ta' && !empty($c['name_ta'])) {
                                                    $c_label = $c['name_ta'] . ' (' . $c['name'] . ')';
                                                }
                                                $c_icon = !empty($c['icon']) ? $c['icon'] . ' ' : '📁 ';
                                            ?>
                                                <option value="<?php echo htmlspecialchars($c['category_key']); ?>"><?php echo htmlspecialchars($c_icon . $c_label); ?></option>
                                            <?php endforeach; ?>
                                            <option value="__add_new_category__" style="color: #881337; font-weight: 700; background: #FFF5F6;">➕ Add New Category...</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;"><?php echo ta('lbl_title'); ?></label>
                                    <input type="text" name="title" class="form-control" placeholder="Official title in Sinhala, English or Tamil" required style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                </div>

                                <div>
                                    <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;"><?php echo $admin_lang === 'si' ? 'උප මාතෘකාව / විස්තරය (Sub Title)' : ($admin_lang === 'ta' ? 'உப தலைப்பு / விளக்கம் (Sub Title)' : 'Sub Title / Description'); ?></label>
                                    <input type="text" name="description" class="form-control" placeholder="<?php echo $admin_lang === 'si' ? 'ප්‍රධාන මාතෘකාවට යටින් පෙනෙන කෙටි විස්තරය (Optional)' : 'Brief subtitle / summary displayed under the main title (Optional)'; ?>" style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                </div>

                                <div class="form-row" style="margin: 0; gap: 14px;">
                                    <div style="flex: 1.2;">
                                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;"><?php echo ta('lbl_division'); ?></label>
                                        <select id="directive_division" name="division_id" class="form-control" onchange="onDirectiveMetaChange()" required style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                            <?php foreach ($divisions_list as $dv): 
                                                $loc_dv = get_localized_division_data($dv, $admin_lang);
                                            ?>
                                                <option value="<?php echo $dv['id']; ?>"><?php echo htmlspecialchars($dv['icon'] . ' ' . $loc_dv['title']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div style="flex: 0.8;">
                                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;"><?php echo ta('lbl_issue_date'); ?></label>
                                        <input type="date" id="directive_issue_date" name="issue_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" onchange="syncYearMonthFromIssueDate(); onDirectiveMetaChange();" style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                    </div>
                                </div>

                                <div id="directive_year_month_row" class="form-row" style="display: none; margin: 0; gap: 14px;">
                                    <div style="flex: 1;">
                                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;"><?php echo $admin_lang === 'si' ? 'වර්‍ෂය (Year)' : ($admin_lang === 'ta' ? 'ஆண்டு (Year)' : 'Year'); ?></label>
                                        <select id="directive_issue_year" name="issue_year" class="form-control" onchange="syncIssueDateFromYearMonth()" style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                            <?php 
                                            $curY = (int)date('Y');
                                            for ($y = $curY + 1; $y >= $curY - 10; $y--): ?>
                                                <option value="<?php echo $y; ?>" <?php echo $y === $curY ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;"><?php echo $admin_lang === 'si' ? 'මාසය (Month)' : ($admin_lang === 'ta' ? 'மாதம் (Month)' : 'Month'); ?></label>
                                        <select id="directive_issue_month" name="issue_month" class="form-control" onchange="syncIssueDateFromYearMonth()" style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                            <?php
                                            $curM = date('m');
                                            $adm_months = [
                                                '01' => ($admin_lang === 'si' ? '01 - ජනවාරි' : ($admin_lang === 'ta' ? '01 - ஜனவரி' : '01 - January')),
                                                '02' => ($admin_lang === 'si' ? '02 - පෙබරවාරි' : ($admin_lang === 'ta' ? '02 - பிப்ரவரி' : '02 - February')),
                                                '03' => ($admin_lang === 'si' ? '03 - මාර්‍තු' : ($admin_lang === 'ta' ? '03 - மார்ச்' : '03 - March')),
                                                '04' => ($admin_lang === 'si' ? '04 - අප්‍රේල්' : ($admin_lang === 'ta' ? '04 - ஏப்ரல்' : '04 - April')),
                                                '05' => ($admin_lang === 'si' ? '05 - මැයි' : ($admin_lang === 'ta' ? '05 - மே' : '05 - May')),
                                                '06' => ($admin_lang === 'si' ? '06 - ජූනි' : ($admin_lang === 'ta' ? '06 - ஜூன்' : '06 - June')),
                                                '07' => ($admin_lang === 'si' ? '07 - ජූලි' : ($admin_lang === 'ta' ? '07 - ஜூலை' : '07 - July')),
                                                '08' => ($admin_lang === 'si' ? '08 - අගෝස්තු' : ($admin_lang === 'ta' ? '08 - ஆகஸ்ட்' : '08 - August')),
                                                '09' => ($admin_lang === 'si' ? '09 - සැප්තැම්බර්' : ($admin_lang === 'ta' ? '09 - செப்டம்பர்' : '09 - September')),
                                                '10' => ($admin_lang === 'si' ? '10 - ඔක්තෝබර්' : ($admin_lang === 'ta' ? '10 - அக்டோபர்' : '10 - October')),
                                                '11' => ($admin_lang === 'si' ? '11 - නොවැම්බර්' : ($admin_lang === 'ta' ? '11 - நவம்பர்' : '11 - November')),
                                                '12' => ($admin_lang === 'si' ? '12 - දෙසැම්බර්' : ($admin_lang === 'ta' ? '12 - டிசம்பர்' : '12 - December')),
                                            ];
                                            foreach ($adm_months as $mk => $mlabel): ?>
                                                <option value="<?php echo $mk; ?>" <?php echo $mk === $curM ? 'selected' : ''; ?>><?php echo htmlspecialchars($mlabel); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div id="directive_institution_row" style="display: none;">
                                    <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;">
                                        🔒 <?php echo $admin_lang === 'si' ? 'අදාළ ආයතනය තෝරන්න (Unique Code Protected)' : ($admin_lang === 'ta' ? 'நிறுவனத்தைத் தேர்ந்தெடுக்கவும் (Unique Code)' : 'Target Institution (Unique Code Protected)'); ?> *
                                    </label>
                                    <select id="directive_institution" name="institution_code" class="form-control" onchange="syncApplicableWithInstitution(this)" style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                        <option value=""><?php echo $admin_lang === 'si' ? '-- ආයතනය තෝරන්න --' : ($admin_lang === 'ta' ? '-- நிறுவனத்தைத் தேர்ந்தெடுக்கவும் --' : '-- Select Institution --'); ?></option>
                                        <?php
                                        $nwp_institutions = get_all_treasury_institutions();
                                        foreach ($nwp_institutions as $inst): ?>
                                            <option value="<?php echo htmlspecialchars($inst['inst_code']); ?>" data-inst-name="<?php echo htmlspecialchars($inst['inst_code'] . ' - ' . $inst['name_si']); ?>">
                                                <?php echo htmlspecialchars($inst['inst_code'] . ' — ' . $inst['name_si']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <label class="form-label" style="font-size: 0.82rem; font-weight: 700; margin-bottom: 4px;"><?php echo ta('lbl_target_scope'); ?></label>
                                    <input type="text" id="directive_applicable_input" name="applicable" class="form-control" value="All Provincial Departments" placeholder="e.g. All Provincial Ministries, Departments" style="padding: 8px 12px; font-size: 0.86rem; border-radius: 8px;">
                                </div>
                            </div>

                            <!-- RIGHT PANEL: File Attachment, Optimization & Submission -->
                            <div class="publish-panel-box">
                                <div style="display: flex; flex-direction: column; gap: 12px;">
                                    <div class="publish-panel-head">
                                        <span style="font-size: 1.15rem;">📎</span> <span><?php echo ta('panel_attachment'); ?></span>
                                    </div>

                                    <!-- Upload Box with GD Optimization -->
                                    <div class="publish-upload-zone">
                                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; color: var(--color-navy); margin-bottom: 6px; display: block;">
                                            <?php echo ta('lbl_choose_file'); ?>
                                        </label>
                                        <input type="file" name="document_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.jpg,.jpeg,.png,.webp" style="padding: 7px 10px; font-size: 0.82rem; background: #FFFFFF; border-radius: 8px;">
                                        
                                        <div style="margin-top: 9px; font-size: 0.74rem; color: #6E1320; background: #FFE4E8; padding: 7px 12px; border-radius: 8px; display: flex; align-items: center; gap: 8px; text-align: left; line-height: 1.4;">
                                            <span style="font-size: 1rem; flex-shrink: 0;">⚡</span>
                                            <span><strong>Smart GD Compression:</strong> <?php echo ta('lbl_gd_info'); ?></span>
                                        </div>
                                    </div>

                                    <!-- Manual Fallbacks Compact -->
                                    <div class="form-row" style="margin: 0; gap: 14px; opacity: 0.9;">
                                        <div style="flex: 1;">
                                            <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 4px;"><?php echo ta('lbl_manual_type'); ?></label>
                                            <input type="text" name="file_type" class="form-control" value="PDF" placeholder="PDF" style="padding: 7px 10px; font-size: 0.82rem; border-radius: 8px;">
                                        </div>
                                        <div style="flex: 1;">
                                            <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 4px;"><?php echo ta('lbl_manual_size'); ?></label>
                                            <input type="text" name="file_size" class="form-control" value="480 KB" placeholder="480 KB" style="padding: 7px 10px; font-size: 0.82rem; border-radius: 8px;">
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div style="display: flex; gap: 12px; align-items: center; padding-top: 12px; border-top: 1px solid #E2E8F0; margin-top: auto;">
                                    <button type="button" class="btn-action-primary" style="background:#E2E8F0; color:#475569; padding: 10px 18px; font-size: 0.86rem; border-radius: 10px;" onclick="switchTab('view-documents', document.querySelector('button[onclick*=\'view-documents\']'))"><?php echo ta('btn_cancel'); ?></button>
                                    <button type="submit" class="btn-action-primary" style="flex: 1; padding: 10px 22px; font-size: 0.88rem; justify-content: center; border-radius: 10px;">
                                        <span>🚀</span> <span><?php echo ta('btn_publish_submit'); ?></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 2B: PUBLIC TREASURY PRINT DOWNLOADS LOG (OTP VERIFIED)
                 ====================================================================== -->
            <div id="view-public-downloads" class="content-view">
                <div class="content-card">
                    <div class="card-head-row" style="flex-wrap:wrap; gap:12px;">
                        <div>
                            <h2 class="card-head-title">👤 <?php echo $admin_lang === 'si' ? 'මහජන භාණ්ඩාගාර මුද්‍රණ බාගත කිරීම් (Email OTP Verified)' : ($admin_lang === 'ta' ? 'பொது திறைசேரி அச்சு பதிவிறக்கங்கள் (OTP)' : 'Public Treasury Print Downloads (Email OTP Verified)'); ?></h2>
                            <p class="card-head-sub"><?php echo $admin_lang === 'si' ? 'ලියාපදිංචි නොවූ මහජන පරිශීලකයින් Email OTP මඟින් තහවුරු කර බාගත කළ සම්පූර්‍ණ විස්තර.' : ($admin_lang === 'ta' ? 'Email OTP மூலம் சரிபார்க்கப்பட்டு பதிவிறக்கம் செய்யப்பட்ட பொது பயனர்களின் விவரங்கள்.' : 'Complete log of unregistered public users who verified via Email OTP and downloaded Treasury Print documents.'); ?></p>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <input type="date" id="pubDlDateFilter" class="form-control" onchange="filterPublicDownloadsTable()" title="<?php echo $admin_lang === 'si' ? 'දිනය අනුව පෙරන්න' : 'Filter by Date'; ?>" style="width:160px;">
                            <input type="text" id="pubDlSearch" class="form-control" autocomplete="off" placeholder="<?php echo $admin_lang === 'si' ? 'නම, NIC, දුරකථන, Email හෝ ලේඛනය...' : 'Search name, NIC, mobile, email, doc...'; ?>" oninput="filterPublicDownloadsTable()" style="min-width:220px; flex:1;">
                            <button type="button" class="btn-action-primary" onclick="resetPublicDownloadsFilter()" title="Reset Filters" style="padding:8px 12px; background:#FFF1F2; color:#881337; border:1px solid #FECDD3; box-shadow:none;">↺</button>
                        </div>
                    </div>

                    <div class="data-table-wrap">
                        <table class="data-table" id="publicDownloadsTable">
                            <thead>
                                <tr>
                                    <th style="width:65px; text-align:center;">#</th>
                                    <th style="width:150px;"><?php echo ta('tbl_datetime'); ?></th>
                                    <th style="width:180px;"><?php echo $admin_lang === 'si' ? 'පරිශීලක නම' : ($admin_lang === 'ta' ? 'பெயர்' : 'User Name'); ?></th>
                                    <th style="width:135px;">NIC</th>
                                    <th style="width:130px;"><?php echo $admin_lang === 'si' ? 'දුරකථන' : ($admin_lang === 'ta' ? 'தொலைபேசி' : 'Mobile No'); ?></th>
                                    <th style="width:200px;">Email</th>
                                    <th><?php echo $admin_lang === 'si' ? 'බාගත කළ ලේඛනය' : ($admin_lang === 'ta' ? 'பதிவிறக்கிய ஆவணம்' : 'Downloaded Document'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($public_downloads_list)): ?>
                                    <?php foreach ($public_downloads_list as $pdl): ?>
                                        <tr class="pub-dl-row" data-date="<?php echo htmlspecialchars(substr((string)$pdl['downloaded_at'], 0, 10)); ?>">
                                            <td style="text-align:center; font-weight:700;">#<?php echo (int)$pdl['id']; ?></td>
                                            <td style="font-size:0.82rem; color:#475569;"><?php echo htmlspecialchars($pdl['downloaded_at']); ?></td>
                                            <td style="font-weight:700; color:#3D0912;"><?php echo htmlspecialchars($pdl['full_name']); ?></td>
                                            <td><span style="background:#FFF1F2; color:#881337; padding:3px 8px; border-radius:6px; font-weight:700; font-size:0.78rem;"><?php echo htmlspecialchars($pdl['nic']); ?></span></td>
                                            <td style="font-weight:600;"><?php echo htmlspecialchars($pdl['mobile']); ?></td>
                                            <td style="font-size:0.84rem;"><a href="mailto:<?php echo htmlspecialchars($pdl['email']); ?>" style="color:#881337; text-decoration:none; font-weight:600;"><?php echo htmlspecialchars($pdl['email']); ?></a></td>
                                            <td>
                                                <?php if (!empty($pdl['doc_ref'])): ?>
                                                    <span style="background:#FEF3C7; color:#92400E; padding:2px 7px; border-radius:6px; font-size:0.74rem; font-weight:700; margin-right:6px;"><?php echo htmlspecialchars($pdl['doc_ref']); ?></span>
                                                <?php endif; ?>
                                                <span style="font-weight:600; color:#0F172A;"><?php echo htmlspecialchars($pdl['doc_title']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center; padding:32px; color:#64748B;">
                                            <?php echo $admin_lang === 'si' ? 'තවමත් මහජන බාගත කිරීම් කිසිවක් වාර්තා වී නොමැත.' : ($admin_lang === 'ta' ? 'பொது பதிவிறக்கங்கள் எதுவும் இன்னும் பதிவு செய்யப்படவில்லை.' : 'No public OTP-verified downloads recorded yet.'); ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 3: CITIZEN INQUIRIES MANAGEMENT
                 ====================================================================== -->
            <div id="view-inquiries" class="content-view">
                <div class="content-card">
                    <div class="card-head-row">
                        <div>
                            <h2 class="card-head-title"><?php echo ta('inq_head_title'); ?></h2>
                            <p class="card-head-sub"><?php echo ta('inq_head_sub'); ?></p>
                        </div>
                    </div>

                    <div class="data-table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 70px; text-align: center;"><?php echo ta('tbl_id'); ?></th>
                                    <th style="width: 150px;"><?php echo ta('tbl_datetime'); ?></th>
                                    <th style="width: 200px;"><?php echo ta('tbl_citizen_name'); ?></th>
                                    <th style="width: 230px;"><?php echo ta('tbl_contact'); ?></th>
                                    <th style="width: 170px;"><?php echo ta('tbl_division'); ?></th>
                                    <th><?php echo ta('tbl_message_details'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($inquiries_list)): ?>
                                    <?php foreach ($inquiries_list as $inq): ?>
                                        <tr>
                                            <td style="text-align: center;"><strong>#<?php echo $inq['id']; ?></strong></td>
                                            <td style="color: #64748B; font-size: 0.82rem; white-space: nowrap;">
                                                📅 <?php echo date('Y-m-d', strtotime($inq['created_at'])); ?><br>
                                                <span style="font-size: 0.74rem; color: #94A3B8;">⏰ <?php echo date('H:i A', strtotime($inq['created_at'])); ?></span>
                                            </td>
                                            <td style="font-weight: 700; color: #3D0912; font-size: 0.92rem;">
                                                <span class="inquiry-name-text"><?php echo htmlspecialchars(get_localized_inquiry_text($inq['name'], $admin_lang)); ?></span>
                                            </td>
                                            <td>
                                                <div style="font-weight: 600; color: #881337; font-size: 0.84rem;">✉️ <?php echo htmlspecialchars($inq['email']); ?></div>
                                                <?php if (!empty($inq['phone'])): ?>
                                                    <div style="font-size: 0.76rem; color: #64748B; margin-top: 2px;">📞 <?php echo htmlspecialchars($inq['phone']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                    $loc_inq_div2 = get_localized_division_data(['title' => $inq['division'] ?: 'General Inquiry', 'division_order' => 0], $admin_lang);
                                                ?>
                                                <span style="background: #FFE4E8; color: #6E1320; padding: 4px 11px; border-radius: 12px; font-weight: 700; font-size: 0.78rem; display: inline-block;">
                                                    🏛️ <?php echo htmlspecialchars($loc_inq_div2['title']); ?>
                                                </span>
                                            </td>
                                            <td style="line-height: 1.55; color: #334155; font-size: 0.86rem;">
                                                <?php 
                                                    $display_msg = get_localized_inquiry_text($inq['message'], $admin_lang);
                                                    $has_sinhala = preg_match('/[\x{0D80}-\x{0DFF}]/u', $display_msg);
                                                    $has_tamil = preg_match('/[\x{0B80}-\x{0BFF}]/u', $display_msg);
                                                    $is_latin = preg_match('/^[A-Za-z0-9\s.,!?:;\'"()\-]+$/u', $display_msg);
                                                    $needs_trans = false;
                                                    $src_l = 'en';
                                                    $btn_t = '✨ Translate';
                                                    if ($admin_lang === 'si' && ($is_latin || $has_tamil)) {
                                                        $needs_trans = true;
                                                        $src_l = $is_latin ? 'en' : 'ta';
                                                        $btn_t = '✨ සිංහලට පරිවර්‍තනය';
                                                    } elseif ($admin_lang === 'en' && ($has_sinhala || $has_tamil)) {
                                                        $needs_trans = true;
                                                        $src_l = $has_sinhala ? 'si' : 'ta';
                                                        $btn_t = '✨ Translate to English';
                                                    } elseif ($admin_lang === 'ta' && ($is_latin || $has_sinhala)) {
                                                        $needs_trans = true;
                                                        $src_l = $has_sinhala ? 'si' : 'en';
                                                        $btn_t = '✨ மொழிபெயர்க்க';
                                                    }
                                                ?>
                                                <span class="inquiry-msg-text" data-orig="<?php echo htmlspecialchars($inq['message']); ?>"><?php echo nl2br(htmlspecialchars($display_msg)); ?></span>
                                                <?php if ($needs_trans): ?>
                                                    <button type="button" class="btn-translate-inquiry" onclick="translateInquiry(this, '<?php echo $src_l; ?>', '<?php echo $admin_lang; ?>')" title="Translate to <?php echo $current_admin_lang_name; ?>" style="margin-left:6px; font-size:0.74rem; padding:2px 8px; background:#FFF5F6; color:#881337; border:1px solid #FECDD3; border-radius:6px; cursor:pointer;"><?php echo $btn_t; ?></button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center; padding:35px; color:#64748B;"><?php echo ta('tbl_no_inquiries'); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 4: LIVE ANNOUNCEMENTS & NEWS TICKER (AUTO-TRANSLATE ENABLED)
                 ====================================================================== -->
            <div id="view-announcements" class="content-view">
                <div class="content-card" style="width: 100%; box-sizing: border-box;">
                    <div class="ticker-card-head">
                        <div>
                            <h2 class="card-head-title"><?php echo ta('ann_title'); ?></h2>
                            <p class="card-head-sub"><?php echo ta('ann_sub'); ?></p>
                        </div>
                        <button type="button" class="btn-auto-translate-all" onclick="autoTranslateAll(this)">
                            <span>✨</span> <span><?php echo ta('btn_auto_translate'); ?></span>
                        </button>
                    </div>

                    <!-- Smart Single-Language Banner -->
                    <div class="smart-translate-banner">
                        <span style="font-size: 1.15rem; flex-shrink: 0;">🌐</span>
                        <div>
                            <strong><?php echo ta('lbl_smart_single_lang'); ?></strong> <?php echo ta('lbl_smart_single_desc'); ?>
                        </div>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="action" value="save_announcement">

                        <!-- 1. ENGLISH ANNOUNCEMENT -->
                        <div class="ticker-field-box">
                            <div class="ticker-field-header">
                                <label class="ticker-lang-label" style="display: flex; align-items: center; gap: 6px;">
                                    <span style="font-size: 0.95rem;">🇬🇧</span> <span><?php echo ta('lbl_ann_en'); ?></span>
                                </label>
                                <button type="button" class="btn-translate-single" onclick="translateFrom('en', this)">
                                    <span>✨</span> <span><?php echo ta('btn_translate_from_en'); ?></span>
                                </button>
                            </div>
                            <textarea id="ticker_en" name="title_en" class="ticker-textarea" rows="2" placeholder="Notice: New circulars and payment directives published..."><?php echo htmlspecialchars($active_announcement['title_en'] ?? ''); ?></textarea>
                        </div>

                        <!-- 2. SINHALA ANNOUNCEMENT -->
                        <div class="ticker-field-box">
                            <div class="ticker-field-header">
                                <label class="ticker-lang-label" style="display: flex; align-items: center; gap: 6px;">
                                    <span style="font-size: 0.95rem;">🇱🇰</span> <span><?php echo ta('lbl_ann_si'); ?></span>
                                </label>
                                <button type="button" class="btn-translate-single" onclick="translateFrom('si', this)">
                                    <span>✨</span> <span><?php echo ta('btn_translate_from_si'); ?></span>
                                </button>
                            </div>
                            <textarea id="ticker_si" name="title_si" class="ticker-textarea" rows="2" placeholder="දැනුම්දීම: වයඹ පළාත් භාණ්ඩාගාරයේ නව වක්‍රලේඛ ප්‍රකාශයට පත් කර ඇත..."><?php echo htmlspecialchars($active_announcement['title_si'] ?? ''); ?></textarea>
                        </div>

                        <!-- 3. TAMIL ANNOUNCEMENT -->
                        <div class="ticker-field-box">
                            <div class="ticker-field-header">
                                <label class="ticker-lang-label" style="display: flex; align-items: center; gap: 6px;">
                                    <span style="font-size: 0.95rem;">🇱🇰</span> <span><?php echo ta('lbl_ann_ta'); ?></span>
                                </label>
                                <button type="button" class="btn-translate-single" onclick="translateFrom('ta', this)">
                                    <span>✨</span> <span><?php echo ta('btn_translate_from_ta'); ?></span>
                                </button>
                            </div>
                            <textarea id="ticker_ta" name="title_ta" class="ticker-textarea" rows="2" placeholder="அறிவிப்பு: வடமேல் மாகாண திறைசேரியின் புதிய சுற்றறிக்கைகள் வெளியிடப்பட்டுள்ளன..."><?php echo htmlspecialchars($active_announcement['title_ta'] ?? ''); ?></textarea>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding-top: 14px; border-top: 1px solid #F1F5F9;">
                            <button type="submit" class="btn-action-primary" style="padding: 12px 28px; font-size: 0.92rem; border-radius: 24px; box-shadow: 0 4px 14px rgba(136, 19, 55, 0.35);">
                                <span>💾</span> <span><?php echo ta('btn_save_publish_ticker'); ?></span>
                            </button>
                            <div style="font-size: 0.82rem; color: #64748B; display: flex; align-items: center; gap: 6px;">
                                <span>⚡</span> <span>Updates show immediately on public website header ribbon</span>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 5: USERS & STAFF MANAGEMENT
                 ====================================================================== -->
            <div id="view-users" class="content-view">
                <div class="content-card">
                    <div class="card-head-row">
                        <div>
                            <h2 class="card-head-title"><?php echo ta('users_head_title'); ?></h2>
                            <p class="card-head-sub"><?php echo ta('users_head_sub'); ?></p>
                        </div>
                        <button class="btn-action-primary" onclick="openModal('modal-add-user')">
                            <span><?php echo ta('btn_add_user'); ?></span>
                        </button>
                    </div>

                    <div class="data-table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><?php echo ta('tbl_id'); ?></th>
                                    <th><?php echo ta('lbl_full_name'); ?></th>
                                    <th><?php echo ta('lbl_username'); ?></th>
                                    <th><?php echo ta('lbl_email'); ?></th>
                                    <th>Role</th>
                                    <th>Created At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users_list as $usr): ?>
                                    <tr>
                                        <td><strong>#<?php echo $usr['id']; ?></strong></td>
                                        <td style="font-weight:700; color:var(--color-navy);"><?php echo htmlspecialchars($usr['full_name']); ?></td>
                                        <td><code><?php echo htmlspecialchars($usr['username']); ?></code></td>
                                        <td><?php echo htmlspecialchars($usr['email']); ?></td>
                                        <td>
                                            <span style="padding:3px 10px; border-radius:12px; font-weight:800; font-size:0.74rem; background:<?php echo $usr['role'] === 'superadmin' ? '#FEF3C7; color:#92400E;' : '#FFE4E8; color:#6E1320;'; ?>">
                                                <?php echo strtoupper(htmlspecialchars($usr['role'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($usr['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 6: TREASURY DIVISIONS
                 ====================================================================== -->
            <div id="view-divisions" class="content-view">
                <div class="content-card">
                    <div class="card-head-row">
                        <div>
                            <h2 class="card-head-title"><?php echo ta('div_head_title'); ?></h2>
                            <p class="card-head-sub"><?php echo ta('div_head_sub'); ?></p>
                        </div>
                        <button class="btn-action-primary" onclick="openModal('modal-add-division')">
                            <span><?php echo ta('btn_add_division'); ?></span>
                        </button>
                    </div>

                    <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap:20px;">
                        <?php foreach ($divisions_list as $div): 
                            $loc_div = get_localized_division_data($div, $admin_lang);
                        ?>
                            <div style="background:linear-gradient(145deg, #FFFFFF 0%, #FFF5F6 58%, #FFE4E8 100%); border:1px solid #FECDD3; border-radius:16px; padding:20px; display:flex; flex-direction:column; justify-content:space-between; position:relative; transition:all 0.2s ease;" onmouseover="this.style.boxShadow='0 6px 18px rgba(136, 19, 55,0.12)'; this.style.borderColor='#FDA4AF';" onmouseout="this.style.boxShadow='none'; this.style.borderColor='#FECDD3';">
                                <div>
                                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                                        <div style="font-size:1.9rem;"><?php echo htmlspecialchars($div['icon'] ?: '🏛️'); ?></div>
                                        <div style="display:flex; align-items:center; gap:6px;">
                                            <span style="font-size:0.7rem; font-weight:700; color:#881337; background:#FFE4E8; padding:2px 8px; border-radius:12px;">#<?php echo (int)$div['division_order']; ?></span>
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this division?');" style="margin:0; display:inline;">
                                                <input type="hidden" name="action" value="delete_division">
                                                <input type="hidden" name="division_id" value="<?php echo (int)$div['id']; ?>">
                                                <button type="submit" title="Delete Division" style="background:none; border:none; cursor:pointer; color:#94A3B8; font-size:0.85rem; padding:2px;" onmouseover="this.style.color='#EF4444'" onmouseout="this.style.color='#94A3B8'">🗑️</button>
                                            </form>
                                        </div>
                                    </div>
                                    <h3 class="division-card-title" style="color:#3D0912; font-size:1.05rem; font-weight:800; margin-bottom:8px; line-height:1.3;">
                                        <?php echo (int)$div['division_order'] . '. ' . htmlspecialchars($loc_div['title']); ?>
                                    </h3>
                                    <p class="division-card-desc" style="font-size:0.84rem; color:#64748B; line-height:1.55; margin-bottom:14px;">
                                        <?php echo htmlspecialchars($loc_div['description']); ?>
                                    </p>
                                </div>
                                <?php if (!empty($div['link'])): ?>
                                    <div style="border-top:1px dashed #E2E8F0; padding-top:10px; font-size:0.76rem; color:#881337; display:flex; align-items:center; justify-content:space-between;">
                                        <span>Portal: <code><?php echo htmlspecialchars($div['link']); ?></code></span>
                                        <span>➔</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 6B: WEBSITE SETTINGS (SOCIAL MEDIA, CONTACT, RTI, LINKS & MAP)
                 ====================================================================== -->
            <?php
            $active_ws_tab = $_SESSION['active_ws_tab'] ?? 'home';
            unset($_SESSION['active_ws_tab']);
            if (!in_array($active_ws_tab, ['home', 'downloads', 'divisions', 'about', 'rti', 'contact', 'footer'], true)) {
                $active_ws_tab = 'home';
            }
            $ws_i18n_val = function(string $l, string $k) use ($site_settings, $nwp_translations): string {
                $sk = 'i18n_' . $l . '_' . $k;
                if (isset($site_settings[$sk]) && $site_settings[$sk] !== '') {
                    return (string)$site_settings[$sk];
                }
                return (string)($nwp_translations[$l][$k] ?? '');
            };
            $default_slides_list = [
                'assets/topbar/hero/1.jpg', 'assets/topbar/hero/2.jpg',
                'assets/topbar/hero/3.jpg', 'assets/topbar/hero/4.jpg', 'assets/topbar/hero/5.jpg',
                'assets/topbar/hero/6.jpg', 'assets/topbar/hero/7.jpg', 'assets/topbar/hero/8.jpg',
                'assets/topbar/hero/9.jpg'
            ];
            $cur_slides_json = $site_settings['home_hero_slides'] ?? '';
            $ws_hero_slides = ($cur_slides_json !== '' && is_array(json_decode($cur_slides_json, true))) ? json_decode($cur_slides_json, true) : $default_slides_list;
            ?>
            <div id="view-site-settings" class="content-view">
                <div class="content-card">
                    <div class="card-head-row" style="border-bottom: 1px solid #FECDD3; padding-bottom: 10px; margin-bottom: 14px;">
                        <div>
                            <h2 class="card-head-title">⚙️ <?php echo ta('nav_settings'); ?></h2>
                            <p class="card-head-sub">
                                <?php echo $admin_lang === 'si'
                                    ? 'පහත Website Navigation Panel එකෙන් අදාළ පිටුව තෝරා එහි ඇති සියලුම components වෙනස් කිරීම (CRUD) සිදු කරන්න.'
                                    : ($admin_lang === 'ta'
                                        ? 'கீழே உள்ள வழிசெலுத்தல் பட்டியிலிருந்து பிரிவைத் தேர்ந்தெடுத்து அனைத்து கூறுகளையும் நிர்வகிக்கவும்.'
                                        : 'Select a website section from the navigation bar below to manage & CRUD all components on that page.'); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Website-Matched Section Navigation Panel -->
                    <div class="ws-subnav-bar" role="tablist">
                        <button type="button" class="ws-subnav-btn <?php echo $active_ws_tab === 'home' ? 'active' : ''; ?>" data-ws-tab="home" onclick="switchWsTab('home', this)">
                            <span>🏠</span> <span><?php echo t('navHome'); ?></span>
                        </button>
                        <button type="button" class="ws-subnav-btn <?php echo $active_ws_tab === 'downloads' ? 'active' : ''; ?>" data-ws-tab="downloads" onclick="switchWsTab('downloads', this)">
                            <span>📥</span> <span><?php echo t('navDownloads'); ?></span>
                        </button>
                        <button type="button" class="ws-subnav-btn <?php echo $active_ws_tab === 'divisions' ? 'active' : ''; ?>" data-ws-tab="divisions" onclick="switchWsTab('divisions', this)">
                            <span>🏛️</span> <span><?php echo t('navDivisions'); ?></span>
                        </button>
                        <button type="button" class="ws-subnav-btn <?php echo $active_ws_tab === 'about' ? 'active' : ''; ?>" data-ws-tab="about" onclick="switchWsTab('about', this)">
                            <span>ℹ️</span> <span><?php echo t('navAbout'); ?></span>
                        </button>
                        <button type="button" class="ws-subnav-btn <?php echo $active_ws_tab === 'rti' ? 'active' : ''; ?>" data-ws-tab="rti" onclick="switchWsTab('rti', this)">
                            <span>⚖️</span> <span><?php echo t('navRti'); ?></span>
                        </button>
                        <button type="button" class="ws-subnav-btn <?php echo $active_ws_tab === 'contact' ? 'active' : ''; ?>" data-ws-tab="contact" onclick="switchWsTab('contact', this)">
                            <span>📞</span> <span><?php echo t('navContact'); ?></span>
                        </button>
                        <button type="button" class="ws-subnav-btn <?php echo $active_ws_tab === 'footer' ? 'active' : ''; ?>" data-ws-tab="footer" onclick="switchWsTab('footer', this)">
                            <span>🦶</span> <span>Footer</span>
                        </button>
                    </div>

                    <!-- 1. HOME SECTION COMPONENTS -->
                    <div id="ws-panel-home" class="ws-subpanel <?php echo $active_ws_tab === 'home' ? 'active' : ''; ?>">
                        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="home">
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>🏠</span> <span>Hero Banner &amp; Featured Titles (EN / SI / TA)</span></div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Hero Kicker (EN)</label><input type="text" name="settings[i18n_en_brandSub]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'brandSub')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Hero Kicker (සිංහල)</label><input type="text" name="settings[i18n_si_brandSub]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'brandSub')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Hero Kicker (தமிழ்)</label><input type="text" name="settings[i18n_ta_brandSub]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'brandSub')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Hero Main Title (EN)</label><input type="text" name="settings[i18n_en_brandMain]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'brandMain')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Hero Main Title (සිංහල)</label><input type="text" name="settings[i18n_si_brandMain]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'brandMain')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Hero Main Title (தமிழ்)</label><input type="text" name="settings[i18n_ta_brandMain]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'brandMain')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Hero Tagline (EN)</label><input type="text" name="settings[i18n_en_heroTagline]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'heroTagline')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Hero Tagline (සිංහල)</label><input type="text" name="settings[i18n_si_heroTagline]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'heroTagline')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Hero Tagline (தமிழ்)</label><input type="text" name="settings[i18n_ta_heroTagline]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'heroTagline')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Featured Section Heading (EN)</label><input type="text" name="settings[i18n_en_featuredDownloadsTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'featuredDownloadsTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Featured Section Heading (සිංහල)</label><input type="text" name="settings[i18n_si_featuredDownloadsTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'featuredDownloadsTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Featured Section Heading (தமிழ்)</label><input type="text" name="settings[i18n_ta_featuredDownloadsTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'featuredDownloadsTitle')); ?>"></div>
                                </div>
                                <div style="display:flex; justify-content:flex-end; margin-top:6px;">
                                    <button type="submit" class="btn-action-primary" style="padding:8px 20px;"><span>💾</span> <span>Save Home Texts</span></button>
                                </div>
                            </div>
                        </form>

                        <!-- Hero Slideshow Images CRUD -->
                        <div class="publish-panel-box">
                            <div class="publish-panel-head" style="justify-content:space-between;">
                                <span>🖼️ Hero Slideshow Images (<?php echo count($ws_hero_slides); ?>)</span>
                            </div>
                            <form method="POST" enctype="multipart/form-data" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                                <input type="hidden" name="action" value="add_hero_slide">
                                <input type="file" name="hero_slide_file" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="flex:1; min-width:220px; padding:6px 10px;" required>
                                <button type="submit" class="btn-action-primary" style="padding:8px 16px; white-space:nowrap;"><span>➕</span> <span>Upload Slide</span></button>
                            </form>
                            <div class="ws-hero-grid">
                                <?php foreach ($ws_hero_slides as $sIdx => $sRel): ?>
                                    <div class="ws-hero-thumb">
                                        <img src="<?php echo htmlspecialchars(base_url(ltrim((string)$sRel, '/'))); ?>" alt="Slide <?php echo $sIdx + 1; ?>">
                                        <form method="POST" onsubmit="return confirm('Remove this hero slide?');" style="margin:0;">
                                            <input type="hidden" name="action" value="delete_hero_slide">
                                            <input type="hidden" name="slide_index" value="<?php echo $sIdx; ?>">
                                            <button type="submit" class="ws-hero-del" title="Delete Slide">✕</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- 2. DOWNLOADS SECTION COMPONENTS -->
                    <div id="ws-panel-downloads" class="ws-subpanel <?php echo $active_ws_tab === 'downloads' ? 'active' : ''; ?>">
                        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="downloads">
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>📥</span> <span>Downloads Page Banner &amp; Labels (EN / SI / TA)</span></div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Banner Kicker (EN)</label><input type="text" name="settings[i18n_en_dlPageKicker]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'dlPageKicker')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Banner Kicker (සිංහල)</label><input type="text" name="settings[i18n_si_dlPageKicker]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'dlPageKicker')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Banner Kicker (தமிழ்)</label><input type="text" name="settings[i18n_ta_dlPageKicker]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'dlPageKicker')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Page Title (EN)</label><input type="text" name="settings[i18n_en_dlPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'dlPageTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Page Title (සිංහල)</label><input type="text" name="settings[i18n_si_dlPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'dlPageTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Page Title (தமிழ்)</label><input type="text" name="settings[i18n_ta_dlPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'dlPageTitle')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Page Description (EN)</label><input type="text" name="settings[i18n_en_dlPageDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'dlPageDesc')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Page Description (සිංහල)</label><input type="text" name="settings[i18n_si_dlPageDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'dlPageDesc')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Page Description (தமிழ்)</label><input type="text" name="settings[i18n_ta_dlPageDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'dlPageDesc')); ?>"></div>
                                </div>
                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:6px;">
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <button type="button" class="btn-action-primary" style="background:#881337; padding:7px 14px; font-size:0.8rem;" onclick="openAddCategoryModal()">🗂️ Manage Categories (CRUD)</button>
                                        <button type="button" class="btn-action-primary" style="background:#0F172A; padding:7px 14px; font-size:0.8rem;" onclick="switchTab('view-documents', null)">📑 Manage Documents (<?php echo $total_docs; ?>)</button>
                                        <button type="button" class="btn-action-primary" style="background:#059669; padding:7px 14px; font-size:0.8rem;" onclick="switchTab('view-publish-directive', null)">➕ Publish New Document</button>
                                    </div>
                                    <button type="submit" class="btn-action-primary" style="padding:8px 20px;"><span>💾</span> <span>Save Downloads Texts</span></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- 3. OUR DIVISIONS SECTION COMPONENTS -->
                    <div id="ws-panel-divisions" class="ws-subpanel <?php echo $active_ws_tab === 'divisions' ? 'active' : ''; ?>">
                        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="divisions">
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>🏛️</span> <span>Divisions Page Banner &amp; Department Names (EN / SI / TA)</span></div>

                                <!-- Page Banner Title -->
                                <div style="background:#FFF8F9; border:1px solid #F3D5DE; border-radius:10px; padding:10px 12px;">
                                    <div style="font-size:0.75rem; font-weight:800; color:#5A101B; text-transform:uppercase; letter-spacing:0.4px; margin-bottom:6px;">📄 Page Banner Title</div>
                                    <div class="form-row" style="margin:0; gap:12px;">
                                        <div style="flex:1;"><label class="form-label">Page Title (EN)</label><input type="text" name="settings[i18n_en_divPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divPageTitle')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Page Title (සිංහල)</label><input type="text" name="settings[i18n_si_divPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divPageTitle')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Page Title (தமிழ்)</label><input type="text" name="settings[i18n_ta_divPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divPageTitle')); ?>"></div>
                                    </div>
                                </div>

                                <!-- Main Category 1: Accounts & Payments + Sub Categories -->
                                <div style="background:#fff; border:1.5px solid #E5C1CB; border-radius:12px; padding:12px; display:flex; flex-direction:column; gap:10px;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span style="background:#5A101B; color:#fff; font-size:0.7rem; font-weight:800; padding:3px 8px; border-radius:6px;">MAIN CATEGORY 01</span>
                                        <span style="font-weight:800; color:#4E0D17; font-size:0.86rem;">📑 Accounts &amp; Payments Department</span>
                                    </div>
                                    <div class="form-row" style="margin:0; gap:12px;">
                                        <div style="flex:1;"><label class="form-label">Main Name (EN)</label><input type="text" name="settings[i18n_en_divAcc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divAcc')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Main Name (සිංහල)</label><input type="text" name="settings[i18n_si_divAcc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divAcc')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Main Name (தமிழ்)</label><input type="text" name="settings[i18n_ta_divAcc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divAcc')); ?>"></div>
                                    </div>
                                    <div style="margin-left:14px; padding:10px 12px; background:#FFF5F6; border-left:3.5px solid #881337; border-radius:0 8px 8px 0; display:flex; flex-direction:column; gap:8px;">
                                        <div style="font-size:0.74rem; font-weight:800; color:#881337; display:flex; align-items:center; gap:6px;">
                                            <span style="background:#FFE4E6; color:#881337; padding:2px 7px; border-radius:5px;">SUB-CATEGORIES</span>
                                            <span>↳ Under Accounts &amp; Payments</span>
                                        </div>
                                        <div class="form-row" style="margin:0; gap:12px;">
                                            <div style="flex:1;"><label class="form-label">↳ Sub 1 (EN)</label><input type="text" name="settings[i18n_en_divAccSub1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divAccSub1')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 1 (සිංහල)</label><input type="text" name="settings[i18n_si_divAccSub1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divAccSub1')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 1 (தமிழ்)</label><input type="text" name="settings[i18n_ta_divAccSub1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divAccSub1')); ?>"></div>
                                        </div>
                                        <div class="form-row" style="margin:0; gap:12px;">
                                            <div style="flex:1;"><label class="form-label">↳ Sub 2 (EN)</label><input type="text" name="settings[i18n_en_divAccSub2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divAccSub2')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 2 (සිංහල)</label><input type="text" name="settings[i18n_si_divAccSub2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divAccSub2')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 2 (தமிழ்)</label><input type="text" name="settings[i18n_ta_divAccSub2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divAccSub2')); ?>"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Main Category 2: Finance & Revenue + Sub Categories -->
                                <div style="background:#fff; border:1.5px solid #E5C1CB; border-radius:12px; padding:12px; display:flex; flex-direction:column; gap:10px;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span style="background:#5A101B; color:#fff; font-size:0.7rem; font-weight:800; padding:3px 8px; border-radius:6px;">MAIN CATEGORY 02</span>
                                        <span style="font-weight:800; color:#4E0D17; font-size:0.86rem;">💰 Finance &amp; Revenue Department</span>
                                    </div>
                                    <div class="form-row" style="margin:0; gap:12px;">
                                        <div style="flex:1;"><label class="form-label">Main Name (EN)</label><input type="text" name="settings[i18n_en_divRev]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divRev')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Main Name (සිංහල)</label><input type="text" name="settings[i18n_si_divRev]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divRev')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Main Name (தமிழ்)</label><input type="text" name="settings[i18n_ta_divRev]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divRev')); ?>"></div>
                                    </div>
                                    <div style="margin-left:14px; padding:10px 12px; background:#FFF5F6; border-left:3.5px solid #881337; border-radius:0 8px 8px 0; display:flex; flex-direction:column; gap:8px;">
                                        <div style="font-size:0.74rem; font-weight:800; color:#881337; display:flex; align-items:center; gap:6px;">
                                            <span style="background:#FFE4E6; color:#881337; padding:2px 7px; border-radius:5px;">SUB-CATEGORIES</span>
                                            <span>↳ Under Finance &amp; Revenue</span>
                                        </div>
                                        <div class="form-row" style="margin:0; gap:12px;">
                                            <div style="flex:1;"><label class="form-label">↳ Sub 1 (EN)</label><input type="text" name="settings[i18n_en_divRevSub1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divRevSub1')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 1 (සිංහල)</label><input type="text" name="settings[i18n_si_divRevSub1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divRevSub1')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 1 (தமிழ்)</label><input type="text" name="settings[i18n_ta_divRevSub1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divRevSub1')); ?>"></div>
                                        </div>
                                        <div class="form-row" style="margin:0; gap:12px;">
                                            <div style="flex:1;"><label class="form-label">↳ Sub 2 (EN)</label><input type="text" name="settings[i18n_en_divRevSub2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divRevSub2')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 2 (සිංහල)</label><input type="text" name="settings[i18n_si_divRevSub2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divRevSub2')); ?>"></div>
                                            <div style="flex:1;"><label class="form-label">↳ Sub 2 (தமிழ்)</label><input type="text" name="settings[i18n_ta_divRevSub2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divRevSub2')); ?>"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Main Category 3: Budget Department -->
                                <div style="background:#fff; border:1.5px solid #E5C1CB; border-radius:12px; padding:12px; display:flex; flex-direction:column; gap:10px;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span style="background:#5A101B; color:#fff; font-size:0.7rem; font-weight:800; padding:3px 8px; border-radius:6px;">MAIN CATEGORY 03</span>
                                        <span style="font-weight:800; color:#4E0D17; font-size:0.86rem;">📊 Budget Department</span>
                                    </div>
                                    <div class="form-row" style="margin:0; gap:12px;">
                                        <div style="flex:1;"><label class="form-label">Main Name (EN)</label><input type="text" name="settings[i18n_en_divBud]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'divBud')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Main Name (සිංහල)</label><input type="text" name="settings[i18n_si_divBud]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'divBud')); ?>"></div>
                                        <div style="flex:1;"><label class="form-label">Main Name (தமிழ்)</label><input type="text" name="settings[i18n_ta_divBud]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'divBud')); ?>"></div>
                                    </div>
                                </div>

                                <div style="display:flex; justify-content:flex-end; margin-top:6px;">
                                    <button type="submit" class="btn-action-primary" style="padding:8px 20px;"><span>💾</span> <span>Save Divisions Texts</span></button>
                                </div>
                            </div>
                        </form>

                        <!-- Divisions CRUD Table + Add -->
                        <div class="publish-panel-box">
                            <div class="publish-panel-head" style="justify-content:space-between;">
                                <span>🏛️ Treasury Divisions CRUD (<?php echo count($divisions_list); ?>)</span>
                                <button type="button" class="btn-action-primary" style="padding:5px 12px; font-size:0.78rem;" onclick="openModal('modal-add-division')">➕ Add Division</button>
                            </div>
                            <div class="data-table-wrap">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Division Name</th>
                                            <th>Portal Link</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($divisions_list as $div): $loc_d = get_localized_division_data($div, $admin_lang); ?>
                                            <tr>
                                                <td><?php echo (int)$div['division_order']; ?></td>
                                                <td><strong><?php echo htmlspecialchars(($div['icon'] ?: '🏛️') . ' ' . $loc_d['title']); ?></strong></td>
                                                <td><code><?php echo htmlspecialchars($div['link'] ?? ''); ?></code></td>
                                                <td>
                                                    <form method="POST" onsubmit="return confirm('Delete this division?');" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete_division">
                                                        <input type="hidden" name="return_to_ws" value="1">
                                                        <input type="hidden" name="division_id" value="<?php echo (int)$div['id']; ?>">
                                                        <button type="submit" class="btn-tbl-action btn-tbl-delete">🗑️ Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <!-- Divisions Page Full Content, Sub-Divisions & Bullet Points CRUD -->
                        <?php
                        $div_detail_data = function_exists('get_divisions_detail_data') ? get_divisions_detail_data() : [];
                        $div_detail_json = json_encode($div_detail_data, JSON_UNESCAPED_UNICODE);
                        ?>
                        <form method="POST" id="divisionsDetailCrudForm" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="divisions">
                            <input type="hidden" name="settings[divisions_detail_content]" id="divisionsDetailContentInput" value="<?php echo htmlspecialchars($div_detail_json); ?>">
                            <div class="publish-panel-box">
                                <div class="publish-panel-head" style="justify-content:space-between; flex-wrap:wrap; gap:8px;">
                                    <span>📑 <?php echo $admin_lang === 'si' ? 'අංශ විස්තර, උප-අංශ සහ කරුණු (Divisions Page Details CRUD)' : ($admin_lang === 'ta' ? 'பிரிவு விவரங்கள் & துணைப் பிரிவுகள் (CRUD)' : 'Divisions Page Details, Sub-Divisions & Bullet Points (CRUD)'); ?></span>
                                    <div style="display:flex; gap:8px; align-items:center;">
                                        <button type="button" class="btn-action-primary" style="padding:6px 14px; font-size:0.78rem; background:#0F766E;" onclick="addDivisionDetailBlock()">➕ Add Department</button>
                                        <button type="submit" class="btn-action-primary" style="padding:6px 16px; font-size:0.8rem;">💾 Save &amp; Sync Live</button>
                                    </div>
                                </div>
                                <div id="divisionsDetailEditorList" style="display:flex; flex-direction:column; gap:12px;"></div>
                                <div style="display:flex; justify-content:flex-end; margin-top:10px;">
                                    <button type="submit" class="btn-action-primary" style="padding:9px 22px; font-size:0.86rem;">💾 <?php echo $admin_lang === 'si' ? 'අංශ විස්තර සුරකින්න (Live Update)' : ($admin_lang === 'ta' ? 'விவரங்களை சேமிக்கவும்' : 'Save Division Details &amp; Sync Live'); ?></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- 4. ABOUT US SECTION COMPONENTS -->
                    <div id="ws-panel-about" class="ws-subpanel <?php echo $active_ws_tab === 'about' ? 'active' : ''; ?>">
                        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="about">
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>ℹ️</span> <span>About Us, Vision &amp; Mission (EN / SI / TA)</span></div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">About Title (EN)</label><input type="text" name="settings[i18n_en_aboutTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'aboutTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">About Title (සිංහල)</label><input type="text" name="settings[i18n_si_aboutTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'aboutTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">About Title (தமிழ்)</label><input type="text" name="settings[i18n_ta_aboutTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'aboutTitle')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">About Subtitle (EN)</label><input type="text" name="settings[i18n_en_aboutDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'aboutDesc')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">About Subtitle (සිංහල)</label><input type="text" name="settings[i18n_si_aboutDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'aboutDesc')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">About Subtitle (தமிழ்)</label><input type="text" name="settings[i18n_ta_aboutDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'aboutDesc')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Intro Paragraph 1 (EN)</label><textarea name="settings[i18n_en_aboutIntroP1]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('en', 'aboutIntroP1')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Intro Paragraph 1 (සිංහල)</label><textarea name="settings[i18n_si_aboutIntroP1]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('si', 'aboutIntroP1')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Intro Paragraph 1 (தமிழ்)</label><textarea name="settings[i18n_ta_aboutIntroP1]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('ta', 'aboutIntroP1')); ?></textarea></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Intro Paragraph 2 (EN)</label><textarea name="settings[i18n_en_aboutIntroP2]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('en', 'aboutIntroP2')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Intro Paragraph 2 (සිංහල)</label><textarea name="settings[i18n_si_aboutIntroP2]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('si', 'aboutIntroP2')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Intro Paragraph 2 (தமிழ்)</label><textarea name="settings[i18n_ta_aboutIntroP2]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('ta', 'aboutIntroP2')); ?></textarea></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Vision Text (EN)</label><textarea name="settings[i18n_en_ourVisionText]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('en', 'ourVisionText')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Vision Text (සිංහල)</label><textarea name="settings[i18n_si_ourVisionText]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('si', 'ourVisionText')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Vision Text (தமிழ்)</label><textarea name="settings[i18n_ta_ourVisionText]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('ta', 'ourVisionText')); ?></textarea></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">Mission Text (EN)</label><textarea name="settings[i18n_en_ourMissionText]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('en', 'ourMissionText')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Mission Text (සිංහල)</label><textarea name="settings[i18n_si_ourMissionText]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('si', 'ourMissionText')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">Mission Text (தமிழ்)</label><textarea name="settings[i18n_ta_ourMissionText]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('ta', 'ourMissionText')); ?></textarea></div>
                                </div>
                                <div style="display:flex; justify-content:flex-end; margin-top:6px;">
                                    <button type="submit" class="btn-action-primary" style="padding:8px 20px;"><span>💾</span> <span>Save About &amp; Vision/Mission</span></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- 5. RTI SERVICE SECTION COMPONENTS -->
                    <div id="ws-panel-rti" class="ws-subpanel <?php echo $active_ws_tab === 'rti' ? 'active' : ''; ?>">
                        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="rti">
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>⚖️</span> <span>RTI Service Content &amp; Officer Contact (EN / SI / TA)</span></div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">RTI Page Title (EN)</label><input type="text" name="settings[i18n_en_rtiPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'rtiPageTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">RTI Page Title (සිංහල)</label><input type="text" name="settings[i18n_si_rtiPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'rtiPageTitle')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">RTI Page Title (தமிழ்)</label><input type="text" name="settings[i18n_ta_rtiPageTitle]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'rtiPageTitle')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">RTI Subtitle (EN)</label><input type="text" name="settings[i18n_en_rtiPageDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'rtiPageDesc')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">RTI Subtitle (සිංහල)</label><input type="text" name="settings[i18n_si_rtiPageDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'rtiPageDesc')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">RTI Subtitle (தமிழ்)</label><input type="text" name="settings[i18n_ta_rtiPageDesc]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'rtiPageDesc')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">RTI Intro Paragraph (EN)</label><textarea name="settings[i18n_en_rtiIntroP]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('en', 'rtiIntroP')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">RTI Intro Paragraph (සිංහල)</label><textarea name="settings[i18n_si_rtiIntroP]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('si', 'rtiIntroP')); ?></textarea></div>
                                    <div style="flex:1;"><label class="form-label">RTI Intro Paragraph (தமிழ்)</label><textarea name="settings[i18n_ta_rtiIntroP]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('ta', 'rtiIntroP')); ?></textarea></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div style="flex:1;"><label class="form-label">RTI Information Officer Phone</label><input type="text" name="settings[rti_officer_phone]" class="form-control" value="<?php echo htmlspecialchars($site_settings['rti_officer_phone'] ?? ''); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">RTI Information Officer Email</label><input type="text" name="settings[rti_officer_email]" class="form-control" value="<?php echo htmlspecialchars($site_settings['rti_officer_email'] ?? ''); ?>"></div>
                                </div>
                                <div style="display:flex; justify-content:flex-end; margin-top:6px;">
                                    <button type="submit" class="btn-action-primary" style="padding:8px 20px;"><span>💾</span> <span>Save RTI Settings</span></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- 6. CONTACT, SOCIAL MEDIA & FOOTER SECTION COMPONENTS -->
                    <div id="ws-panel-contact" class="ws-subpanel <?php echo $active_ws_tab === 'contact' ? 'active' : ''; ?>">
                        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="contact">

                            <!-- Social Media & WhatsApp -->
                            <div class="publish-panel-box">
                                <div class="publish-panel-head">
                                    <span>🌐</span>
                                    <span><?php echo $admin_lang === 'si' ? 'සමාජ මාධ්‍ය සහ WhatsApp (Social Media & Messaging)' : ($admin_lang === 'ta' ? 'சமூக ஊடகங்கள் & WhatsApp' : 'Social Media & WhatsApp Links'); ?></span>
                                </div>
                                <div class="form-row" style="margin: 0; gap: 14px;">
                                    <div style="flex: 1;">
                                        <label class="form-label">Facebook URL</label>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="text" id="social_facebook_inp" name="settings[social_facebook]" class="form-control" value="<?php echo htmlspecialchars($site_settings['social_facebook'] ?? ''); ?>" placeholder="https://facebook.com/yourpage">
                                            <button type="button" onclick="clearSocialField('social_facebook_inp')" title="Remove Facebook" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:7px 10px; cursor:pointer; font-weight:700; flex-shrink:0;">🗑️</button>
                                        </div>
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="form-label">WhatsApp (Number or wa.me Link)</label>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="text" id="social_whatsapp_inp" name="settings[social_whatsapp]" class="form-control" value="<?php echo htmlspecialchars($site_settings['social_whatsapp'] ?? ''); ?>" placeholder="e.g. 0771234567 or https://wa.me/94771234567">
                                            <button type="button" onclick="clearSocialField('social_whatsapp_inp')" title="Remove WhatsApp" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:7px 10px; cursor:pointer; font-weight:700; flex-shrink:0;">🗑️</button>
                                        </div>
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="form-label">X (Twitter) URL</label>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="text" id="social_twitter_inp" name="settings[social_twitter]" class="form-control" value="<?php echo htmlspecialchars($site_settings['social_twitter'] ?? ''); ?>" placeholder="https://twitter.com/yourhandle">
                                            <button type="button" onclick="clearSocialField('social_twitter_inp')" title="Remove X (Twitter)" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:7px 10px; cursor:pointer; font-weight:700; flex-shrink:0;">🗑️</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-row" style="margin: 0; gap: 14px;">
                                    <div style="flex: 1;">
                                        <label class="form-label">Instagram URL</label>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="text" id="social_instagram_inp" name="settings[social_instagram]" class="form-control" value="<?php echo htmlspecialchars($site_settings['social_instagram'] ?? ''); ?>" placeholder="https://instagram.com/yourhandle">
                                            <button type="button" onclick="clearSocialField('social_instagram_inp')" title="Remove Instagram" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:7px 10px; cursor:pointer; font-weight:700; flex-shrink:0;">🗑️</button>
                                        </div>
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="form-label">LinkedIn URL</label>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="text" id="social_linkedin_inp" name="settings[social_linkedin]" class="form-control" value="<?php echo htmlspecialchars($site_settings['social_linkedin'] ?? ''); ?>" placeholder="https://linkedin.com/company/...">
                                            <button type="button" onclick="clearSocialField('social_linkedin_inp')" title="Remove LinkedIn" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:7px 10px; cursor:pointer; font-weight:700; flex-shrink:0;">🗑️</button>
                                        </div>
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="form-label">YouTube URL (Optional)</label>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="text" id="social_youtube_inp" name="settings[social_youtube]" class="form-control" value="<?php echo htmlspecialchars($site_settings['social_youtube'] ?? ''); ?>" placeholder="https://youtube.com/@channel">
                                            <button type="button" onclick="clearSocialField('social_youtube_inp')" title="Remove YouTube" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:7px 10px; cursor:pointer; font-weight:700; flex-shrink:0;">🗑️</button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Custom Social Media Platforms (Dynamic + Auto-Icon) -->
                                <div style="margin-top: 10px; padding: 12px 14px; background: #FFF5F6; border: 1px solid #FECDD3; border-radius: 10px;">
                                    <div style="font-size: 0.82rem; font-weight: 800; color: #4E0D17; margin-bottom: 8px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                                        <span>➕ <?php echo $admin_lang === 'si' ? 'අලුත් සමාජ මාධ්‍ය Platform එකක් එක් කරන්න (Auto-Icon)' : ($admin_lang === 'ta' ? 'புதிய சமூக ஊடகத்தைச் சேர்க்கவும் (Auto-Icon)' : 'Add Custom Social Media Platform (Auto-Icon)'); ?></span>
                                        <span style="font-size:0.72rem; font-weight:600; color:#64748B;">TikTok, Telegram, Threads, Viber, Pinterest, GitHub, etc.</span>
                                    </div>
                                    <input type="hidden" name="settings[custom_social_links]" id="customSocialLinksInput" value="<?php echo htmlspecialchars($site_settings['custom_social_links'] ?? '[]'); ?>">
                                    <div id="customSocialLinksList" style="display:flex; flex-direction:column; gap:8px; margin-bottom:10px;"></div>
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <span id="newSocialIconPreview" style="width:36px; height:36px; border-radius:9px; background:#FFFFFF; border:1px solid #FECDD3; display:inline-flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0;" title="Auto-detected Icon">🌐</span>
                                        <input type="text" id="newSocialName" class="form-control" placeholder="<?php echo $admin_lang === 'si' ? 'Platform නම (උදා: TikTok, Telegram)' : 'Platform Name (e.g. TikTok, Telegram)'; ?>" oninput="updateNewSocialIconPreview()" style="flex:1; min-width:160px;">
                                        <input type="url" id="newSocialUrl" class="form-control" placeholder="https://..." oninput="updateNewSocialIconPreview()" style="flex:1.6; min-width:220px;">
                                        <button type="button" class="btn-action-primary" onclick="addCustomSocialPlatform()" style="padding:8px 16px; white-space:nowrap;">➕ Add</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Contact & Office Hours -->
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>📞</span> <span>Contact Details &amp; Address</span></div>
                                <div class="form-row" style="margin: 0; gap: 14px;">
                                    <div style="flex: 1.4;"><label class="form-label">Office Telephone(s)</label><input type="text" name="settings[contact_phone]" class="form-control" value="<?php echo htmlspecialchars($site_settings['contact_phone'] ?? ''); ?>"></div>
                                    <div style="flex: 1;"><label class="form-label">Fax Number</label><input type="text" name="settings[contact_fax]" class="form-control" value="<?php echo htmlspecialchars($site_settings['contact_fax'] ?? ''); ?>"></div>
                                    <div style="flex: 0.7;"><label class="form-label">Citizen Hotline</label><input type="text" name="settings[citizen_hotline]" class="form-control" value="<?php echo htmlspecialchars($site_settings['citizen_hotline'] ?? '1919'); ?>"></div>
                                </div>
                                <div style="margin-top: 8px; padding: 12px 14px; background: #FFF5F6; border: 1px solid #FECDD3; border-radius: 10px;">
                                    <div style="font-size: 0.82rem; font-weight: 800; color: #4E0D17; margin-bottom: 10px;">📞 Division &amp; Sub-Division Direct Telephone Numbers</div>
                                    <div class="form-row" style="margin: 0; gap: 12px;">
                                        <div style="flex: 1;"><label class="form-label">Accounts Section (Treasury)</label><input type="text" name="settings[phone_div_acc_treasury]" class="form-control" value="<?php echo htmlspecialchars($site_settings['phone_div_acc_treasury'] ?? '+94 (037) 222 3000'); ?>" placeholder="+94 (037) 222 xxxx"></div>
                                        <div style="flex: 1;"><label class="form-label">Motor Vehicle Revenue License Section</label><input type="text" name="settings[phone_div_acc_license]" class="form-control" value="<?php echo htmlspecialchars($site_settings['phone_div_acc_license'] ?? '+94 (037) 222 3000'); ?>" placeholder="+94 (037) 222 xxxx"></div>
                                    </div>
                                    <div class="form-row" style="margin: 8px 0 0 0; gap: 12px;">
                                        <div style="flex: 1;"><label class="form-label">Revenue Section</label><input type="text" name="settings[phone_div_rev_section]" class="form-control" value="<?php echo htmlspecialchars($site_settings['phone_div_rev_section'] ?? '+94 (037) 222 3000'); ?>" placeholder="+94 (037) 222 xxxx"></div>
                                        <div style="flex: 1;"><label class="form-label">Admin Section (Treasury)</label><input type="text" name="settings[phone_div_rev_admin]" class="form-control" value="<?php echo htmlspecialchars($site_settings['phone_div_rev_admin'] ?? '+94 (037) 222 3000'); ?>" placeholder="+94 (037) 222 xxxx"></div>
                                        <div style="flex: 1;"><label class="form-label">Budget Department</label><input type="text" name="settings[phone_div_budget]" class="form-control" value="<?php echo htmlspecialchars($site_settings['phone_div_budget'] ?? '+94 (037) 222 3000'); ?>" placeholder="+94 (037) 222 xxxx"></div>
                                    </div>
                                    <?php
                                    $admin_extra_phone_divs = [];
                                    try {
                                        $admin_extra_phone_divs = $db->query("SELECT id, title FROM treasury_divisions WHERE link NOT IN ('divisions.php#budget', 'divisions.php#revenue', 'divisions.php#accounts') ORDER BY division_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
                                    } catch (Throwable $e) {}
                                    if (!empty($admin_extra_phone_divs)): ?>
                                    <div class="form-row" style="margin: 8px 0 0 0; gap: 12px; flex-wrap: wrap;">
                                        <?php foreach ($admin_extra_phone_divs as $aepd):
                                            $pkey = 'phone_div_extra_' . (int)$aepd['id'];
                                        ?>
                                        <div style="flex: 1 1 220px;"><label class="form-label"><?php echo htmlspecialchars($aepd['title']); ?></label><input type="text" name="settings[<?php echo $pkey; ?>]" class="form-control" value="<?php echo htmlspecialchars($site_settings[$pkey] ?? '+94 (037) 222 3000'); ?>" placeholder="+94 (037) 222 xxxx"></div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="form-row" style="margin: 0; gap: 14px;">
                                    <div style="flex: 1;"><label class="form-label">Primary Official Email</label><input type="text" name="settings[contact_email]" class="form-control" value="<?php echo htmlspecialchars($site_settings['contact_email'] ?? ''); ?>"></div>
                                    <div style="flex: 1;"><label class="form-label">Secondary Email</label><input type="text" name="settings[contact_email_secondary]" class="form-control" value="<?php echo htmlspecialchars($site_settings['contact_email_secondary'] ?? ''); ?>"></div>
                                </div>
                                <div class="form-row" style="margin: 0; gap: 12px;">
                                    <div style="flex:1;"><label class="form-label">Office Address (EN)</label><input type="text" name="settings[i18n_en_addrVal]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'addrVal')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Office Address (සිංහල)</label><input type="text" name="settings[i18n_si_addrVal]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'addrVal')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Office Address (தமிழ்)</label><input type="text" name="settings[i18n_ta_addrVal]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'addrVal')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin: 0; gap: 12px;">
                                    <div style="flex:1;"><label class="form-label">Service Hours (EN)</label><input type="text" name="settings[i18n_en_hoursVal]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'hoursVal')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Service Hours (සිංහල)</label><input type="text" name="settings[i18n_si_hoursVal]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'hoursVal')); ?>"></div>
                                    <div style="flex:1;"><label class="form-label">Service Hours (தமிழ்)</label><input type="text" name="settings[i18n_ta_hoursVal]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'hoursVal')); ?>"></div>
                                </div>
                            </div>

                            <div style="display: flex; justify-content: flex-end;">
                                <button type="submit" class="btn-action-primary" style="padding: 10px 26px; font-size: 0.9rem;">
                                    <span>💾</span>
                                    <span><?php echo $admin_lang === 'si' ? 'සම්බන්ධතා සැකසුම් සුරකින්න' : ($admin_lang === 'ta' ? 'தொடர்பு அமைப்புகளை சேமிக்கவும்' : 'Save Contact Settings'); ?></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- 7. FOOTER SECTION COMPONENTS -->
                    <div id="ws-panel-footer" class="ws-subpanel <?php echo $active_ws_tab === 'footer' ? 'active' : ''; ?>">
                        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
                            <input type="hidden" name="action" value="save_site_settings">
                            <input type="hidden" name="ws_tab" value="footer">

                            <!-- Footer Brand, Slogan, Description & Copyright -->
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>🦶</span> <span>Footer Brand, Slogan, Description &amp; Copyright (EN / SI / TA)</span></div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div><label class="form-label">Footer Brand Title (EN)</label><input type="text" name="settings[i18n_en_footerBrandMain]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerBrandMain')); ?>"></div>
                                    <div><label class="form-label">Footer Brand Title (සිංහල)</label><input type="text" name="settings[i18n_si_footerBrandMain]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerBrandMain')); ?>"></div>
                                    <div><label class="form-label">Footer Brand Title (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerBrandMain]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerBrandMain')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div><label class="form-label">Footer Brand Sub (EN)</label><input type="text" name="settings[i18n_en_footerBrandSub]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerBrandSub')); ?>"></div>
                                    <div><label class="form-label">Footer Brand Sub (සිංහල)</label><input type="text" name="settings[i18n_si_footerBrandSub]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerBrandSub')); ?>"></div>
                                    <div><label class="form-label">Footer Brand Sub (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerBrandSub]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerBrandSub')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div><label class="form-label">Footer Slogan (EN)</label><input type="text" name="settings[i18n_en_footerSlogan]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerSlogan')); ?>"></div>
                                    <div><label class="form-label">Footer Slogan (සිංහල)</label><input type="text" name="settings[i18n_si_footerSlogan]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerSlogan')); ?>"></div>
                                    <div><label class="form-label">Footer Slogan (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerSlogan]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerSlogan')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div><label class="form-label">Footer Description (EN)</label><textarea name="settings[i18n_en_footerDesc]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('en', 'footerDesc')); ?></textarea></div>
                                    <div><label class="form-label">Footer Description (සිංහල)</label><textarea name="settings[i18n_si_footerDesc]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('si', 'footerDesc')); ?></textarea></div>
                                    <div><label class="form-label">Footer Description (தமிழ்)</label><textarea name="settings[i18n_ta_footerDesc]" class="form-control" rows="2"><?php echo htmlspecialchars($ws_i18n_val('ta', 'footerDesc')); ?></textarea></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div><label class="form-label">Citizen Service Text (EN)</label><input type="text" name="settings[i18n_en_footerCitizenText]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerCitizenText')); ?>"></div>
                                    <div><label class="form-label">Citizen Service Text (සිංහල)</label><input type="text" name="settings[i18n_si_footerCitizenText]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerCitizenText')); ?>"></div>
                                    <div><label class="form-label">Citizen Service Text (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerCitizenText]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerCitizenText')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin:0; gap:12px;">
                                    <div><label class="form-label">Copyright Text (EN)</label><input type="text" name="settings[i18n_en_footerCopy]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerCopy')); ?>"></div>
                                    <div><label class="form-label">Copyright Text (සිංහල)</label><input type="text" name="settings[i18n_si_footerCopy]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerCopy')); ?>"></div>
                                    <div><label class="form-label">Copyright Text (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerCopy]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerCopy')); ?>"></div>
                                </div>
                            </div>

                            <!-- Footer Address Lines -->
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>📍</span> <span>Footer Address Lines (EN / SI / TA)</span></div>
                                <div class="form-row" style="margin: 0; gap: 12px;">
                                    <div><label class="form-label">Footer Line 1 (EN)</label><input type="text" name="settings[i18n_en_footerAddr1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerAddr1')); ?>"></div>
                                    <div><label class="form-label">Footer Line 1 (සිංහල)</label><input type="text" name="settings[i18n_si_footerAddr1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerAddr1')); ?>"></div>
                                    <div><label class="form-label">Footer Line 1 (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerAddr1]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerAddr1')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin: 0; gap: 12px;">
                                    <div><label class="form-label">Footer Line 2 (EN)</label><input type="text" name="settings[i18n_en_footerAddr2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerAddr2')); ?>"></div>
                                    <div><label class="form-label">Footer Line 2 (සිංහල)</label><input type="text" name="settings[i18n_si_footerAddr2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerAddr2')); ?>"></div>
                                    <div><label class="form-label">Footer Line 2 (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerAddr2]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerAddr2')); ?>"></div>
                                </div>
                                <div class="form-row" style="margin: 0; gap: 12px;">
                                    <div><label class="form-label">Footer Line 3 (EN)</label><input type="text" name="settings[i18n_en_footerAddr3]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('en', 'footerAddr3')); ?>"></div>
                                    <div><label class="form-label">Footer Line 3 (සිංහල)</label><input type="text" name="settings[i18n_si_footerAddr3]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('si', 'footerAddr3')); ?>"></div>
                                    <div><label class="form-label">Footer Line 3 (தமிழ்)</label><input type="text" name="settings[i18n_ta_footerAddr3]" class="form-control" value="<?php echo htmlspecialchars($ws_i18n_val('ta', 'footerAddr3')); ?>"></div>
                                </div>
                            </div>

                            <!-- Footer Map & Quick Portal Links -->
                            <div class="publish-panel-box">
                                <div class="publish-panel-head"><span>🔗</span> <span>Footer Map &amp; Quick Portal Links</span></div>
                                <div class="form-row" style="margin: 0; gap: 14px;">
                                    <div><label class="form-label">Google Maps Open URL</label><input type="text" name="settings[map_open_url]" class="form-control" value="<?php echo htmlspecialchars($site_settings['map_open_url'] ?? ''); ?>"></div>
                                    <div><label class="form-label">Google Maps Embed URL</label><input type="text" name="settings[map_embed_url]" class="form-control" value="<?php echo htmlspecialchars($site_settings['map_embed_url'] ?? ''); ?>"></div>
                                </div>
                                <?php
                                $default_quick_links = [
                                    [
                                        'label_en' => 'PROVINCIAL PORTAL',
                                        'label_si' => 'පළාත් ද්වාරය',
                                        'label_ta' => 'மாகாண போர்டல்',
                                        'url'      => $site_settings['link_prov_portal'] ?? 'http://www.nw.gov.lk',
                                        'color'    => 'orange'
                                    ],
                                    [
                                        'label_en' => 'GOVERNOR OFFICE',
                                        'label_si' => 'ආණ්ඩුකාර කාර්‍යාලය',
                                        'label_ta' => 'ஆளுநர் அலுவலகம்',
                                        'url'      => $site_settings['link_gov_office'] ?? 'http://www.governor.nw.gov.lk',
                                        'color'    => 'green'
                                    ],
                                    [
                                        'label_en' => 'CHIEF MINISTER',
                                        'label_si' => 'ප්‍රධාන අමාත්‍යාංශය',
                                        'label_ta' => 'முதலமைச்சர்',
                                        'url'      => $site_settings['link_chief_min'] ?? '#',
                                        'color'    => 'yellow'
                                    ],
                                    [
                                        'label_en' => 'COUNCIL SECRETARIAT',
                                        'label_si' => 'පළාත් සභා ලේකම් කාර්‍යාලය',
                                        'label_ta' => 'சபைச் செயலகம்',
                                        'url'      => $site_settings['link_council_sec'] ?? '#',
                                        'color'    => 'blue'
                                    ],
                                    [
                                        'label_en' => 'PROVINCIAL CABINET',
                                        'label_si' => 'පළාත් අමාත්‍ය මණ්ඩලය',
                                        'label_ta' => 'மாகாண அமைச்சரவை',
                                        'url'      => $site_settings['link_prov_cab'] ?? '#',
                                        'color'    => 'teal'
                                    ],
                                    [
                                        'label_en' => 'CHIEF SECRETARY',
                                        'label_si' => 'ප්‍රධාන ලේකම් කාර්‍යාලය',
                                        'label_ta' => 'தலைமைச் செயலாளர்',
                                        'url'      => $site_settings['link_chief_sec'] ?? 'http://www.cs.nw.gov.lk',
                                        'color'    => 'purple'
                                    ]
                                ];
                                $saved_quick_links_raw = $site_settings['footer_quick_links'] ?? '';
                                $decoded_quick_links = json_decode((string)$saved_quick_links_raw, true);
                                $quick_links_json = (is_array($decoded_quick_links) && count($decoded_quick_links) > 0)
                                    ? json_encode($decoded_quick_links, JSON_UNESCAPED_UNICODE)
                                    : json_encode($default_quick_links, JSON_UNESCAPED_UNICODE);
                                ?>
                                <div style="margin-top: 14px; padding-top: 14px; border-top: 1px dashed rgba(110, 19, 32, 0.2);">
                                    <label class="form-label" style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                                        <span>🔗 Quick Portal Links (ප්‍රධාන සබැඳි - CRUD &amp; Color)</span>
                                    </label>
                                    <input type="hidden" name="settings[footer_quick_links]" id="footerQuickLinksInput" value="<?php echo htmlspecialchars($quick_links_json); ?>">
                                    <div id="footerQuickLinksList" style="display:flex; flex-direction:column; gap:10px; margin-bottom:14px;"></div>

                                    <!-- Add New Quick Link -->
                                    <div style="background:#fff; border:1px dashed rgba(110,19,32,0.3); border-radius:10px; padding:12px;">
                                        <div style="font-size:0.78rem; font-weight:700; color:#5A101B; margin-bottom:8px;">➕ Add New Quick Portal Link</div>
                                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap:8px; margin-bottom:8px;">
                                            <input type="text" id="newQuickLabelEn" class="form-control" placeholder="Name (EN) e.g. TREASURY">
                                            <input type="text" id="newQuickLabelSi" class="form-control" placeholder="නම (සිංහල)">
                                            <input type="text" id="newQuickLabelTa" class="form-control" placeholder="பெயர் (தமிழ்)">
                                            <input type="text" id="newQuickUrl" class="form-control" placeholder="https://... or #">
                                        </div>
                                        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                                            <span id="newQuickColorPreview" style="display:inline-flex; align-items:center; justify-content:center; padding:6px 14px; border-radius:6px; color:#fff; font-size:0.75rem; font-weight:700; background:linear-gradient(135deg, #EA580C, #C2410C);">Preview</span>
                                            <select id="newQuickColorPreset" class="form-control" style="width:auto; min-width:150px;" onchange="onNewQuickColorPresetChange()">
                                                <option value="orange">🟠 Orange</option>
                                                <option value="green">🟢 Green</option>
                                                <option value="yellow">🟡 Gold / Amber</option>
                                                <option value="blue">🔵 Rose-Blue</option>
                                                <option value="teal">🩵 Teal</option>
                                                <option value="purple">🟣 Purple</option>
                                                <option value="crimson">🔴 Maroon / Crimson</option>
                                                <option value="indigo">🟣 Indigo</option>
                                                <option value="custom">🎨 Custom Color...</option>
                                            </select>
                                            <input type="color" id="newQuickColorPicker" value="#9F1239" style="width:42px; height:36px; padding:2px; border:1px solid #E5C1CB; border-radius:6px; cursor:pointer; display:none;" oninput="updateNewQuickColorPreview()">
                                            <button type="button" class="btn-action-primary" onclick="addFooterQuickLink()" style="padding:8px 18px; white-space:nowrap; margin-left:auto;">➕ Add Link</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; justify-content: flex-end;">
                                <button type="submit" class="btn-action-primary" style="padding: 10px 26px; font-size: 0.9rem;">
                                    <span>💾</span>
                                    <span><?php echo $admin_lang === 'si' ? 'Footer සැකසුම් සුරකින්න' : ($admin_lang === 'ta' ? 'Footer அமைப்புகளை சேமிக்கவும்' : 'Save Footer Settings'); ?></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ======================================================================
                 TAB 7: OFFICER PROFILE & SECURITY (TWIN CARD SYSTEM DESIGN)
                 ====================================================================== -->
            <div id="view-profile" class="content-view">
                <div class="officer-page-header">
                    <h2 class="officer-main-title"><?php echo ta('profile_head_title'); ?></h2>
                    <p class="officer-main-sub"><?php echo ta('profile_head_sub'); ?></p>
                </div>

                <div class="officer-twin-cards">
                    <!-- LEFT CARD: OFFICER IDENTITY & PROFILE -->
                    <div class="officer-white-card">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">

                            <!-- Header: Avatar with Camera Badge + Officer Meta -->
                            <div class="officer-card-head">
                                <div class="officer-avatar-box">
                                    <div class="officer-avatar-frame">
                                        <?php if (!empty($current_admin['profile_image'])): ?>
                                            <img id="avatarImgPreview" src="<?php echo base_url($current_admin['profile_image'] . '?v=' . time()); ?>" alt="Profile Photo" class="officer-avatar-img">
                                            <div id="avatarPlaceholderPreview" class="officer-avatar-placeholder" style="display:none;">
                                                <?php echo strtoupper(substr($current_admin['name'], 0, 1)); ?>
                                            </div>
                                        <?php else: ?>
                                            <div id="avatarPlaceholderPreview" class="officer-avatar-placeholder">
                                                <?php echo strtoupper(substr($current_admin['name'], 0, 1)); ?>
                                            </div>
                                            <img id="avatarImgPreview" src="" alt="Profile Photo" class="officer-avatar-img" style="display:none;">
                                        <?php endif; ?>
                                    </div>
                                    <div class="officer-camera-badge" onclick="document.getElementById('profileImageInput').click();" title="Change Photo">
                                        📷
                                    </div>
                                </div>

                                <div class="officer-title-area">
                                    <h3 class="officer-name-title"><?php echo htmlspecialchars($current_admin['name']); ?></h3>
                                    <div class="officer-badge-row">
                                        <span class="officer-role-pill"><?php echo strtoupper(htmlspecialchars($current_admin['role'] ?? ta('super_admin'))); ?></span>
                                        <span class="officer-unit-text"><?php echo htmlspecialchars($current_admin['designation'] ?? ta('all_units')); ?></span>
                                    </div>
                                    <div class="officer-photo-btn-row">
                                        <label for="profileImageInput" class="btn-officer-photo">
                                            <span>📷</span> <span><?php echo ta('lbl_change_photo'); ?></span>
                                        </label>
                                        <input type="file" name="profile_image" id="profileImageInput" accept="image/png, image/jpeg, image/webp" style="display: none;" onchange="previewAvatar(this);">
                                        <?php if (!empty($current_admin['profile_image'])): ?>
                                            <label class="officer-remove-photo">
                                                <input type="checkbox" name="remove_avatar" value="1" onchange="toggleRemoveAvatar(this)">
                                                <span><?php echo ta('lbl_remove_photo'); ?></span>
                                            </label>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Fields -->
                            <div class="officer-field">
                                <label class="officer-label"><?php echo ta('lbl_full_name'); ?></label>
                                <input type="text" name="full_name" class="officer-input" value="<?php echo htmlspecialchars($current_admin['name']); ?>" required>
                            </div>

                            <div class="officer-field">
                                <label class="officer-label"><?php echo ta('lbl_username'); ?></label>
                                <input type="text" class="officer-input officer-input-disabled" value="<?php echo htmlspecialchars($current_admin['username']); ?>" disabled>
                            </div>

                            <div class="officer-field-row">
                                <div class="officer-field">
                                    <label class="officer-label"><?php echo ta('lbl_phone'); ?></label>
                                    <input type="text" name="phone" class="officer-input" placeholder="+94 37 223 1769" value="<?php echo htmlspecialchars($current_admin['phone'] ?? ''); ?>">
                                </div>
                                <div class="officer-field">
                                    <label class="officer-label"><?php echo ta('lbl_email'); ?></label>
                                    <input type="email" name="email" class="officer-input" value="<?php echo htmlspecialchars($current_admin['email']); ?>" required>
                                </div>
                            </div>

                            <button type="submit" class="btn-officer-action">
                                <span>💾</span> <span><?php echo ta('btn_save_profile'); ?></span>
                            </button>
                        </form>
                    </div>

                    <!-- RIGHT CARD: ACCOUNT SECURITY -->
                    <div class="officer-white-card">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_password">

                            <!-- Header: Title, Subtitle & 2FA Ready Badge -->
                            <div class="security-card-header">
                                <div>
                                    <h3 class="security-title"><?php echo ta('lbl_account_security'); ?></h3>
                                    <p class="security-sub">Manage your credentials & sign-in security</p>
                                </div>
                                <span class="badge-2fa-pill">2FA Ready</span>
                            </div>

                            <!-- Blue Shield Security Notice Banner -->
                            <div class="security-notice-banner">
                                <span style="font-size: 1rem; flex-shrink: 0;">🛡️</span>
                                <span><?php echo ta('lbl_security_desc'); ?></span>
                            </div>

                            <!-- Password Fields with Interactive Eye Toggles -->
                            <div class="officer-field">
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                                    <label class="officer-label" style="margin-bottom:0;"><?php echo ta('lbl_curr_pass'); ?></label>
                                    <a href="<?php echo base_url('admin/forgot_password.php?from=profile&lang=' . urlencode($admin_lang) . (!empty($current_admin['email']) ? '&email=' . urlencode($current_admin['email']) : '')); ?>" style="font-size:0.78rem; font-weight:700; color:#881337; text-decoration:none;">
                                        <?php echo $admin_lang === 'si' ? '🔑 මුරපදය අමතකද? (Email OTP)' : ($admin_lang === 'ta' ? '🔑 கடவுச்சொல் மறந்துவிட்டதா?' : '🔑 Forgot Password? (Reset via Email)'); ?>
                                    </a>
                                </div>
                                <div class="officer-pass-box">
                                    <input type="password" id="currPassInput" name="current_password" class="officer-input officer-input-pass" placeholder="Enter current password" required>
                                    <button type="button" class="btn-eye-toggle" onclick="togglePass('currPassInput', this)" title="Show/Hide Password">👁️</button>
                                </div>
                            </div>

                            <div class="officer-field">
                                <label class="officer-label"><?php echo ta('lbl_new_pass'); ?></label>
                                <div class="officer-pass-box">
                                    <input type="password" id="newPassInput" name="new_password" class="officer-input officer-input-pass" placeholder="Min. 6 characters" required>
                                    <button type="button" class="btn-eye-toggle" onclick="togglePass('newPassInput', this)" title="Show/Hide Password">👁️</button>
                                </div>
                            </div>

                            <div class="officer-field">
                                <label class="officer-label"><?php echo ta('lbl_conf_pass'); ?></label>
                                <div class="officer-pass-box">
                                    <input type="password" id="confirmPassInput" name="confirm_password" class="officer-input officer-input-pass" placeholder="Re-type new password" required>
                                    <button type="button" class="btn-eye-toggle" onclick="togglePass('confirmPassInput', this)" title="Show/Hide Password">👁️</button>
                                </div>
                            </div>

                            <button type="submit" class="btn-officer-action">
                                <span>🔑</span> <span><?php echo ta('btn_update_pass'); ?></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- MODAL: ADD NEW USER / STAFF -->
    <div id="modal-add-user" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Add Council Officer / Admin</h3>
                <button class="modal-close" onclick="closeModal('modal-add-user')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" placeholder="Officer Name" required>
                </div>
                <div class="form-row">
                    <div>
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" placeholder="e.g. officer1" required>
                    </div>
                    <div>
                        <label class="form-label">Role</label>
                        <select name="role" class="form-control">
                            <option value="staff">Staff Officer</option>
                            <option value="superadmin">Super Administrator</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Official Email *</label>
                    <input type="email" name="email" class="form-control" placeholder="officer@nw.gov.lk" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-action-primary" style="background:#E2E8F0; color:#475569;" onclick="closeModal('modal-add-user')">Cancel</button>
                    <button type="submit" class="btn-action-primary">Add Officer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: ADD NEW TREASURY DIVISION -->
    <div id="modal-add-division" class="modal-overlay">
        <div class="modal-box" style="max-width: 540px;">
            <div class="modal-header">
                <h3 class="modal-title">🏛️ Add New Treasury Division</h3>
                <button class="modal-close" onclick="closeModal('modal-add-division')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_division">
                
                <div class="form-row">
                    <div style="flex: 2;">
                        <label class="form-label">Division Name / Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Provincial Assets & Procurement" required>
                    </div>
                    <div style="flex: 1;">
                        <label class="form-label">Display Order</label>
                        <input type="number" name="division_order" class="form-control" value="<?php echo count($divisions_list) + 1; ?>" min="1">
                    </div>
                </div>

                <div class="form-group" style="margin-top: 14px;">
                    <label class="form-label">Division Icon (Emoji / Icon)</label>
                    <div style="display:flex; gap:10px; align-items:center;">
                        <input type="text" id="divIconInput" name="icon" class="form-control" value="🏛️" style="max-width:70px; text-align:center; font-size:1.3rem;">
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <?php foreach (['💰', '📊', '📑', '🔍', '🏢', '🛡️', '⚖️', '💻', '🤝', '📈'] as $preset): ?>
                                <button type="button" onclick="document.getElementById('divIconInput').value='<?php echo $preset; ?>'" style="background:#F1F5F9; border:1px solid #CBD5E1; border-radius:6px; padding:4px 8px; font-size:1.1rem; cursor:pointer;" title="Select <?php echo $preset; ?>"><?php echo $preset; ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 14px;">
                    <label class="form-label">Portal Hash Link (Optional)</label>
                    <input type="text" name="link" class="form-control" placeholder="e.g. divisions.php#procurement">
                </div>

                <div class="form-group" style="margin-top: 14px;">
                    <label class="form-label">Division Mandate & Description *</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Brief explanation of statutory duties, revenue or financial administration responsibilities..." required></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:24px;">
                    <button type="button" class="btn-action-primary" style="background:#E2E8F0; color:#475569;" onclick="closeModal('modal-add-division')">Cancel</button>
                    <button type="submit" class="btn-action-primary"><span>➕</span> <span>Create Division</span></button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: ADD / MANAGE DIRECTIVE CATEGORY (No-Scroll 2-Column Design) -->
    <div id="modal-add-category" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header" style="margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #E2E8F0;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:1.35rem;">📁</span>
                    <div>
                        <h3 class="modal-title" style="margin:0; font-size:1.15rem;">Add & Manage Directive Categories</h3>
                        <small style="color:#64748B; font-size:0.75rem;">නව ප්‍රවර්‍ග එක් කිරීම සහ කළමනාකරණය / புதிய பிரிவுகள் மேலாண்மை</small>
                    </div>
                </div>
                <button type="button" class="modal-close" onclick="closeModal('modal-add-category')">✕</button>
            </div>

            <!-- Two-Column No-Scroll Grid -->
            <div class="cat-modal-grid">
                
                <!-- LEFT COLUMN: Form to Add Category -->
                <div>
                    <form id="formAddCategory" method="POST" onsubmit="handleCategoryFormSubmit(event)">
                        <input type="hidden" name="action" value="add_category">
                        <input type="hidden" id="editCatId" name="category_id" value="">

                        <!-- Auto-Translate Live Banner -->
                        <div style="display:flex; align-items:center; justify-content:space-between; background:linear-gradient(135deg, #FFF5F6 0%, #FFE4E8 100%); border:1px solid #FECDD3; padding:6px 10px; border-radius:8px; margin-bottom:10px;">
                            <div style="display:flex; align-items:center; gap:6px;">
                                <span style="font-size:0.95rem;">✨</span>
                                <span id="catTransStatus" style="font-size:0.73rem; font-weight:600; color:#6E1320;">ඕනෑම භාෂාවකින් ටයිප් කරන්න - Auto-Translate වේ</span>
                            </div>
                            <button type="button" onclick="triggerCategoryAutoTranslate()" style="background:#881337; color:#FFFFFF; border:none; padding:3px 8px; font-size:0.70rem; font-weight:700; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:4px; transition:all 0.2s ease;" title="Translate across English, Sinhala and Tamil">
                                <span>✨ Translate</span>
                            </button>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 10px;">
                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:3px;">
                                <label class="form-label" style="font-size:0.80rem; font-weight: 700; margin-bottom: 0;">Category Name (English / Main) *</label>
                                <span style="font-size:0.68rem; color:#64748B; background:#F1F5F9; padding:1px 5px; border-radius:4px;">English</span>
                            </div>
                            <input type="text" id="newCatName" name="category_name" class="form-control" placeholder="e.g. Annual Reports, Guidelines" required oninput="onCategoryInput('en', this.value)" onblur="triggerCategoryAutoTranslate()" style="padding: 7px 10px; font-size: 0.85rem;">
                        </div>

                        <div class="form-row" style="margin-bottom: 10px; gap: 8px;">
                            <div style="flex: 1;">
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:3px;">
                                    <label class="form-label" style="font-size:0.80rem; font-weight: 700; margin-bottom: 0;">Sinhala (සිංහල)</label>
                                    <span style="font-size:0.68rem; color:#881337; font-weight:600; background:#FFE4E8; padding:1px 5px; border-radius:4px;">සිංහල</span>
                                </div>
                                <input type="text" id="newCatNameSi" name="category_name_si" class="form-control" placeholder="උදා: වාර්‍ෂික වාර්‍තා" oninput="onCategoryInput('si', this.value)" onblur="triggerCategoryAutoTranslate()" style="padding: 7px 10px; font-size: 0.85rem;">
                            </div>
                            <div style="flex: 1;">
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:3px;">
                                    <label class="form-label" style="font-size:0.80rem; font-weight: 700; margin-bottom: 0;">Tamil (தமிழ்)</label>
                                    <span style="font-size:0.68rem; color:#881337; font-weight:600; background:#FFE4E8; padding:1px 5px; border-radius:4px;">தமிழ்</span>
                                </div>
                                <input type="text" id="newCatNameTa" name="category_name_ta" class="form-control" placeholder="உதா: அறிக்கைகள்" oninput="onCategoryInput('ta', this.value)" onblur="triggerCategoryAutoTranslate()" style="padding: 7px 10px; font-size: 0.85rem;">
                            </div>
                        </div>

                        <div class="form-row" style="margin-bottom: 10px; gap: 10px; align-items: flex-end;">
                            <div style="flex: 0 0 65px;">
                                <label class="form-label" style="font-size:0.80rem; font-weight: 700; margin-bottom: 3px;">Icon</label>
                                <input type="text" id="newCatIcon" name="category_icon" class="form-control" value="📁" style="text-align:center; font-size:1.2rem; padding: 5px;">
                            </div>
                            <div style="flex: 1;">
                                <label class="form-label" style="font-size:0.80rem; font-weight: 700; margin-bottom: 3px;">Preset Emoji</label>
                                <div style="display:flex; gap:4px; flex-wrap:wrap;">
                                    <?php foreach (['📁', '📊', '📑', '📜', '📝', '⚖️', '💳', '📚', '🛡️', '💡'] as $preset): ?>
                                        <button type="button" onclick="document.getElementById('newCatIcon').value='<?php echo $preset; ?>'" style="background:#F1F5F9; border:1px solid #CBD5E1; border-radius:5px; padding:2px 6px; font-size:1rem; cursor:pointer;" title="Select <?php echo $preset; ?>"><?php echo $preset; ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label class="form-label" style="font-size:0.80rem; font-weight: 700; margin-bottom: 3px;">System Slug / Key (Auto)</label>
                            <input type="text" id="newCatKey" name="category_key" class="form-control" placeholder="e.g. annual_reports" style="background:#F8FAFC; padding: 6px 10px; font-size: 0.82rem;">
                        </div>

                        <div id="catModalError" style="display:none; color:#DC2626; font-size:0.78rem; font-weight:600; margin-bottom:10px; background:#FEF2F2; padding:6px 10px; border-radius:6px; border:1px solid #FCA5A5;"></div>

                        <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px; flex-wrap:nowrap;">
                            <button type="button" id="btnCancelEditCat" class="btn-action-primary" style="display:none; background:#FEF3C7; color:#92400E; padding: 6px 11px; font-size: 0.76rem; height: 32px; align-items:center; justify-content:center; white-space:nowrap; border-radius:999px;" onclick="resetCategoryForm()">Cancel Edit</button>
                            <button type="button" class="btn-action-primary" style="background:#E2E8F0; color:#475569; padding: 6px 12px; font-size: 0.76rem; height: 32px; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap; border-radius:999px;" onclick="closeModal('modal-add-category')">Close</button>
                            <button type="submit" id="btnSubmitCat" class="btn-action-primary" style="padding: 6px 14px; font-size: 0.76rem; height: 32px; display:inline-flex; align-items:center; justify-content:center; gap:5px; white-space:nowrap; border-radius:999px;"><span>💾</span> <span>Save Category</span></button>
                        </div>
                    </form>
                </div>

                <!-- RIGHT COLUMN: Existing Categories List & Delete Option -->
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px 14px; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #E2E8F0;">
                            <span style="font-size: 0.82rem; font-weight: 700; color: #1E293B; display: flex; align-items: center; gap: 5px;">
                                <span>📋</span> Existing Categories (පවතින ප්‍රවර්‍ග)
                            </span>
                            <span style="font-size: 0.68rem; color: #64748B;">Delete custom items</span>
                        </div>
                        <div id="modalExistingCatsList" style="max-height: 270px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px; padding-right: 2px;">
                            <span style="font-size: 0.75rem; color: #94A3B8; text-align: center; padding: 20px 0;">Loading categories...</span>
                        </div>
                    </div>
                    <div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 0.70rem; color: #94A3B8; text-align: center;">
                        🔒 Core system categories are protected.
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Bottom Right Floating Welcome Toast -->
    <div class="toast-notify" id="welcome-toast">
        <span>✅</span>
        <span><?php echo ta('toast_welcome_back'); ?></span>
    </div>

    <script>
        
        // Avatar Photo Live Preview
        function previewAvatar(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatarImgPreview');
                    const placeholder = document.getElementById('avatarPlaceholderPreview');
                    if (preview) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                        preview.style.opacity = '1';
                    }
                    if (placeholder) {
                        placeholder.style.display = 'none';
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function toggleRemoveAvatar(checkbox) {
            const preview = document.getElementById('avatarImgPreview');
            const placeholder = document.getElementById('avatarPlaceholderPreview');
            if (checkbox.checked) {
                if (preview) preview.style.opacity = '0.3';
            } else {
                if (preview) preview.style.opacity = '1';
            }
        }

        // Tab Switcher
        function switchTab(viewId, btnElem) {
            document.querySelectorAll('.content-view').forEach(v => v.classList.remove('active'));
            const targetView = document.getElementById(viewId);
            if (targetView) {
                targetView.classList.add('active');
            }

            if (btnElem) {
                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                btnElem.classList.add('active');
            } else {
                const navBtn = document.querySelector(`.nav-btn[onclick*="${viewId}"]`);
                if (navBtn) {
                    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                    navBtn.classList.add('active');
                }
            }

            if (viewId === 'view-public-downloads') {
                const badge = document.getElementById('pubDlNavBadge');
                if (badge) badge.remove();
                fetch('?mark_pub_dl_seen=1', { cache: 'no-store' }).catch(() => {});
            }

            if (history.replaceState) {
                history.replaceState(null, null, '#' + viewId);
            }
        }

        // Website Settings Sub-Navigation Switcher
        function switchWsTab(tabKey, btnEl) {
            document.querySelectorAll('.ws-subnav-btn').forEach(b => b.classList.remove('active'));
            if (btnEl) {
                btnEl.classList.add('active');
            } else {
                const matchBtn = document.querySelector(`.ws-subnav-btn[data-ws-tab="${tabKey}"]`);
                if (matchBtn) matchBtn.classList.add('active');
            }
            document.querySelectorAll('.ws-subpanel').forEach(p => p.classList.remove('active'));
            const panel = document.getElementById('ws-panel-' + tabKey);
            if (panel) panel.classList.add('active');
        }

        // Language Dropdown
        function toggleLangMenu() {
            const fontMenu = document.getElementById('admin-font-menu');
            if (fontMenu) fontMenu.classList.remove('show');
            const menu = document.getElementById('lang-menu');
            if (menu) menu.classList.toggle('show');
        }

        // Admin Font Size Selector (Small / Medium / Large)
        const ADMIN_DEFAULT_FONT_PX = 16;
        const ADMIN_FONT_PRESETS = [14, 16, 18];

        function applyAdminFontSize(px, persist) {
            let size = parseInt(px, 10);
            if (!ADMIN_FONT_PRESETS.includes(size)) size = ADMIN_DEFAULT_FONT_PX;
            // Tamil glyphs appear visually wider/larger than EN/SI, so scale Tamil presets slightly down
            const isTamil = (document.documentElement.lang || '').toLowerCase() === 'ta';
            const effectiveSize = isTamil
                ? (size === 16 ? 14.5 : (size === 14 ? 13 : 16.5))
                : size;
            document.documentElement.style.fontSize = effectiveSize + 'px';

            const badge = document.getElementById('admin-font-badge');
            if (badge) {
                badge.textContent = Math.round((size / ADMIN_DEFAULT_FONT_PX) * 100) + '%';
            }
            document.querySelectorAll('.admin-font-opt').forEach(btn => {
                const bSize = parseInt(btn.getAttribute('data-size'), 10);
                btn.classList.toggle('active', bSize === size);
            });
            if (persist) {
                try { localStorage.setItem('nwp_admin_font_size', String(size)); } catch (e) {}
            }
        }

        function toggleAdminFontMenu(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            const langMenu = document.getElementById('lang-menu');
            if (langMenu) langMenu.classList.remove('show');
            const fontMenu = document.getElementById('admin-font-menu');
            if (fontMenu) fontMenu.classList.toggle('show');
        }

        function setAdminFontSize(px, event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            applyAdminFontSize(px, true);
        }

        (function initAdminFontSize() {
            let saved = ADMIN_DEFAULT_FONT_PX;
            try {
                const v = parseInt(localStorage.getItem('nwp_admin_font_size'), 10);
                if (ADMIN_FONT_PRESETS.includes(v)) saved = v;
            } catch (e) {}
            applyAdminFontSize(saved, false);
        })();

        document.addEventListener('click', function(e) {
            const fontWrap = document.getElementById('admin-font-wrap');
            const fontMenu = document.getElementById('admin-font-menu');
            if (fontMenu && fontWrap && !fontWrap.contains(e.target)) {
                fontMenu.classList.remove('show');
            }
            const langWrap = document.querySelector('.lang-pill-wrap:not(#admin-font-wrap)');
            const langMenu = document.getElementById('lang-menu');
            if (langMenu && langWrap && !langWrap.contains(e.target)) {
                langMenu.classList.remove('show');
            }
        });

        function setLang(lang) {
            localStorage.setItem('admin_lang', lang);
            document.cookie = "admin_lang=" + lang + ";path=/;max-age=" + (30 * 86400);
            
            // Maintain current active tab
            const activeView = document.querySelector('.content-view.active');
            const tabId = activeView ? activeView.id : 'view-overview';
            
            const url = new URL(window.location.href);
            url.searchParams.set('lang', lang);
            url.hash = '#' + tabId;
            window.location.href = url.toString();
        }

        // Real-Time Website Analytics Polling (every 5 seconds)
        (function initLiveAnalyticsPolling() {
            const setNum = (id, val) => {
                const el = document.getElementById(id);
                if (!el) return;
                el.textContent = Number(val || 0).toLocaleString();
            };
            const pollLiveAnalytics = () => {
                if (document.hidden) return;
                fetch('api_analytics.php', { cache: 'no-store' })
                    .then(r => r.ok ? r.json() : null)
                    .then(res => {
                        if (!res || !res.success || !res.data) return;
                        const d = res.data;
                        setNum('rt-views-total', d.views?.total);
                        setNum('rt-views-today', d.views?.today);
                        setNum('rt-usage-active', d.usage?.active_now);
                        setNum('rt-usage-unique', d.usage?.unique_today);
                        setNum('rt-dl-total', d.downloads?.total);
                        setNum('rt-dl-today', d.downloads?.today);
                        setNum('rt-top-page-views', d.engagement?.top_page_views);
                        setNum('rt-today-events', d.engagement?.today_events);
                        const pageEl = document.getElementById('rt-top-page-name');
                        if (pageEl && d.engagement?.top_page) {
                            pageEl.textContent = String(d.engagement.top_page).toUpperCase();
                        }
                        const tsEl = document.getElementById('rt-updated-at');
                        if (tsEl && d.updated_at) {
                            tsEl.textContent = d.updated_at;
                        }
                    })
                    .catch(() => {});
            };
            setInterval(pollLiveAnalytics, 5000);
        })();

        function filterPublicDownloadsTable() {
            const term = (document.getElementById('pubDlSearch')?.value || '').trim().toLowerCase();
            const dateVal = (document.getElementById('pubDlDateFilter')?.value || '').trim();
            document.querySelectorAll('#publicDownloadsTable tbody tr.pub-dl-row').forEach(tr => {
                const rowDate = (tr.getAttribute('data-date') || '').trim();
                const matchesTerm = (term === '' || tr.textContent.toLowerCase().includes(term));
                const matchesDate = (dateVal === '' || rowDate === dateVal);
                tr.style.display = (matchesTerm && matchesDate) ? '' : 'none';
            });
        }

        function resetPublicDownloadsFilter() {
            const s = document.getElementById('pubDlSearch');
            const d = document.getElementById('pubDlDateFilter');
            if (s) s.value = '';
            if (d) d.value = '';
            filterPublicDownloadsTable();
        }

        // Custom Social Media Platforms Builder (Auto-Icon Detection)
        function detectSocialIconBadge(name, url) {
            const s = ((name || '') + ' ' + (url || '')).toLowerCase();
            if (s.includes('tiktok')) return '🎵';
            if (s.includes('telegram') || s.includes('t.me')) return '✈️';
            if (s.includes('threads')) return '🧵';
            if (s.includes('viber')) return '🟣';
            if (s.includes('pinterest')) return '📌';
            if (s.includes('github')) return '💻';
            if (s.includes('discord')) return '💬';
            if (s.includes('reddit')) return '👽';
            if (s.includes('snapchat')) return '👻';
            if (s.includes('whatsapp') || s.includes('wa.me')) return '💬';
            if (s.includes('facebook') || s.includes('fb.com')) return '📘';
            if (s.includes('instagram')) return '📷';
            if (s.includes('youtube') || s.includes('youtu.be')) return '▶️';
            if (s.includes('linkedin')) return '💼';
            if (s.includes('twitter') || s.includes('x.com')) return '𝕏';
            return '🌐';
        }

        function getCustomSocialLinks() {
            const inp = document.getElementById('customSocialLinksInput');
            if (!inp) return [];
            try {
                const arr = JSON.parse(inp.value || '[]');
                return Array.isArray(arr) ? arr : [];
            } catch (e) { return []; }
        }

        function saveCustomSocialLinksToInput(arr) {
            const inp = document.getElementById('customSocialLinksInput');
            if (inp) inp.value = JSON.stringify(arr);
        }

        function updateNewSocialIconPreview() {
            const name = document.getElementById('newSocialName')?.value || '';
            const url = document.getElementById('newSocialUrl')?.value || '';
            const prev = document.getElementById('newSocialIconPreview');
            if (prev) prev.textContent = detectSocialIconBadge(name, url);
        }

        function renderCustomSocialList() {
            const listEl = document.getElementById('customSocialLinksList');
            if (!listEl) return;
            const items = getCustomSocialLinks();
            if (!items.length) {
                listEl.innerHTML = '';
                return;
            }
            listEl.innerHTML = items.map((it, idx) => {
                const icon = detectSocialIconBadge(it.name, it.url);
                const safeName = String(it.name || '').replace(/"/g, '&quot;');
                const safeUrl = String(it.url || '').replace(/"/g, '&quot;');
                return `
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; background:#FFFFFF; padding:7px 10px; border-radius:9px; border:1px solid #FECDD3;">
                        <span style="width:30px; height:30px; border-radius:7px; background:#FFF1F2; display:inline-flex; align-items:center; justify-content:center; font-size:0.95rem; flex-shrink:0;">${icon}</span>
                        <input type="text" class="form-control" value="${safeName}" onchange="updateCustomSocialPlatform(${idx}, 'name', this.value)" style="flex:1; min-width:130px; padding:6px 10px; font-size:0.82rem;">
                        <input type="url" class="form-control" value="${safeUrl}" onchange="updateCustomSocialPlatform(${idx}, 'url', this.value)" style="flex:1.7; min-width:200px; padding:6px 10px; font-size:0.82rem;">
                        <button type="button" onclick="removeCustomSocialPlatform(${idx})" class="btn-tbl-action btn-tbl-delete" style="padding:5px 10px;">🗑️</button>
                    </div>
                `;
            }).join('');
        }

        function addCustomSocialPlatform() {
            const nameEl = document.getElementById('newSocialName');
            const urlEl = document.getElementById('newSocialUrl');
            const name = (nameEl?.value || '').trim();
            const url = (urlEl?.value || '').trim();
            if (!name || !url) {
                alert('Please enter both Platform Name and URL.');
                return;
            }
            const items = getCustomSocialLinks();
            items.push({ name, url });
            saveCustomSocialLinksToInput(items);
            renderCustomSocialList();
            if (nameEl) nameEl.value = '';
            if (urlEl) urlEl.value = '';
            updateNewSocialIconPreview();
        }

        function updateCustomSocialPlatform(idx, field, val) {
            const items = getCustomSocialLinks();
            if (!items[idx]) return;
            items[idx][field] = (val || '').trim();
            saveCustomSocialLinksToInput(items);
            renderCustomSocialList();
        }

        function removeCustomSocialPlatform(idx) {
            const items = getCustomSocialLinks();
            items.splice(idx, 1);
            saveCustomSocialLinksToInput(items);
            renderCustomSocialList();
        }

        function clearSocialField(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.value = '';
            el.style.borderColor = '#ef4444';
            setTimeout(() => { el.style.borderColor = ''; }, 900);
        }

        document.addEventListener('DOMContentLoaded', renderCustomSocialList);

        // Footer Quick Portal Links CRUD Builder
        const QUICK_LINK_PRESETS = {
            orange:  'linear-gradient(135deg, #EA580C, #C2410C)',
            green:   'linear-gradient(135deg, #16A34A, #15803D)',
            yellow:  'linear-gradient(135deg, #CA8A04, #A16207)',
            blue:    'linear-gradient(135deg, #9F1239, #1D4ED8)',
            teal:    'linear-gradient(135deg, #0D9488, #0F766E)',
            purple:  'linear-gradient(135deg, #9333EA, #7E22CE)',
            crimson: 'linear-gradient(135deg, #9F1239, #6B0F1A)',
            indigo:  'linear-gradient(135deg, #4F46E5, #3730A3)'
        };

        function escapeHtmlAttr(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function getQuickLinkBg(color) {
            if (!color) return QUICK_LINK_PRESETS.orange;
            if (QUICK_LINK_PRESETS[color]) return QUICK_LINK_PRESETS[color];
            if (/^#[0-9A-Fa-f]{3,8}$/.test(color)) return `linear-gradient(135deg, ${color}, ${color}dd)`;
            return QUICK_LINK_PRESETS.orange;
        }

        function getFooterQuickLinks() {
            const inp = document.getElementById('footerQuickLinksInput');
            if (!inp || !inp.value) return [];
            try {
                const arr = JSON.parse(inp.value);
                return Array.isArray(arr) ? arr : [];
            } catch (e) { return []; }
        }

        function saveFooterQuickLinksToInput(items) {
            const inp = document.getElementById('footerQuickLinksInput');
            if (inp) inp.value = JSON.stringify(items);
        }

        function onNewQuickColorPresetChange() {
            const preset = document.getElementById('newQuickColorPreset')?.value || 'orange';
            const picker = document.getElementById('newQuickColorPicker');
            if (picker) picker.style.display = (preset === 'custom') ? 'inline-block' : 'none';
            updateNewQuickColorPreview();
        }

        function updateNewQuickColorPreview() {
            const preset = document.getElementById('newQuickColorPreset')?.value || 'orange';
            const picker = document.getElementById('newQuickColorPicker')?.value || '#9F1239';
            const colorVal = (preset === 'custom') ? picker : preset;
            const prev = document.getElementById('newQuickColorPreview');
            if (prev) prev.style.background = getQuickLinkBg(colorVal);
        }

        function renderFooterQuickLinks() {
            const list = document.getElementById('footerQuickLinksList');
            if (!list) return;
            const items = getFooterQuickLinks();
            if (items.length === 0) {
                list.innerHTML = '<div style="font-size:0.8rem; color:#64748b; padding:6px 0;">No quick portal links added yet.</div>';
                return;
            }
            const presetOptions = [
                ['orange', '🟠 Orange'],
                ['green', '🟢 Green'],
                ['yellow', '🟡 Gold / Amber'],
                ['blue', '🔵 Rose-Blue'],
                ['teal', '🩵 Teal'],
                ['purple', '🟣 Purple'],
                ['crimson', '🔴 Maroon / Crimson'],
                ['indigo', '🟣 Indigo']
            ];
            list.innerHTML = items.map((item, idx) => {
                const col = item.color || 'orange';
                const isCustom = !QUICK_LINK_PRESETS[col];
                const hexVal = isCustom && /^#[0-9A-Fa-f]{6}$/.test(col) ? col : '#9F1239';
                const optsHtml = presetOptions.map(([k, lbl]) => `<option value="${k}" ${col === k ? 'selected' : ''}>${lbl}</option>`).join('')
                    + `<option value="custom" ${isCustom ? 'selected' : ''}>🎨 Custom</option>`;
                return `
                <div style="background:#FFF8F9; border:1px solid #F3D5DE; border-radius:10px; padding:10px;">
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap:8px; margin-bottom:8px;">
                        <input type="text" class="form-control" value="${escapeHtmlAttr(item.label_en || '')}" placeholder="Name (EN)" onchange="updateFooterQuickLink(${idx}, 'label_en', this.value)">
                        <input type="text" class="form-control" value="${escapeHtmlAttr(item.label_si || '')}" placeholder="නම (සිංහල)" onchange="updateFooterQuickLink(${idx}, 'label_si', this.value)">
                        <input type="text" class="form-control" value="${escapeHtmlAttr(item.label_ta || '')}" placeholder="பெயர் (தமிழ்)" onchange="updateFooterQuickLink(${idx}, 'label_ta', this.value)">
                        <input type="text" class="form-control" value="${escapeHtmlAttr(item.url || '')}" placeholder="https://..." onchange="updateFooterQuickLink(${idx}, 'url', this.value)">
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                        <span style="display:inline-flex; align-items:center; justify-content:center; padding:5px 12px; border-radius:6px; color:#fff; font-size:0.75rem; font-weight:700; background:${getQuickLinkBg(col)};">
                            ${escapeHtmlAttr(item.label_si || item.label_en || 'Link')}
                        </span>
                        <select class="form-control" style="width:auto; min-width:145px;" onchange="onEditQuickColorPreset(${idx}, this.value)">
                            ${optsHtml}
                        </select>
                        <input type="color" value="${hexVal}" style="width:40px; height:34px; padding:2px; border:1px solid #E5C1CB; border-radius:6px; cursor:pointer; display:${isCustom ? 'inline-block' : 'none'};" onchange="updateFooterQuickLink(${idx}, 'color', this.value)">
                        <button type="button" onclick="removeFooterQuickLink(${idx})" style="margin-left:auto; background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:6px 12px; cursor:pointer; font-weight:700; font-size:0.78rem;">🗑️ Delete</button>
                    </div>
                </div>`;
            }).join('');
        }

        function onEditQuickColorPreset(idx, val) {
            if (val === 'custom') {
                updateFooterQuickLink(idx, 'color', '#9F1239');
            } else {
                updateFooterQuickLink(idx, 'color', val);
            }
        }

        function addFooterQuickLink() {
            const enEl = document.getElementById('newQuickLabelEn');
            const siEl = document.getElementById('newQuickLabelSi');
            const taEl = document.getElementById('newQuickLabelTa');
            const urlEl = document.getElementById('newQuickUrl');
            const preset = document.getElementById('newQuickColorPreset')?.value || 'orange';
            const picker = document.getElementById('newQuickColorPicker')?.value || '#9F1239';
            const label_en = (enEl?.value || '').trim();
            const label_si = (siEl?.value || '').trim();
            const label_ta = (taEl?.value || '').trim();
            const url = (urlEl?.value || '').trim() || '#';
            if (!label_en && !label_si && !label_ta) {
                alert('Please enter at least one link name (EN, SI, or TA).');
                return;
            }
            const color = (preset === 'custom') ? picker : preset;
            const items = getFooterQuickLinks();
            items.push({
                label_en: label_en || label_si || label_ta,
                label_si: label_si || label_en || label_ta,
                label_ta: label_ta || label_en || label_si,
                url,
                color
            });
            saveFooterQuickLinksToInput(items);
            renderFooterQuickLinks();
            if (enEl) enEl.value = '';
            if (siEl) siEl.value = '';
            if (taEl) taEl.value = '';
            if (urlEl) urlEl.value = '';
        }

        function updateFooterQuickLink(idx, field, val) {
            const items = getFooterQuickLinks();
            if (!items[idx]) return;
            items[idx][field] = (val || '').trim();
            saveFooterQuickLinksToInput(items);
            renderFooterQuickLinks();
        }

        function removeFooterQuickLink(idx) {
            const items = getFooterQuickLinks();
            items.splice(idx, 1);
            saveFooterQuickLinksToInput(items);
            renderFooterQuickLinks();
        }

        document.addEventListener('DOMContentLoaded', renderFooterQuickLinks);

        // Divisions Page Details & Sub-Divisions CRUD Editor
        let openDivEditorIdx = 0;

        function getDivisionsDetailData() {
            const inp = document.getElementById('divisionsDetailContentInput');
            if (!inp || !inp.value) return [];
            try {
                const arr = JSON.parse(inp.value);
                return Array.isArray(arr) ? arr : [];
            } catch (e) { return []; }
        }

        function saveDivisionsDetailData(arr) {
            const inp = document.getElementById('divisionsDetailContentInput');
            if (inp) inp.value = JSON.stringify(arr);
        }

        function renderDivisionsDetailEditor() {
            const wrap = document.getElementById('divisionsDetailEditorList');
            if (!wrap) return;
            const data = getDivisionsDetailData();
            if (data.length === 0) {
                wrap.innerHTML = '<div style="font-size:0.82rem; color:#64748b;">No department details configured. Click "+ Add Department" to create one.</div>';
                return;
            }
            wrap.innerHTML = data.map((dept, dIdx) => {
                const isOpen = (openDivEditorIdx === dIdx);
                const titleEn = dept.title?.en || '';
                const titleSi = dept.title?.si || '';
                const titleTa = dept.title?.ta || '';
                const subEn = dept.sub?.en || '';
                const subSi = dept.sub?.si || '';
                const subTa = dept.sub?.ta || '';
                const introEn = dept.intro?.en || '';
                const introSi = dept.intro?.si || '';
                const introTa = dept.intro?.ta || '';
                const items = Array.isArray(dept.items) ? dept.items : [];
                const subs = Array.isArray(dept.sub_divisions) ? dept.sub_divisions : [];

                const itemsHtml = items.map((it, iIdx) => `
                    <div style="display:grid; grid-template-columns: 1fr 1fr 1fr auto; gap:6px; align-items:center; background:#fff; padding:6px 8px; border-radius:8px; border:1px solid #F3D5DE;">
                        <input type="text" class="form-control" placeholder="Bullet (EN)" value="${escapeHtmlAttr(it.en || '')}" onchange="updateDivDirectItem(${dIdx}, ${iIdx}, 'en', this.value)">
                        <input type="text" class="form-control" placeholder="කරුණ (සිංහල)" value="${escapeHtmlAttr(it.si || '')}" onchange="updateDivDirectItem(${dIdx}, ${iIdx}, 'si', this.value)">
                        <input type="text" class="form-control" placeholder="விவரம் (தமிழ்)" value="${escapeHtmlAttr(it.ta || '')}" onchange="updateDivDirectItem(${dIdx}, ${iIdx}, 'ta', this.value)">
                        <button type="button" onclick="removeDivDirectItem(${dIdx}, ${iIdx})" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:6px; padding:6px 9px; cursor:pointer; font-weight:700;">🗑️</button>
                    </div>
                `).join('');

                const subsHtml = subs.map((sd, sIdx) => {
                    const sdItems = Array.isArray(sd.items) ? sd.items : [];
                    const sdItemsHtml = sdItems.map((sit, siIdx) => `
                        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr auto; gap:6px; align-items:center; background:#fff; padding:6px 8px; border-radius:8px; border:1px solid #E2E8F0;">
                            <input type="text" class="form-control" placeholder="Bullet (EN)" value="${escapeHtmlAttr(sit.en || '')}" onchange="updateSubDivItem(${dIdx}, ${sIdx}, ${siIdx}, 'en', this.value)">
                            <input type="text" class="form-control" placeholder="කරුණ (සිංහල)" value="${escapeHtmlAttr(sit.si || '')}" onchange="updateSubDivItem(${dIdx}, ${sIdx}, ${siIdx}, 'si', this.value)">
                            <input type="text" class="form-control" placeholder="விவரம் (தமிழ்)" value="${escapeHtmlAttr(sit.ta || '')}" onchange="updateSubDivItem(${dIdx}, ${sIdx}, ${siIdx}, 'ta', this.value)">
                            <button type="button" onclick="removeSubDivItem(${dIdx}, ${sIdx}, ${siIdx})" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:6px; padding:6px 9px; cursor:pointer; font-weight:700;">🗑️</button>
                        </div>
                    `).join('');

                    return `
                    <div style="background:#FFF8F9; border:1px solid #E5C1CB; border-radius:10px; padding:10px; display:flex; flex-direction:column; gap:8px;">
                        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                            <input type="text" class="form-control" style="width:65px; text-align:center;" value="${escapeHtmlAttr(sd.icon || '📌')}" placeholder="Icon" onchange="updateSubDivField(${dIdx}, ${sIdx}, 'icon', this.value)">
                            <input type="text" class="form-control" style="flex:1; min-width:150px;" value="${escapeHtmlAttr(sd.title?.en || '')}" placeholder="Sub-Division Title (EN)" onchange="updateSubDivTitle(${dIdx}, ${sIdx}, 'en', this.value)">
                            <input type="text" class="form-control" style="flex:1; min-width:150px;" value="${escapeHtmlAttr(sd.title?.si || '')}" placeholder="උප-අංශ නම (සිංහල)" onchange="updateSubDivTitle(${dIdx}, ${sIdx}, 'si', this.value)">
                            <input type="text" class="form-control" style="flex:1; min-width:150px;" value="${escapeHtmlAttr(sd.title?.ta || '')}" placeholder="துணைப் பிரிவு (தமிழ்)" onchange="updateSubDivTitle(${dIdx}, ${sIdx}, 'ta', this.value)">
                            <button type="button" onclick="removeSubDivision(${dIdx}, ${sIdx})" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:6px 10px; cursor:pointer; font-weight:700; font-size:0.76rem;">🗑️ Remove Sub-Division</button>
                        </div>
                        <div style="display:flex; flex-direction:column; gap:6px; padding-left:10px; border-left:3px solid #881337;">
                            ${sdItemsHtml || '<div style="font-size:0.76rem; color:#64748b;">No bullet items yet.</div>'}
                            <div>
                                <button type="button" onclick="addSubDivItem(${dIdx}, ${sIdx})" style="background:#F3D5DE; color:#4E0D17; border:none; border-radius:6px; padding:5px 12px; cursor:pointer; font-weight:700; font-size:0.76rem;">➕ Add Bullet Point</button>
                            </div>
                        </div>
                    </div>`;
                }).join('');

                return `
                <div style="border:1.5px solid #E5C1CB; border-radius:12px; background:#fff; overflow:hidden;">
                    <div onclick="toggleDivEditor(${dIdx})" style="display:flex; align-items:center; justify-content:space-between; padding:11px 14px; background:#FFF5F6; cursor:pointer; gap:10px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span style="background:#5A101B; color:#fff; font-weight:800; font-size:0.78rem; padding:4px 9px; border-radius:6px;">${escapeHtmlAttr(dept.badge || String(dIdx + 1).padStart(2, '0'))}</span>
                            <span style="font-size:1rem;">${escapeHtmlAttr(dept.tab_icon || '🏛️')}</span>
                            <div>
                                <div style="font-weight:800; color:#4E0D17; font-size:0.9rem;">${escapeHtmlAttr(titleSi || titleEn || 'Department')}</div>
                                <div style="font-size:0.74rem; color:#64748B;">${escapeHtmlAttr(titleEn)} • ${subs.length} Sub-Divisions • ${items.length} Direct Items</div>
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;" onclick="event.stopPropagation();">
                            <button type="button" onclick="toggleDivEditor(${dIdx})" style="background:#fff; color:#4E0D17; border:1px solid #E5C1CB; border-radius:7px; padding:5px 11px; cursor:pointer; font-weight:700; font-size:0.76rem;">${isOpen ? '▲ Collapse' : '✏️ Edit'}</button>
                            <button type="button" onclick="removeDivisionDetailBlock(${dIdx})" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:7px; padding:5px 10px; cursor:pointer; font-weight:700; font-size:0.76rem;">🗑️</button>
                        </div>
                    </div>
                    <div style="display:${isOpen ? 'flex' : 'none'}; flex-direction:column; gap:12px; padding:14px;">
                        <div style="display:grid; grid-template-columns: 80px 80px 140px 1fr 1fr 1fr; gap:8px;">
                            <div><label class="form-label">Badge</label><input type="text" class="form-control" value="${escapeHtmlAttr(dept.badge || '')}" onchange="updateDivField(${dIdx}, 'badge', this.value)"></div>
                            <div><label class="form-label">Icon</label><input type="text" class="form-control" value="${escapeHtmlAttr(dept.tab_icon || '🏛️')}" onchange="updateDivField(${dIdx}, 'tab_icon', this.value)"></div>
                            <div><label class="form-label">ID Slug</label><input type="text" class="form-control" value="${escapeHtmlAttr(dept.id || '')}" onchange="updateDivField(${dIdx}, 'id', this.value)"></div>
                            <div><label class="form-label">Tab Name (EN)</label><input type="text" class="form-control" value="${escapeHtmlAttr(dept.tab_label?.en || '')}" onchange="updateDivNested(${dIdx}, 'tab_label', 'en', this.value)"></div>
                            <div><label class="form-label">Tab Name (SI)</label><input type="text" class="form-control" value="${escapeHtmlAttr(dept.tab_label?.si || '')}" onchange="updateDivNested(${dIdx}, 'tab_label', 'si', this.value)"></div>
                            <div><label class="form-label">Tab Name (TA)</label><input type="text" class="form-control" value="${escapeHtmlAttr(dept.tab_label?.ta || '')}" onchange="updateDivNested(${dIdx}, 'tab_label', 'ta', this.value)"></div>
                        </div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:8px;">
                            <div><label class="form-label">Department Heading (EN)</label><input type="text" class="form-control" value="${escapeHtmlAttr(titleEn)}" onchange="updateDivNested(${dIdx}, 'title', 'en', this.value)"></div>
                            <div><label class="form-label">Department Heading (සිංහල)</label><input type="text" class="form-control" value="${escapeHtmlAttr(titleSi)}" onchange="updateDivNested(${dIdx}, 'title', 'si', this.value)"></div>
                            <div><label class="form-label">Department Heading (தமிழ்)</label><input type="text" class="form-control" value="${escapeHtmlAttr(titleTa)}" onchange="updateDivNested(${dIdx}, 'title', 'ta', this.value)"></div>
                        </div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:8px;">
                            <div><label class="form-label">Subtitle (EN)</label><input type="text" class="form-control" value="${escapeHtmlAttr(subEn)}" onchange="updateDivNested(${dIdx}, 'sub', 'en', this.value)"></div>
                            <div><label class="form-label">Subtitle (සිංහල)</label><input type="text" class="form-control" value="${escapeHtmlAttr(subSi)}" onchange="updateDivNested(${dIdx}, 'sub', 'si', this.value)"></div>
                            <div><label class="form-label">Subtitle (தமிழ்)</label><input type="text" class="form-control" value="${escapeHtmlAttr(subTa)}" onchange="updateDivNested(${dIdx}, 'sub', 'ta', this.value)"></div>
                        </div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:8px;">
                            <div><label class="form-label">Intro Description (EN)</label><input type="text" class="form-control" value="${escapeHtmlAttr(introEn)}" onchange="updateDivNested(${dIdx}, 'intro', 'en', this.value)"></div>
                            <div><label class="form-label">Intro Description (සිංහල)</label><input type="text" class="form-control" value="${escapeHtmlAttr(introSi)}" onchange="updateDivNested(${dIdx}, 'intro', 'si', this.value)"></div>
                            <div><label class="form-label">Intro Description (தமிழ்)</label><input type="text" class="form-control" value="${escapeHtmlAttr(introTa)}" onchange="updateDivNested(${dIdx}, 'intro', 'ta', this.value)"></div>
                        </div>

                        <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:10px; padding:10px; display:flex; flex-direction:column; gap:6px;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <span style="font-size:0.78rem; font-weight:800; color:#4E0D17;">📋 Direct Bullet Points (${items.length})</span>
                                <button type="button" onclick="addDivDirectItem(${dIdx})" style="background:#F3D5DE; color:#4E0D17; border:none; border-radius:6px; padding:4px 10px; cursor:pointer; font-weight:700; font-size:0.75rem;">➕ Add Bullet</button>
                            </div>
                            ${itemsHtml || '<div style="font-size:0.75rem; color:#64748b;">No direct bullet points (uses Sub-Divisions below or add one).</div>'}
                        </div>

                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <span style="font-size:0.8rem; font-weight:800; color:#4E0D17;">🏢 Sub-Divisions (${subs.length})</span>
                                <button type="button" onclick="addSubDivision(${dIdx})" style="background:#5A101B; color:#fff; border:none; border-radius:6px; padding:5px 12px; cursor:pointer; font-weight:700; font-size:0.76rem;">➕ Add Sub-Division</button>
                            </div>
                            ${subsHtml || '<div style="font-size:0.75rem; color:#64748b;">No sub-divisions added for this department.</div>'}
                        </div>
                    </div>
                </div>`;
            }).join('');
        }

        function toggleDivEditor(dIdx) {
            openDivEditorIdx = (openDivEditorIdx === dIdx) ? -1 : dIdx;
            renderDivisionsDetailEditor();
        }
        function updateDivField(dIdx, field, val) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]) return;
            data[dIdx][field] = (val || '').trim();
            saveDivisionsDetailData(data);
        }
        function updateDivNested(dIdx, key, lang, val) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]) return;
            if (!data[dIdx][key] || typeof data[dIdx][key] !== 'object') data[dIdx][key] = {};
            data[dIdx][key][lang] = (val || '').trim();
            saveDivisionsDetailData(data);
        }
        function addDivDirectItem(dIdx) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]) return;
            if (!Array.isArray(data[dIdx].items)) data[dIdx].items = [];
            data[dIdx].items.push({ en: '', si: '', ta: '' });
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }
        function updateDivDirectItem(dIdx, iIdx, lang, val) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.items?.[iIdx]) return;
            data[dIdx].items[iIdx][lang] = (val || '').trim();
            saveDivisionsDetailData(data);
        }
        function removeDivDirectItem(dIdx, iIdx) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.items) return;
            data[dIdx].items.splice(iIdx, 1);
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }
        function addSubDivision(dIdx) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]) return;
            if (!Array.isArray(data[dIdx].sub_divisions)) data[dIdx].sub_divisions = [];
            data[dIdx].sub_divisions.push({
                id: 'sub-' + Date.now(),
                icon: '📌',
                is_license: false,
                title: { en: 'New Sub-Division', si: 'නව උප-අංශය', ta: 'புதிய துணைப் பிரிவு' },
                items: [{ en: '', si: '', ta: '' }]
            });
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }
        function removeSubDivision(dIdx, sIdx) {
            if (!confirm('Remove this sub-division?')) return;
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.sub_divisions) return;
            data[dIdx].sub_divisions.splice(sIdx, 1);
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }
        function updateSubDivField(dIdx, sIdx, field, val) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.sub_divisions?.[sIdx]) return;
            data[dIdx].sub_divisions[sIdx][field] = (val || '').trim();
            saveDivisionsDetailData(data);
        }
        function updateSubDivTitle(dIdx, sIdx, lang, val) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.sub_divisions?.[sIdx]) return;
            if (!data[dIdx].sub_divisions[sIdx].title) data[dIdx].sub_divisions[sIdx].title = {};
            data[dIdx].sub_divisions[sIdx].title[lang] = (val || '').trim();
            saveDivisionsDetailData(data);
        }
        function addSubDivItem(dIdx, sIdx) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.sub_divisions?.[sIdx]) return;
            if (!Array.isArray(data[dIdx].sub_divisions[sIdx].items)) data[dIdx].sub_divisions[sIdx].items = [];
            data[dIdx].sub_divisions[sIdx].items.push({ en: '', si: '', ta: '' });
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }
        function updateSubDivItem(dIdx, sIdx, siIdx, lang, val) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.sub_divisions?.[sIdx]?.items?.[siIdx]) return;
            data[dIdx].sub_divisions[sIdx].items[siIdx][lang] = (val || '').trim();
            saveDivisionsDetailData(data);
        }
        function removeSubDivItem(dIdx, sIdx, siIdx) {
            const data = getDivisionsDetailData();
            if (!data[dIdx]?.sub_divisions?.[sIdx]?.items) return;
            data[dIdx].sub_divisions[sIdx].items.splice(siIdx, 1);
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }
        function addDivisionDetailBlock() {
            const data = getDivisionsDetailData();
            const nextNum = String(data.length + 1).padStart(2, '0');
            data.push({
                id: 'dept-' + Date.now(),
                badge: nextNum,
                badge_bg: '',
                tab_icon: '🏛️',
                tab_label: { en: 'New Department', si: 'නව දෙපාර්තමේන්තුව', ta: 'புதிய திணைக்களம்' },
                title: { en: 'New Department', si: 'නව දෙපාර්තමේන්තුව', ta: 'புதிய திணைக்களம்' },
                sub: { en: 'Department overview', si: 'දෙපාර්තමේන්තු විස්තර', ta: 'திணைக்கள விவரம்' },
                intro: { en: 'Key responsibilities:', si: 'ප්‍රධාන කාර්යයන්:', ta: 'முக்கிய பொறுப்புகள்:' },
                items: [{ en: '', si: '', ta: '' }],
                sub_divisions: []
            });
            openDivEditorIdx = data.length - 1;
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }
        function removeDivisionDetailBlock(dIdx) {
            if (!confirm('Delete this department section from Divisions page?')) return;
            const data = getDivisionsDetailData();
            data.splice(dIdx, 1);
            if (openDivEditorIdx >= data.length) openDivEditorIdx = data.length - 1;
            saveDivisionsDetailData(data);
            renderDivisionsDetailEditor();
        }

        document.addEventListener('DOMContentLoaded', renderDivisionsDetailEditor);

        // Live In-Table Inquiry Translation
        async function translateInquiry(btn, sl, tl) {
            const container = btn.closest('td');
            if (!container) return;
            const msgSpan = container.querySelector('.inquiry-msg-text');
            if (!msgSpan) return;
            const text = msgSpan.textContent.trim();
            btn.disabled = true;
            const origHtml = btn.innerHTML;
            btn.innerHTML = '⏳ Translating...';
            try {
                const translated = await callGtxTranslate(text, sl, tl);
                if (translated) {
                    msgSpan.textContent = translated;
                    btn.innerHTML = '✓ Translated';
                    btn.style.background = '#DCFCE7';
                    btn.style.color = '#15803D';
                    btn.style.borderColor = '#86EFAC';
                } else {
                    btn.innerHTML = origHtml;
                    btn.disabled = false;
                }
            } catch (e) {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }
        }

        // Modals
        function openModal(id) {
            if (id === 'modal-add-directive') {
                const btn = document.querySelector('button[onclick*="view-publish-directive"]');
                switchTab('view-publish-directive', btn);
                return;
            }
            const m = document.getElementById(id);
            if (m) m.classList.add('show');
        }

        function closeModal(id) {
            const m = document.getElementById(id);
            if (m) m.classList.remove('show');
        }

        window.onclick = function(e) {
            if (e.target.classList.contains('modal-overlay')) {
                e.target.classList.remove('show');
            }
            if (!e.target.closest('.lang-pill-wrap')) {
                const lm = document.getElementById('lang-menu');
                if (lm) lm.classList.remove('show');
            }
        }

        function togglePass(inputId, btn) {
            const inp = document.getElementById(inputId);
            if (!inp) return;
            if (inp.type === 'password') {
                inp.type = 'text';
                btn.textContent = '🙈';
            } else {
                inp.type = 'password';
                btn.textContent = '👁️';
            }
        }

        // ==========================================================================
        // AUTO-TRANSLATE (GTX + MyMemory Fallback)
        // ==========================================================================
        async function callGtxTranslate(text, sl, tl) {
            if (!text || !text.trim()) return '';
            
            // 1. Google GTX Public Endpoint (CORS-enabled)
            try {
                const url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=' + sl + '&tl=' + tl + '&dt=t&q=' + encodeURIComponent(text);
                const res = await fetch(url);
                if (res.ok) {
                    const data = await res.json();
                    if (data && data[0]) {
                        let out = '';
                        for (let i = 0; i < data[0].length; i++) {
                            if (data[0][i][0]) out += data[0][i][0];
                        }
                        if (out.trim()) return out.trim();
                    }
                }
            } catch (e) {
                console.warn('GTX endpoint error, trying fallback:', e);
            }

            // 2. MyMemory Fallback
            try {
                const memUrl = 'https://api.mymemory.translated.net/get?q=' + encodeURIComponent(text) + '&langpair=' + sl + '|' + tl;
                const res2 = await fetch(memUrl);
                if (res2.ok) {
                    const data2 = await res2.json();
                    if (data2 && data2.responseData && data2.responseData.translatedText) {
                        return data2.responseData.translatedText.trim();
                    }
                }
            } catch (e2) {
                console.warn('MyMemory fallback error:', e2);
            }

            return '';
        }

        async function translateFrom(srcLang, btn) {
            const origHtml = btn.innerHTML;
            btn.innerHTML = '⏳ Translating...';
            btn.disabled = true;

            try {
                const txtEn = document.getElementById('ticker_en');
                const txtSi = document.getElementById('ticker_si');
                const txtTa = document.getElementById('ticker_ta');

                let srcText = '';
                if (srcLang === 'en') srcText = txtEn.value.trim();
                else if (srcLang === 'si') srcText = txtSi.value.trim();
                else if (srcLang === 'ta') srcText = txtTa.value.trim();

                if (!srcText) {
                    alert('Please enter text in this language box first before translating!');
                    btn.innerHTML = origHtml;
                    btn.disabled = false;
                    return;
                }

                if (srcLang === 'en') {
                    const [resSi, resTa] = await Promise.all([
                        callGtxTranslate(srcText, 'en', 'si'),
                        callGtxTranslate(srcText, 'en', 'ta')
                    ]);
                    if (resSi) txtSi.value = resSi;
                    if (resTa) txtTa.value = resTa;
                } else if (srcLang === 'si') {
                    const [resEn, resTa] = await Promise.all([
                        callGtxTranslate(srcText, 'si', 'en'),
                        callGtxTranslate(srcText, 'si', 'ta')
                    ]);
                    if (resEn) txtEn.value = resEn;
                    if (resTa) txtTa.value = resTa;
                } else if (srcLang === 'ta') {
                    const [resEn, resSi] = await Promise.all([
                        callGtxTranslate(srcText, 'ta', 'en'),
                        callGtxTranslate(srcText, 'ta', 'si')
                    ]);
                    if (resEn) txtEn.value = resEn;
                    if (resSi) txtSi.value = resSi;
                }

            } catch (err) {
                alert('Translation error: ' + err.message);
            } finally {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }
        }

        async function autoTranslateAll(btn) {
            const txtEn = document.getElementById('ticker_en').value.trim();
            const txtSi = document.getElementById('ticker_si').value.trim();
            const txtTa = document.getElementById('ticker_ta').value.trim();

            if (txtEn) {
                await translateFrom('en', btn);
            } else if (txtSi) {
                await translateFrom('si', btn);
            } else if (txtTa) {
                await translateFrom('ta', btn);
            } else {
                alert('Please type an announcement in at least one language below (English, Sinhala, or Tamil) to auto-translate!');
            }
        }

                async function handlePublishDirectiveSubmit(form, e) {
            if (form.getAttribute("data-submitting") === "true") {
                return true;
            }
            if (e) e.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            const origHtml = submitBtn ? submitBtn.innerHTML : "Publish";
            if (submitBtn) {
                submitBtn.innerHTML = "⏳ Auto-Translating & Publishing...";
                submitBtn.disabled = true;
            }

            try {
                const titleInput = form.querySelector('input[name="title"]');
                const titleVal = titleInput ? titleInput.value.trim() : "";
                const appInput = form.querySelector('input[name="applicable"]');
                const appVal = appInput ? appInput.value.trim() : "All Provincial Departments";

                if (titleVal) {
                    const hasSi = /[\u0D80-\u0DFF]/.test(titleVal);
                    const hasTa = /[\u0B80-\u0BFF]/.test(titleVal);
                    const srcLang = hasSi ? "si" : (hasTa ? "ta" : "en");

                    const [transSi, transTa, transEn] = await Promise.all([
                        hasSi ? Promise.resolve(titleVal) : callGtxTranslate(titleVal, srcLang, "si"),
                        hasTa ? Promise.resolve(titleVal) : callGtxTranslate(titleVal, srcLang, "ta"),
                        (!hasSi && !hasTa) ? Promise.resolve(titleVal) : callGtxTranslate(titleVal, srcLang, "en")
                    ]);

                    const elSi = document.getElementById("directive_title_si");
                    const elTa = document.getElementById("directive_title_ta");
                    const elEn = document.getElementById("directive_title_en");
                    if (elSi) elSi.value = transSi || titleVal;
                    if (elTa) elTa.value = transTa || titleVal;
                    if (elEn) elEn.value = transEn || titleVal;
                }

                if (appVal) {
                    const hasSiApp = /[\u0D80-\u0DFF]/.test(appVal);
                    const hasTaApp = /[\u0B80-\u0BFF]/.test(appVal);
                    const srcLangApp = hasSiApp ? "si" : (hasTaApp ? "ta" : "en");

                    const [appSi, appTa, appEn] = await Promise.all([
                        hasSiApp ? Promise.resolve(appVal) : callGtxTranslate(appVal, srcLangApp, "si"),
                        hasTaApp ? Promise.resolve(appVal) : callGtxTranslate(appVal, srcLangApp, "ta"),
                        (!hasSiApp && !hasTaApp) ? Promise.resolve(appVal) : callGtxTranslate(appVal, srcLangApp, "en")
                    ]);

                    const elAppSi = document.getElementById("directive_applicable_si");
                    const elAppTa = document.getElementById("directive_applicable_ta");
                    const elAppEn = document.getElementById("directive_applicable_en");
                    if (elAppSi) elAppSi.value = appSi || appVal;
                    if (elAppTa) elAppTa.value = appTa || appVal;
                    if (elAppEn) elAppEn.value = appEn || appVal;
                }
            } catch (err) {
                console.warn("Auto translation before publish error:", err);
            }

            form.setAttribute("data-submitting", "true");
            form.submit();
            return false;
        }

        // Directive Real-Time Category, Month & Search Filtering
        let currentDirectiveCat = 'all';
        let currentDirectiveSearch = '';
        let currentDirectiveMonth = '';

        function filterDirectiveCategory(cat, btn) {
            currentDirectiveCat = cat.toLowerCase();
            document.querySelectorAll('.cat-pill-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            applyDirectiveFilters();
        }

        function filterDirectiveSearch(val) {
            currentDirectiveSearch = val.toLowerCase().trim();
            const clearBtn = document.getElementById('directive-search-clear');
            if (clearBtn) {
                clearBtn.style.display = currentDirectiveSearch ? 'inline-block' : 'none';
            }
            applyDirectiveFilters();
        }

        function clearDirectiveSearch() {
            const inp = document.getElementById('directive-search-input');
            if (inp) inp.value = '';
            filterDirectiveSearch('');
        }

        function filterDirectiveMonth(val) {
            currentDirectiveMonth = (val || '').trim();
            const clearBtn = document.getElementById('directive-month-clear');
            if (clearBtn) {
                clearBtn.style.display = currentDirectiveMonth ? 'inline-block' : 'none';
            }
            applyDirectiveFilters();
        }

        function clearDirectiveMonth() {
            const inp = document.getElementById('directive-month-input');
            if (inp) inp.value = '';
            filterDirectiveMonth('');
        }

        function resetDirectiveFilters() {
            const allBtn = document.querySelector('.cat-pill-btn[onclick*="\'all\'"]');
            filterDirectiveCategory('all', allBtn);
            clearDirectiveSearch();
            clearDirectiveMonth();
        }

        function applyDirectiveFilters() {
            const rows = document.querySelectorAll('.directive-row');
            let visibleCount = 0;

            rows.forEach(row => {
                const rowCat = (row.getAttribute('data-category') || '').toLowerCase();
                const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();
                const rowMonth = (row.getAttribute('data-month') || '').trim();

                let matchCat = (currentDirectiveCat === 'all');
                if (!matchCat) {
                    if (currentDirectiveCat === 'prints') {
                        matchCat = (rowCat === 'prints' || rowCat === 'rate_book');
                    } else if (currentDirectiveCat === 'formats') {
                        matchCat = (rowCat === 'formats' || rowCat === 'form' || rowCat === 'application');
                    } else if (currentDirectiveCat === 'circular') {
                        matchCat = (rowCat === 'circular');
                    } else if (currentDirectiveCat === 'payment') {
                        matchCat = (rowCat === 'payment' || rowCat === 'voucher');
                    } else if (currentDirectiveCat === 'rti') {
                        matchCat = (rowCat === 'rti');
                    } else {
                        matchCat = (rowCat === currentDirectiveCat);
                    }
                }

                const matchSearch = !currentDirectiveSearch || rowSearch.includes(currentDirectiveSearch);
                const matchMonth = !currentDirectiveMonth || rowMonth === currentDirectiveMonth;

                if (matchCat && matchSearch && matchMonth) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            const emptyRow = document.getElementById('directive-empty-filter-row');
            if (emptyRow) {
                emptyRow.style.display = (visibleCount === 0) ? '' : 'none';
            }

            const counter = document.getElementById('directive-visible-counter');
            if (counter) {
                counter.textContent = visibleCount;
            }
        }

        // Auto-generate Directive Reference Number
        const existingDocRefs = <?php echo json_encode(array_map(function($d) {
            return [
                'ref_no' => $d['ref_no'],
                'category' => $d['category'],
                'division_id' => $d['division_id'] ?? 1
            ];
        }, $downloads_list)); ?>;

        let refUserManuallyEdited = false;

        function generateDirectiveRefNo(category, divisionId, issueDate) {
            const parsedYear = issueDate ? new Date(issueDate).getFullYear() : null;
            const year = (parsedYear && parsedYear > 1999) ? parsedYear : new Date().getFullYear();
            const divLetters = { '1': 'R', '2': 'P', '3': 'B', '4': 'A', '5': 'IT' };
            const divLetter = divLetters[String(divisionId)] || 'G';

            if (category === 'circular') {
                let maxSeq = 0;
                existingDocRefs.forEach(d => {
                    const r = (d.ref_no || '').trim();
                    const m1 = r.match(new RegExp('PT/(?:[A-Z]+)/' + year + '/(\\d+)', 'i'));
                    const m2 = r.match(new RegExp('(?:^|/)(\\d{1,4})/' + year + '$'));
                    const m = m1 || m2;
                    if (m) {
                        const n = parseInt(m[1], 10);
                        if (n > maxSeq) maxSeq = n;
                    }
                });
                const nextSeq = String(maxSeq + 1).padStart(2, '0');
                return `PT/CIR/${year}/${nextSeq}`;
            } else if (category === 'rate_book') {
                const hasYear = existingDocRefs.some(d => (d.ref_no || '').toUpperCase().includes(`NWP/RB/${year}`));
                return hasYear ? `NWP/RB/${year}-SUPP` : `NWP/RB/${year}`;
            } else if (category === 'form') {
                let maxForm = 0;
                existingDocRefs.forEach(d => {
                    const m = (d.ref_no || '').match(new RegExp('FORM-' + divLetter + '-(\\d+)', 'i'));
                    if (m) {
                        const n = parseInt(m[1], 10);
                        if (n > maxForm) maxForm = n;
                    }
                });
                const nextForm = String(maxForm + 1).padStart(2, '0');
                return `FORM-${divLetter}-${nextForm}`;
            } else if (category === 'payment') {
                let maxPay = 0;
                existingDocRefs.forEach(d => {
                    const m = (d.ref_no || '').match(/FORM-P-(\d+)/i);
                    if (m) {
                        const n = parseInt(m[1], 10);
                        if (n > maxPay) maxPay = n;
                    }
                });
                const nextPay = String(maxPay + 1).padStart(2, '0');
                return `FORM-P-${nextPay}`;
            } else if (category === 'rti') {
                let maxRti = 0;
                existingDocRefs.forEach(d => {
                    const r = (d.ref_no || '').trim();
                    const m = r.match(/RTI-FORM-(\d+)/i) || r.match(/RTI-(\d+)/i);
                    if (m) {
                        const n = parseInt(m[1], 10);
                        if (n > maxRti) maxRti = n;
                    }
                });
                const nextRti = String(maxRti + 1).padStart(2, '0');
                return `RTI-FORM-${nextRti}`;
            } else if (category === 'gazette') {
                let maxGaz = 0;
                existingDocRefs.forEach(d => {
                    const m = (d.ref_no || '').match(new RegExp('PT/GAZ/' + year + '/(\\d+)', 'i'));
                    if (m) {
                        const n = parseInt(m[1], 10);
                        if (n > maxGaz) maxGaz = n;
                    }
                });
                const nextGaz = String(maxGaz + 1).padStart(2, '0');
                return `PT/GAZ/${year}/${nextGaz}`;
            } else {
                let maxGen = 0;
                existingDocRefs.forEach(d => {
                    const m = (d.ref_no || '').match(new RegExp('PT/DIR/' + year + '/(\\d+)', 'i'));
                    if (m) {
                        const n = parseInt(m[1], 10);
                        if (n > maxGen) maxGen = n;
                    }
                });
                const nextGen = String(maxGen + 1).padStart(2, '0');
                return `PT/DIR/${year}/${nextGen}`;
            }
        }

        function updateRefBadge(isAuto) {
            const badge = document.getElementById('ref-auto-badge');
            if (!badge) return;
            if (isAuto) {
                badge.innerHTML = '⚡ Auto-Generated';
                badge.style.color = '#881337';
                badge.style.background = '#FFE4E8';
                badge.style.borderColor = '#FECDD3';
                badge.title = 'Sequential reference number is active';
            } else {
                badge.innerHTML = '✏️ Custom';
                badge.style.color = '#B45309';
                badge.style.background = '#FEF3C7';
                badge.style.borderColor = '#FDE68A';
                badge.title = 'Custom reference number entered. Click 🔄 to regenerate auto reference.';
            }
        }

        function regenerateRefNo(force = false) {
            const refInput = document.getElementById('directive_ref_no');
            const catSelect = document.getElementById('directive_category');
            const divSelect = document.getElementById('directive_division');
            const dateInput = document.getElementById('directive_issue_date');
            if (!refInput) return;

            if (force) {
                refUserManuallyEdited = false;
            }

            if (!refUserManuallyEdited || force) {
                const cat = catSelect ? catSelect.value : 'circular';
                const divId = divSelect ? divSelect.value : '1';
                const dateVal = dateInput ? dateInput.value : '';
                const generated = generateDirectiveRefNo(cat, divId, dateVal);
                refInput.value = generated;
                refUserManuallyEdited = false;
                updateRefBadge(true);
            }
        }

        function onDirectiveMetaChange() {
            if (!refUserManuallyEdited) {
                regenerateRefNo(false);
            }
        }

        function syncIssueDateFromYearMonth() {
            const yrEl = document.getElementById('directive_issue_year');
            const moEl = document.getElementById('directive_issue_month');
            const dtEl = document.getElementById('directive_issue_date');
            if (!yrEl || !moEl || !dtEl) return;
            const y = parseInt(yrEl.value, 10);
            const m = parseInt(moEl.value, 10);
            if (!y || !m) return;
            const parts = (dtEl.value || '').split('-');
            let day = parts.length === 3 ? parseInt(parts[2], 10) : 1;
            const maxDay = new Date(y, m, 0).getDate();
            if (!day || day < 1) day = 1;
            if (day > maxDay) day = maxDay;
            const mm = String(m).padStart(2, '0');
            const dd = String(day).padStart(2, '0');
            dtEl.value = `${y}-${mm}-${dd}`;
            onDirectiveMetaChange();
        }

        function toggleTreasuryPrintYearMonth() {
            const catEl = document.getElementById('directive_category');
            const rowEl = document.getElementById('directive_year_month_row');
            const instRowEl = document.getElementById('directive_institution_row');
            const instSelEl = document.getElementById('directive_institution');
            const appEl = document.getElementById('directive_applicable_input');
            if (!catEl || !rowEl) return;
            const isTP = (catEl.value === 'treasury_print');
            rowEl.style.display = isTP ? 'flex' : 'none';
            if (instRowEl) instRowEl.style.display = isTP ? 'block' : 'none';
            if (instSelEl) instSelEl.required = isTP;
            if (!isTP && appEl && instSelEl && instSelEl.value) {
                instSelEl.value = '';
                appEl.value = 'All Provincial Departments';
            }
            if (isTP) {
                syncYearMonthFromIssueDate();
            }
        }

        function syncApplicableWithInstitution(selectEl) {
            const appEl = document.getElementById('directive_applicable_input');
            if (!appEl || !selectEl) return;
            const opt = selectEl.options[selectEl.selectedIndex];
            const instName = opt ? opt.getAttribute('data-inst-name') : '';
            if (instName) {
                appEl.value = instName;
            }
        }

        document.addEventListener('DOMContentLoaded', toggleTreasuryPrintYearMonth);

        function syncYearMonthFromIssueDate() {
            const yrEl = document.getElementById('directive_issue_year');
            const moEl = document.getElementById('directive_issue_month');
            const dtEl = document.getElementById('directive_issue_date');
            if (!yrEl || !moEl || !dtEl || !dtEl.value) return;
            const parts = dtEl.value.split('-');
            if (parts.length === 3) {
                if (Array.from(yrEl.options).some(o => o.value === parts[0])) {
                    yrEl.value = parts[0];
                }
                if (Array.from(moEl.options).some(o => o.value === parts[1])) {
                    moEl.value = parts[1];
                }
            }
        }

        // ==========================================
        // DYNAMIC DIRECTIVE CATEGORY MANAGEMENT & AUTO-TRANSLATE
        // ==========================================
        let catTransTimer = null;
        let lastEditedCatLang = 'en';

        // Built-in glossary for instant offline/instant accuracy
        const CAT_DICTIONARY = {
            'annual report': { si: 'වාර්‍ෂික වාර්‍තාව', ta: 'வருடாந்திர அறிக்கை' },
            'annual reports': { si: 'වාර්‍ෂික වාර්‍තා', ta: 'வருடாந்திர அறிக்கைகள்' },
            'guidelines': { si: 'මාර්‍ගෝපදේශ', ta: 'வழிகாட்டல்கள்' },
            'guideline': { si: 'මාර්‍ගෝපදේශය', ta: 'வழிகாட்டல்' },
            'circulars': { si: 'චක්‍රලේඛ', ta: 'சுற்றறிக்கைகள்' },
            'circular': { si: 'චක්‍රලේඛ', ta: 'சுற்றறிக்கை' },
            'audit reports': { si: 'විගණන වාර්‍තා', ta: 'கணக்காய்வு அறிக்கைகள்' },
            'audit': { si: 'විගණනය', ta: 'கணக்காய்வு' },
            'budget': { si: 'අයවැය', ta: 'வரவு செலவு திட்டம்' },
            'budget estimates': { si: 'අයවැය ඇස්තමේන්තු', ta: 'வரவு செலவு திட்ட மதிப்பீடுகள்' },
            'notices': { si: 'නිවේදන', ta: 'அறிவிப்புகள்' },
            'notifications': { si: 'දැනුම්දීම්', ta: 'அறிவித்தல்கள்' },
            'forms': { si: 'නිල ආකෘති පත්‍ර', ta: 'படிவங்கள்' },
            'formats': { si: 'ආකෘති පත්‍ර', ta: 'படிவங்கள்' },
            'acts': { si: 'පනත්', ta: 'சட்டங்கள்' },
            'ordinances': { si: 'ප්‍රඥප්ති', ta: 'கட்டளைச்சட்டங்கள்' },
            'gazettes': { si: 'ගැසට් පත්‍ර', ta: 'வர்த்தமானிகள்' },
            'financial regulations': { si: 'මූල්‍ය රෙගුලාසි', ta: 'நிதி ஒழுங்குவிதிகள்' },
            'procurement': { si: 'ප්‍රසම්පාදන', ta: 'கொள்முதல்' },
            'tenders': { si: 'ටෙන්ඩර්', ta: 'டெண்டர்கள்' },
            'press releases': { si: 'මාධ්‍ය නිවේදන', ta: 'ஊடக வெளியீடுகள்' },
            'media releases': { si: 'මාධ්‍ය නිවේදන', ta: 'ஊடக வெளியீடுகள்' },
            'handbooks': { si: 'අත්පොත්', ta: 'கையேடுகள்' },
            'manuals': { si: 'සංග්‍රහ / අත්පොත්', ta: 'கையேடுகள்' }
        };

        function detectTextLang(text) {
            if (/[\u0D80-\u0DFF]/.test(text)) return 'si';
            if (/[\u0B80-\u0BFF]/.test(text)) return 'ta';
            return 'en';
        }

        function onCategoryInput(lang, val) {
            lastEditedCatLang = lang;
            const status = document.getElementById('catTransStatus');

            if (lang === 'en') {
                autoGenerateCategoryKey(val);
            }

            if (!val || val.trim().length < 2) {
                if (status) status.innerHTML = 'ඕනෑම භාෂාවකින් ටයිප් කරන්න - අනිත් භාෂාවලට Auto-Translate වේ';
                return;
            }

            if (status) status.innerHTML = '<span style="color:#881337;">⏳ Translating in background...</span>';

            clearTimeout(catTransTimer);
            catTransTimer = setTimeout(() => {
                triggerCategoryAutoTranslate();
            }, 600);
        }

        async function triggerCategoryAutoTranslate() {
            const enInput = document.getElementById('newCatName');
            const siInput = document.getElementById('newCatNameSi');
            const taInput = document.getElementById('newCatNameTa');
            const status = document.getElementById('catTransStatus');

            let srcLang = lastEditedCatLang || 'en';
            let srcText = '';

            if (srcLang === 'en') srcText = (enInput ? enInput.value : '').trim();
            else if (srcLang === 'si') srcText = (siInput ? siInput.value : '').trim();
            else if (srcLang === 'ta') srcText = (taInput ? taInput.value : '').trim();

            if (!srcText) {
                if (enInput && enInput.value.trim()) {
                    srcLang = 'en'; srcText = enInput.value.trim();
                } else if (siInput && siInput.value.trim()) {
                    srcLang = 'si'; srcText = siInput.value.trim();
                } else if (taInput && taInput.value.trim()) {
                    srcLang = 'ta'; srcText = taInput.value.trim();
                }
            }

            if (!srcText) return;

            const actualLang = detectTextLang(srcText);
            if (srcLang === 'en' && actualLang !== 'en') {
                srcLang = actualLang;
            }

            if (status) status.innerHTML = '<span style="color:#881337;">⏳ Auto-translating across languages...</span>';

            const lowerKey = srcText.toLowerCase();

            // 1. Translate to English if source is not English
            if (srcLang !== 'en' && enInput) {
                try {
                    let transEn = '';
                    for (const [k, v] of Object.entries(CAT_DICTIONARY)) {
                        if (v.si === srcText || v.ta === srcText) {
                            transEn = k.charAt(0).toUpperCase() + k.slice(1);
                            break;
                        }
                    }
                    if (!transEn && typeof callGtxTranslate === 'function') {
                        transEn = await callGtxTranslate(srcText, srcLang, 'en');
                    }
                    if (transEn) {
                        enInput.value = transEn;
                        autoGenerateCategoryKey(transEn);
                    }
                } catch(e) {}
            } else if (srcLang === 'en') {
                autoGenerateCategoryKey(srcText);
            }

            // 2. Translate to Sinhala if source is not Sinhala
            if (srcLang !== 'si' && siInput) {
                try {
                    let transSi = '';
                    if (CAT_DICTIONARY[lowerKey] && CAT_DICTIONARY[lowerKey].si) {
                        transSi = CAT_DICTIONARY[lowerKey].si;
                    } else if (typeof callGtxTranslate === 'function') {
                        transSi = await callGtxTranslate(srcText, srcLang, 'si');
                    }
                    if (transSi) {
                        siInput.value = transSi;
                    }
                } catch(e) {}
            }

            // 3. Translate to Tamil if source is not Tamil
            if (srcLang !== 'ta' && taInput) {
                try {
                    let transTa = '';
                    if (CAT_DICTIONARY[lowerKey] && CAT_DICTIONARY[lowerKey].ta) {
                        transTa = CAT_DICTIONARY[lowerKey].ta;
                    } else if (typeof callGtxTranslate === 'function') {
                        transTa = await callGtxTranslate(srcText, srcLang, 'ta');
                    }
                    if (transTa) {
                        taInput.value = transTa;
                    }
                } catch(e) {}
            }

            if (status) {
                status.innerHTML = '<span style="color:#16A34A; font-weight:700;">✓ Auto-translated to all 3 languages!</span>';
                setTimeout(() => {
                    if (status) status.innerHTML = 'ඕනෑම භාෂාවකින් ටයිප් කරන්න - අනිත් භාෂාවලට Auto-Translate වේ';
                }, 4000);
            }
        }

        const CORE_CATEGORIES = [];
        let cachedCategoriesMap = {};

        function formatCategoryOptionLabel(cat) {
            const icon = (cat.icon || '📁') + ' ';
            const lang = '<?php echo $admin_lang; ?>';
            if (lang === 'si' && cat.name_si) return icon + cat.name_si + ' (' + cat.name + ')';
            if (lang === 'ta' && cat.name_ta) return icon + cat.name_ta + ' (' + cat.name + ')';
            return icon + cat.name;
        }

        function resetCategoryForm() {
            const form = document.getElementById('formAddCategory');
            if (form) form.reset();
            const idEl = document.getElementById('editCatId');
            if (idEl) idEl.value = '';
            const keyEl = document.getElementById('newCatKey');
            if (keyEl) {
                keyEl.value = '';
                keyEl.readOnly = false;
                keyEl.style.background = '#F8FAFC';
            }
            const iconEl = document.getElementById('newCatIcon');
            if (iconEl) iconEl.value = '📁';
            const submitBtn = document.getElementById('btnSubmitCat');
            if (submitBtn) submitBtn.innerHTML = '<span>💾</span> <span>Save Category</span>';
            const cancelEditBtn = document.getElementById('btnCancelEditCat');
            if (cancelEditBtn) cancelEditBtn.style.display = 'none';
            const errBox = document.getElementById('catModalError');
            if (errBox) errBox.style.display = 'none';
        }

        function editCategoryItem(cat) {
            if (!cat) return;
            const idEl = document.getElementById('editCatId');
            const nameEl = document.getElementById('newCatName');
            const siEl = document.getElementById('newCatNameSi');
            const taEl = document.getElementById('newCatNameTa');
            const iconEl = document.getElementById('newCatIcon');
            const keyEl = document.getElementById('newCatKey');
            const submitBtn = document.getElementById('btnSubmitCat');
            const cancelEditBtn = document.getElementById('btnCancelEditCat');
            const errBox = document.getElementById('catModalError');

            if (errBox) errBox.style.display = 'none';
            if (idEl) idEl.value = cat.id || '';
            if (nameEl) nameEl.value = cat.name || '';
            if (siEl) siEl.value = cat.name_si || '';
            if (taEl) taEl.value = cat.name_ta || '';
            if (iconEl) iconEl.value = cat.icon || '📁';
            if (keyEl) {
                keyEl.value = cat.category_key || '';
                keyEl.readOnly = true;
                keyEl.style.background = '#E2E8F0';
            }
            if (submitBtn) submitBtn.innerHTML = '<span>💾</span> <span>Update Category</span>';
            if (cancelEditBtn) cancelEditBtn.style.display = 'inline-flex';
            if (nameEl) nameEl.focus();
        }

        async function editSelectedCategory() {
            const sel = document.getElementById('directive_category');
            const catKey = sel ? sel.value : '';
            await openAddCategoryModal();
            if (catKey && cachedCategoriesMap[catKey]) {
                editCategoryItem(cachedCategoriesMap[catKey]);
            }
        }

        function updateDeleteBtnVisibility() {
            const sel = document.getElementById('directive_category');
            const delBtn = document.getElementById('btnDeleteCurrentCat');
            if (!sel || !delBtn) return;
            const val = sel.value;
            if (val && !CORE_CATEGORIES.includes(val) && val !== '__add_new_category__') {
                delBtn.style.display = 'inline-flex';
                delBtn.setAttribute('title', 'Delete category: ' + val);
            } else {
                delBtn.style.display = 'none';
            }
        }

        async function openAddCategoryModal() {
            resetCategoryForm();
            const status = document.getElementById('catTransStatus');
            if (status) status.innerHTML = 'ඕනෑම භාෂාවකින් ටයිප් කරන්න - අනිත් භාෂාවලට Auto-Translate වේ';
            openModal('modal-add-category');
            await renderExistingCategoriesList();
            setTimeout(() => {
                const inp = document.getElementById('newCatName');
                if (inp && !document.getElementById('editCatId').value) inp.focus();
            }, 100);
        }

        function handleDirectiveCategoryChange(selectEl) {
            if (selectEl.value === '__add_new_category__') {
                openAddCategoryModal();
                const prev = selectEl.getAttribute('data-prev-val') || 'circular';
                selectEl.value = prev;
            } else {
                selectEl.setAttribute('data-prev-val', selectEl.value);
                if (typeof onDirectiveMetaChange === 'function') {
                    onDirectiveMetaChange();
                }
            }
            updateDeleteBtnVisibility();
            if (typeof toggleTreasuryPrintYearMonth === 'function') {
                toggleTreasuryPrintYearMonth();
            }
        }

        async function deleteSelectedCategory() {
            const sel = document.getElementById('directive_category');
            if (!sel) return;
            const catKey = sel.value;
            if (!catKey || CORE_CATEGORIES.includes(catKey)) {
                alert('Core system categories cannot be deleted.');
                return;
            }
            const catName = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : catKey;
            if (!confirm(`මෙම Category එක (${catName}) ඉවත් කිරීමට (Delete) ඔබට විශ්වාසද?\n\nAre you sure you want to delete this category? Any associated documents will be moved to Circular.`)) {
                return;
            }
            await executeCategoryDelete(catKey);
        }

        async function executeCategoryDelete(catKey) {
            if (!catKey || CORE_CATEGORIES.includes(catKey)) return;
            try {
                const formData = new FormData();
                formData.append('action', 'delete_category');
                formData.append('category_key', catKey);

                const res = await fetch('<?php echo base_url("admin/api_category.php"); ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    // 1. Remove from directive_category select
                    const sel = document.getElementById('directive_category');
                    if (sel) {
                        const opt = sel.querySelector(`option[value="${catKey}"]`);
                        if (opt) opt.remove();
                        if (sel.value === catKey || !sel.value) {
                            sel.value = 'circular';
                            sel.setAttribute('data-prev-val', 'circular');
                            if (typeof onDirectiveMetaChange === 'function') onDirectiveMetaChange();
                        }
                    }
                    updateDeleteBtnVisibility();

                    // 2. Remove pill from filter wrap if present
                    const filterWrap = document.querySelector('.category-pills-wrap');
                    if (filterWrap) {
                        const btn = filterWrap.querySelector(`button[onclick*="'${catKey}'"]`);
                        if (btn) btn.remove();
                    }

                    // 3. Refresh modal list
                    renderExistingCategoriesList();

                    showToastNotify(data.message || `Category deleted successfully!`);
                } else {
                    alert(data.message || 'Failed to delete category.');
                }
            } catch (err) {
                alert('Network error while deleting category.');
            }
        }

        async function renderExistingCategoriesList() {
            const listContainer = document.getElementById('modalExistingCatsList');
            if (!listContainer) return;
            try {
                const res = await fetch('<?php echo base_url("admin/api_category.php"); ?>');
                const data = await res.json();
                if (data.success && data.categories) {
                    listContainer.innerHTML = '';
                    cachedCategoriesMap = {};
                    data.categories.forEach(cat => {
                        cachedCategoriesMap[cat.category_key] = cat;
                        const isCore = CORE_CATEGORIES.includes(cat.category_key);
                        const row = document.createElement('div');
                        row.style.cssText = 'display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 10px; background:#fff; border:1px solid #E2E8F0; border-radius:6px; font-size:0.80rem;';
                        
                        const label = document.createElement('span');
                        label.style.cssText = 'display:flex; align-items:center; gap:6px; font-weight:600; color:#334155; min-width:0; flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;';
                        label.innerHTML = `<span>${cat.icon || '📁'}</span> <span>${cat.name}</span> <span style="font-size:0.70rem; color:#94A3B8; font-weight:400;">(${cat.category_key})</span>`;
                        
                        row.appendChild(label);

                        const actionsWrap = document.createElement('div');
                        actionsWrap.style.cssText = 'display:inline-flex; align-items:center; gap:5px; flex-shrink:0;';

                        const editBtn = document.createElement('button');
                        editBtn.type = 'button';
                        editBtn.style.cssText = 'background:#FEF3C7; color:#B45309; border:1px solid #FCD34D; border-radius:4px; padding:3px 8px; font-size:0.72rem; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:3px; transition:all 0.2s;';
                        editBtn.innerHTML = '✏️ Edit';
                        editBtn.onclick = function() {
                            editCategoryItem(cat);
                        };
                        actionsWrap.appendChild(editBtn);

                        if (isCore) {
                            const badge = document.createElement('span');
                            badge.style.cssText = 'font-size:0.68rem; font-weight:700; color:#64748B; background:#F1F5F9; padding:3px 6px; border-radius:4px;';
                            badge.textContent = '🔒 Core';
                            actionsWrap.appendChild(badge);
                        } else {
                            const delBtn = document.createElement('button');
                            delBtn.type = 'button';
                            delBtn.style.cssText = 'background:#FEE2E2; color:#DC2626; border:1px solid #FCA5A5; border-radius:4px; padding:3px 8px; font-size:0.72rem; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:3px; transition:all 0.2s;';
                            delBtn.innerHTML = '🗑️ Delete';
                            delBtn.onclick = function() {
                                if (confirm(`"${cat.name}" category එක Delete කරන්නද?\n\nDelete category "${cat.name}"?`)) {
                                    executeCategoryDelete(cat.category_key);
                                }
                            };
                            actionsWrap.appendChild(delBtn);
                        }
                        row.appendChild(actionsWrap);
                        listContainer.appendChild(row);
                    });
                }
            } catch (e) {
                listContainer.innerHTML = '<span style="font-size:0.75rem; color:#DC2626;">Error loading categories.</span>';
            }
        }

        function autoGenerateCategoryKey(val) {
            const keyInput = document.getElementById('newCatKey');
            if (!keyInput) return;
            const slug = val.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
            keyInput.value = slug;
        }

        async function handleCategoryFormSubmit(e) {
            e.preventDefault();
            const form = document.getElementById('formAddCategory');
            const btn = document.getElementById('btnSubmitCat');
            const errBox = document.getElementById('catModalError');
            if (errBox) errBox.style.display = 'none';

            const origHtml = btn.innerHTML;
            btn.innerHTML = '<span>⏳</span> <span>Saving...</span>';
            btn.disabled = true;

            const formData = new FormData(form);
            formData.append('ajax', '1');

            try {
                const res = await fetch('<?php echo base_url("admin/api_category.php"); ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success && data.category) {
                    const cat = data.category;
                    const selectEl = document.getElementById('directive_category');
                    if (selectEl) {
                        let opt = selectEl.querySelector(`option[value="${cat.category_key}"]`);
                        if (!opt) {
                            opt = document.createElement('option');
                            opt.value = cat.category_key;
                            const addNewOpt = selectEl.querySelector('option[value="__add_new_category__"]');
                            if (addNewOpt) {
                                selectEl.insertBefore(opt, addNewOpt);
                            } else {
                                selectEl.appendChild(opt);
                            }
                        }
                        opt.textContent = formatCategoryOptionLabel(cat);
                        selectEl.value = cat.category_key;
                        selectEl.setAttribute('data-prev-val', cat.category_key);
                        if (typeof onDirectiveMetaChange === 'function') {
                            onDirectiveMetaChange();
                        }
                        updateDeleteBtnVisibility();
                    }

                    // Dynamically add or update button in admin category filter bar if present
                    const filterWrap = document.querySelector('.category-pills-wrap');
                    if (filterWrap) {
                        const existingBtn = filterWrap.querySelector(`button[onclick*="'${cat.category_key}'"]`);
                        if (existingBtn) {
                            const labelSpan = existingBtn.querySelector('span:first-child');
                            if (labelSpan) {
                                const lang = '<?php echo $admin_lang; ?>';
                                const pillTitle = (lang === 'si' && cat.name_si) ? cat.name_si : ((lang === 'ta' && cat.name_ta) ? cat.name_ta : cat.name);
                                labelSpan.textContent = `${cat.icon || '📁'} ${pillTitle}`;
                            }
                        } else {
                            const newBtn = document.createElement('button');
                            newBtn.type = 'button';
                            newBtn.className = 'cat-pill-btn';
                            newBtn.setAttribute('onclick', `filterDirectiveCategory('${cat.category_key}', this)`);
                            newBtn.innerHTML = `<span>${cat.icon || '📁'} ${cat.name}</span> <span class="cat-pill-badge">0</span>`;
                            filterWrap.appendChild(newBtn);
                        }
                    }

                    await renderExistingCategoriesList();
                    resetCategoryForm();
                    closeModal('modal-add-category');
                    showToastNotify(data.updated ? `Category "${cat.name}" updated successfully!` : `Category "${cat.name}" added successfully!`);
                } else {
                    if (errBox) {
                        errBox.textContent = data.message || 'Error saving category.';
                        errBox.style.display = 'block';
                    } else {
                        alert(data.message || 'Error saving category.');
                    }
                }
            } catch(err) {
                form.submit();
            } finally {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }
        }

        function showToastNotify(msg) {
            let toast = document.getElementById('welcome-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'welcome-toast';
                toast.className = 'toast-notify';
                document.body.appendChild(toast);
            }
            toast.innerHTML = `<span>✅</span> <span>${msg}</span>`;
            toast.style.display = 'flex';
            toast.style.opacity = '1';
            setTimeout(() => {
                toast.style.transition = 'opacity 0.6s ease';
                toast.style.opacity = '0';
                setTimeout(() => { toast.style.display = 'none'; }, 600);
            }, 4500);
        }

        // Auto dismiss toast after 5s
        setTimeout(() => {
            const t = document.getElementById('welcome-toast');
            if (t) {
                t.style.transition = 'opacity 0.6s ease';
                t.style.opacity = '0';
                setTimeout(() => t.remove(), 600);
            }
        }, 5000);

        document.addEventListener("DOMContentLoaded", function() {
            updateDeleteBtnVisibility();
            const refInput = document.getElementById('directive_ref_no');
            if (refInput) {
                refInput.addEventListener('input', function() {
                    refUserManuallyEdited = (this.value.trim().length > 0);
                    updateRefBadge(!refUserManuallyEdited);
                });
            }
            // Auto-translate inquiry texts, citizen names, division descriptions and directive titles to match active dashboard language
            const currentAdminLang = '<?php echo $admin_lang; ?>';
            document.querySelectorAll('.inquiry-msg-text, .inquiry-name-text, .division-card-desc, .directive-title-text').forEach(async (el) => {
                const text = el.textContent.trim();
                if (!text) return;

                const hasSinhala = /[\u0D80-\u0DFF]/.test(text);
                const hasTamil = /[\u0B80-\u0BFF]/.test(text);
                const isLatin = /^[A-Za-z0-9\s.,!?:;'"\-()+/]+$/.test(text);

                let needTrans = false;
                let sl = 'auto';

                if (currentAdminLang === 'si' && (isLatin || hasTamil)) {
                    needTrans = true;
                    sl = isLatin ? 'en' : 'ta';
                } else if (currentAdminLang === 'en' && (hasSinhala || hasTamil)) {
                    needTrans = true;
                    sl = hasSinhala ? 'si' : 'ta';
                } else if (currentAdminLang === 'ta' && (isLatin || hasSinhala)) {
                    needTrans = true;
                    sl = hasSinhala ? 'si' : 'en';
                }

                if (needTrans) {
                    try {
                        const translated = await callGtxTranslate(text, sl, currentAdminLang);
                        if (translated && translated !== text) {
                            el.textContent = translated;
                            const transBtn = el.nextElementSibling;
                            if (transBtn && transBtn.classList.contains('btn-translate-inquiry')) {
                                transBtn.style.display = 'none';
                            }
                        }
                    } catch (e) {
                        console.warn('Auto-translate error for inquiry:', e);
                    }
                }
            });

            <?php if (!empty($active_tab) && $active_tab !== 'view-overview'): ?>
            const activeBtn = document.querySelector('button[onclick*="<?php echo $active_tab; ?>"]');
            switchTab('<?php echo $active_tab; ?>', activeBtn);
            <?php else: ?>
            if (window.location.hash) {
                const targetId = window.location.hash.substring(1);
                const targetView = document.getElementById(targetId);
                if (targetView) {
                    const btn = document.querySelector('button[onclick*="' + targetId + '"]');
                    switchTab(targetId, btn);
                }
            }
            <?php endif; ?>
        });
    </script>
</body>
</html>
