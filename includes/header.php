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
            $downloads_url = $is_home ? '#downloads'    : base_url('downloads.php');
            $divisions_url = $is_home ? '#divisions'    : base_url('#divisions');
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
                        <li><a href="<?php echo $divisions_url; ?>" data-i18n="divAll"><?php echo t('divAll'); ?></a></li>
                        <li><a href="<?php echo $divisions_url; ?>" data-i18n="divRev"><?php echo t('divRev'); ?></a></li>
                        <li><a href="<?php echo $divisions_url; ?>" data-i18n="divBud"><?php echo t('divBud'); ?></a></li>
                        <li><a href="<?php echo $divisions_url; ?>" data-i18n="divAcc"><?php echo t('divAcc'); ?></a></li>
                        <li><a href="<?php echo $divisions_url; ?>" data-i18n="divFin"><?php echo t('divFin'); ?></a></li>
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

            <!-- Right Actions Cluster (Dedicated Language Dropdown) -->
            <div class="nav-right-cluster">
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
