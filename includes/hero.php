<?php
/**
 * Hero Section Component
 */
$hero_base = base_url('assets/topbar/hero/');
$default_hero_slides = [
    'assets/topbar/hero/1.jpg',
    'assets/topbar/hero/2.jpg',
    'assets/topbar/hero/3.jpg',
    'assets/topbar/hero/4.jpg',
    'assets/topbar/hero/5.jpg',
    'assets/topbar/hero/6.jpg',
    'assets/topbar/hero/7.jpg',
    'assets/topbar/hero/8.jpg',
    'assets/topbar/hero/9.jpg',
];
$hero_slides = $default_hero_slides;
if (function_exists('get_site_setting')) {
    $saved_slides_json = get_site_setting('home_hero_slides', '');
    if ($saved_slides_json !== '') {
        $decoded = json_decode($saved_slides_json, true);
        if (is_array($decoded) && count($decoded) > 0) {
            $hero_slides = $decoded;
        }
    }
}
?>
<!-- FULL-SCREEN HERO SECTION WITH BACKGROUND SLIDESHOW & FOOTER NEWS LINE -->
<div id="section-home"></div>
<section class="search-header-section" id="hero-section" aria-label="Welcome Slideshow Header">
    
    <!-- Background Slider Carousel -->
    <div class="hero-bg-slider" id="hero-bg-slider" aria-hidden="true">
        <?php foreach ($hero_slides as $idx => $slide_rel): ?>
            <div class="hero-slide<?php echo $idx === 0 ? ' active' : ''; ?>" style="background-image: url('<?php echo htmlspecialchars(base_url(ltrim((string)$slide_rel, '/'))); ?>');"></div>
        <?php endforeach; ?>
    </div>

    <!-- Gradient Overlay -->
    <div class="hero-overlay"></div>

    <!-- Center Content -->
    <div class="hero-center-content">
        <div class="section-kicker" style="color: #ECAC58;" data-i18n="brandSub"><?php echo t('brandSub'); ?></div>
        <h1 class="hero-title" data-i18n="brandMain"><?php echo t('brandMain'); ?></h1>
        <p class="hero-tagline" data-i18n="heroTagline"><?php echo t('heroTagline'); ?></p>
        <div class="hero-buttons">
            <a href="#divisions" class="nwp-btn nwp-btn-gold">
                <span>🏛️</span> <span data-i18n="navDivisions"><?php echo t('navDivisions'); ?></span>
            </a>
            <a href="#downloads" class="nwp-btn nwp-btn-outline">
                <span>📥</span> <span data-i18n="navDownloads"><?php echo t('navDownloads'); ?></span>
            </a>
            <a href="#contact" class="nwp-btn nwp-btn-outline">
                <span>📞</span> <span data-i18n="navContact"><?php echo t('navContact'); ?></span>
            </a>
        </div>
    </div>

    <!-- Wave Transition Above Announcement Ticker -->
    <div class="nmf-wave-wrapper nwp-ticker-wave" aria-hidden="true">
        <svg class="nmf-waves" viewBox="0 0 1440 120" preserveAspectRatio="none">
            <path class="nmf-wave-layer-1" d="M0,32 C180,75 360,10 540,48 C720,86 900,15 1080,50 C1260,85 1380,25 1440,35 L1440,120 L0,120 Z"></path>
            <path class="nmf-wave-layer-2" d="M0,60 C200,20 380,90 580,55 C780,20 960,80 1140,45 C1280,20 1380,65 1440,55 L1440,120 L0,120 Z"></path>
            <path class="nmf-wave-layer-3" d="M0,85 C220,50 420,105 640,75 C860,45 1040,95 1220,70 C1340,55 1400,80 1440,75 L1440,120 L0,120 Z"></path>
        </svg>
    </div>

    <!-- News Line (Announcement Ticker) Directly Docked at Hero Footer -->
    <div class="announcement-ticker-section" aria-label="Latest Announcements">
        <div class="announcement-container">
            <div class="ticker-label">
                <span class="ticker-icon">📢</span>
                <span class="ticker-label-text" data-i18n="tickerLabel"><?php echo t('tickerLabel'); ?></span>
            </div>
            <div class="ticker-text-wrapper">
                <marquee behavior="scroll" direction="left" scrollamount="5" class="ticker-marquee" onmouseover="this.stop();" onmouseout="this.start();">
                    <span id="announcements-marquee-content" class="ticker-content-item" data-i18n="tickerMarquee">
                        <?php echo t('tickerMarquee'); ?>
                    </span>
                </marquee>
            </div>
        </div>
    </div>

</section>

<!-- Living Multi-Layer Wave Transition into Content Area -->
<div class="nmf-wave-wrapper nmf-wave-top" aria-hidden="true">
    <svg class="nmf-waves" viewBox="0 0 1440 120" preserveAspectRatio="none">
        <path class="nmf-wave-layer-1" d="M0,32 C180,75 360,10 540,48 C720,86 900,15 1080,50 C1260,85 1380,25 1440,35 L1440,120 L0,120 Z"></path>
        <path class="nmf-wave-layer-2" d="M0,60 C200,20 380,90 580,55 C780,20 960,80 1140,45 C1280,20 1380,65 1440,55 L1440,120 L0,120 Z"></path>
        <path class="nmf-wave-layer-3" d="M0,85 C220,50 420,105 640,75 C860,45 1040,95 1220,70 C1340,55 1400,80 1440,75 L1440,120 L0,120 Z"></path>
    </svg>
</div>
