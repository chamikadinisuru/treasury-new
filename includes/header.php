<?php
/**
 * Global Header Component
 */
require_once __DIR__ . '/functions.php';

$current_page = $current_page ?? 'home';
$current_lang = get_current_lang();
$lang_labels = [
    'si' => 'සිංහල',
    'ta' => 'தமிழ்',
    'en' => 'English'
];
$short_lang_labels = [
    'si' => 'සිං',
    'ta' => 'தம',
    'en' => 'EN'
];
$current_lang_label = $lang_labels[$current_lang] ?? 'සිංහල';
$current_short_lang = $short_lang_labels[$current_lang] ?? 'සිං';
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($current_lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?php echo t('brandMain'); ?> | <?php echo t('brandSub'); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo base_url('assets/topbar/Emblem_of_Sri_Lanka.svg'); ?>">
    
    <!-- Core CSS with auto-cache busting -->
    <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css')); ?>">
</head>
<body>

    <!-- Scroll Progress Indicator -->
    <div id="nwp-scroll-progress" aria-hidden="true"></div>

    <!-- Official Government Header -->
    <header class="main-nav-bar" id="nwp-main-header" aria-label="Primary Navigation">
        <div class="nav-bar-container">
            
            <!-- Brand Group: Dual Emblems + Department Title -->
            <a href="<?php echo base_url(''); ?>" class="nav-brand-group">
                <div class="nav-brand-emblems">
                    <img src="<?php echo base_url('assets/topbar/Emblem_of_Sri_Lanka.svg'); ?>" alt="Emblem of Sri Lanka" class="nav-emblem-crest">
                    <img src="<?php echo base_url('assets/topbar/nwp-logo.png?v=' . filemtime(__DIR__ . '/../assets/topbar/nwp-logo.png')); ?>" alt="North Western Province Logo" class="nav-emblem-province">
                </div>
                <div class="nav-brand-titles">
                    <span class="nav-brand-main" data-i18n="brandMain"><?php echo t('brandMain'); ?></span>
                    <span class="nav-brand-sub" data-i18n="brandSub"><?php echo t('brandSub'); ?></span>
                </div>
            </a>

            <?php
            $is_home = ($current_page === 'home');
            $home_url      = $is_home ? '#section-home' : base_url('');
            $downloads_url = base_url('downloads.php');
            $divisions_url = base_url('divisions.php');
            $about_url     = $is_home ? '#about'        : base_url('#about');
            $rti_url       = $is_home ? '#rti'          : base_url('#rti');
            $contact_url   = $is_home ? '#contact'      : base_url('#contact');
            ?>

            <!-- Center Navigation Links (Balanced & Centered) -->
            <ul class="nav-list" id="nav-list">
                <li>
                    <a href="<?php echo $home_url; ?>" class="nav-link <?php echo $current_page === 'home' ? 'active' : ''; ?>"><span class="nav-icon">🏠</span><span data-i18n="navHome"><?php echo t('navHome'); ?></span></a>
                </li>
                <li>
                    <a href="<?php echo $downloads_url; ?>" class="nav-link <?php echo $current_page === 'downloads' ? 'active' : ''; ?>"><span class="nav-icon">📥</span><span data-i18n="navDownloads"><?php echo t('navDownloads'); ?></span></a>
                </li>
                <li class="nav-item-dropdown">
                    <a href="<?php echo $divisions_url; ?>" class="nav-link <?php echo $current_page === 'divisions' ? 'active' : ''; ?>"><span class="nav-icon">🏛️</span><span data-i18n="navDivisions"><?php echo t('navDivisions'); ?></span><span class="nav-chevron">▾</span></a>
                    <ul class="dropdown-menu">
                        <li class="nav-has-submenu">
                            <a href="<?php echo base_url('divisions.php#accounts'); ?>">
                                <span data-i18n="divAcc"><?php echo t('divAcc'); ?></span>
                                <span class="nav-sub-arrow" aria-hidden="true">▸</span>
                            </a>
                            <ul class="nav-submenu">
                                <li><a href="<?php echo base_url('divisions.php#accounts-section'); ?>" data-i18n="divAccSub1"><?php echo t('divAccSub1'); ?></a></li>
                                <li><a href="<?php echo base_url('divisions.php#revenue-license'); ?>" data-i18n="divAccSub2"><?php echo t('divAccSub2'); ?></a></li>
                            </ul>
                        </li>
                        <li class="nav-has-submenu">
                            <a href="<?php echo base_url('divisions.php#revenue'); ?>">
                                <span data-i18n="divRev"><?php echo t('divRev'); ?></span>
                                <span class="nav-sub-arrow" aria-hidden="true">▸</span>
                            </a>
                            <ul class="nav-submenu">
                                <li><a href="<?php echo base_url('divisions.php#revenue-section'); ?>" data-i18n="divRevSub1"><?php echo t('divRevSub1'); ?></a></li>
                                <li><a href="<?php echo base_url('divisions.php#admin-treasury-section'); ?>" data-i18n="divRevSub2"><?php echo t('divRevSub2'); ?></a></li>
                            </ul>
                        </li>
                        <li><a href="<?php echo base_url('divisions.php#budget'); ?>" data-i18n="divBud"><?php echo t('divBud'); ?></a></li>
                        <?php
                        try {
                            $hdr_db = isset($db) && $db instanceof PDO ? $db : get_db_connection();
                            $hdr_extra_divs = $hdr_db->query("SELECT * FROM treasury_divisions WHERE link NOT IN ('divisions.php#budget', 'divisions.php#revenue', 'divisions.php#accounts') ORDER BY division_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($hdr_extra_divs as $hed):
                                $hed_slug = 'div-' . (int)$hed['id'];
                                if (!empty($hed['link']) && strpos($hed['link'], '#') !== false) {
                                    $hh = trim(substr($hed['link'], strpos($hed['link'], '#') + 1));
                                    if ($hh !== '') $hed_slug = preg_replace('/[^a-zA-Z0-9_-]/', '', $hh);
                                }
                        ?>
                        <li><a href="<?php echo base_url('divisions.php#' . htmlspecialchars($hed_slug)); ?>"><?php echo htmlspecialchars($hed['title']); ?></a></li>
                        <?php
                            endforeach;
                        } catch (Throwable $e) {}
                        ?>
                    </ul>
                </li>
                <li>
                    <a href="<?php echo $about_url; ?>" class="nav-link <?php echo $current_page === 'about' ? 'active' : ''; ?>"><span class="nav-icon">ℹ️</span><span data-i18n="navAbout"><?php echo t('navAbout'); ?></span></a>
                </li>
                <li>
                    <a href="<?php echo $rti_url; ?>" class="nav-link <?php echo $current_page === 'rti' ? 'active' : ''; ?>"><span class="nav-icon">⚖️</span><span data-i18n="navRti"><?php echo t('navRti'); ?></span></a>
                </li>
                <li>
                    <a href="<?php echo $contact_url; ?>" class="nav-link <?php echo $current_page === 'contact' ? 'active' : ''; ?>"><span class="nav-icon">📞</span><span data-i18n="navContact"><?php echo t('navContact'); ?></span></a>
                </li>
            </ul>

            <!-- Right Actions Cluster (Desktop Font Size + Language Dropdown) -->
            <div class="nav-right-cluster">
                <!-- Desktop-Only Font Size Selector -->
                <div class="nav-font-dropdown" id="nav-font-dropdown">
                    <button type="button" class="nav-font-trigger" aria-haspopup="true" aria-expanded="false" onclick="nwpToggleFontDropdown(event)" title="<?php echo $current_lang === 'si' ? 'අකුරු ප්‍රමාණය වෙනස් කරන්න' : ($current_lang === 'ta' ? 'எழுத்து அளவை மாற்றுக' : 'Adjust Font Size'); ?>">
                        <span class="font-aa-icon" aria-hidden="true">Aa</span>
                        <span class="font-chevron" aria-hidden="true">▾</span>
                    </button>
                    <div class="font-dropdown-menu" role="menu">
                        <div class="font-menu-head">
                            <span><?php echo $current_lang === 'si' ? 'අකුරු ප්‍රමාණය' : ($current_lang === 'ta' ? 'எழுத்து அளவு' : 'Font Size'); ?></span>
                            <span class="font-size-badge" id="nwp-font-badge">100%</span>
                        </div>
                        <div class="font-preset-list">
                            <button type="button" class="font-preset-item" data-size="15" onclick="nwpSetFontSize(15, event)">
                                <span><?php echo $current_lang === 'si' ? 'කුඩා (Small)' : ($current_lang === 'ta' ? 'சிறியது (Small)' : 'Small'); ?></span>
                                <span class="font-preset-val">A-</span>
                            </button>
                            <button type="button" class="font-preset-item active" data-size="17" onclick="nwpSetFontSize(17, event)">
                                <span><?php echo $current_lang === 'si' ? 'සාමාන්‍ය (Medium)' : ($current_lang === 'ta' ? 'நடுத்தரம் (Medium)' : 'Medium'); ?></span>
                                <span class="font-preset-val">A</span>
                            </button>
                            <button type="button" class="font-preset-item" data-size="19" onclick="nwpSetFontSize(19, event)">
                                <span><?php echo $current_lang === 'si' ? 'විශාල (Large)' : ($current_lang === 'ta' ? 'பெரியது (Large)' : 'Large'); ?></span>
                                <span class="font-preset-val">A+</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Dedicated Right Docked Language Dropdown -->
                <div class="nav-lang-dropdown" id="nav-lang-dropdown">
                    <button type="button" class="nav-lang-trigger" aria-haspopup="true" aria-expanded="false" onclick="nwpToggleLangDropdown(event)" title="Select Language">
                        <span class="lang-globe-icon">🌐</span>
                        <span class="lang-current-text lang-text-full"><?php echo $current_lang_label; ?></span>
                        <span class="lang-current-text lang-text-short"><?php echo $current_short_lang; ?></span>
                        <span class="lang-chevron">▾</span>
                    </button>
                    <ul class="lang-dropdown-menu" role="menu">
                        <li>
                            <button type="button" class="lang-dropdown-item <?php echo $current_lang === 'si' ? 'active' : ''; ?>" onclick="nwpSelectLang('si', 'සිංහල', event)">
                                <span class="lang-item-name">සිංහල</span>
                                <span class="lang-item-sub">Sinhala</span>
                                <?php if ($current_lang === 'si'): ?><span class="lang-check">✓</span><?php endif; ?>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="lang-dropdown-item <?php echo $current_lang === 'ta' ? 'active' : ''; ?>" onclick="nwpSelectLang('ta', 'தமிழ்', event)">
                                <span class="lang-item-name">தமிழ்</span>
                                <span class="lang-item-sub">Tamil</span>
                                <?php if ($current_lang === 'ta'): ?><span class="lang-check">✓</span><?php endif; ?>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="lang-dropdown-item <?php echo $current_lang === 'en' ? 'active' : ''; ?>" onclick="nwpSelectLang('en', 'English', event)">
                                <span class="lang-item-name">English</span>
                                <span class="lang-item-sub">English</span>
                                <?php if ($current_lang === 'en'): ?><span class="lang-check">✓</span><?php endif; ?>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </header>
