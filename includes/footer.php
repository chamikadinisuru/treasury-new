<?php
/**
 * Global Footer Component
 */
$logo_url = base_url('assets/topbar/nwp-logo.png');
?>
<!-- OFFICIAL MODERN WAVE FOOTER -->
<footer id="nwp-modern-footer" class="nwp-modern-footer" aria-label="Official Footer">
    
    <!-- Fluid Multi-Layer Wave SVG Transition -->
    <div class="nmf-wave-wrapper nmf-footer-waves" aria-hidden="true">
        <svg class="nmf-waves" viewBox="0 0 1440 120" preserveAspectRatio="none">
            <path class="nmf-wave-layer-1" d="M0,32 C180,75 360,10 540,48 C720,86 900,15 1080,50 C1260,85 1380,25 1440,35 L1440,120 L0,120 Z"></path>
            <path class="nmf-wave-layer-2" d="M0,60 C200,20 380,90 580,55 C780,20 960,80 1140,45 C1280,20 1380,65 1440,55 L1440,120 L0,120 Z"></path>
            <path class="nmf-wave-layer-3" d="M0,85 C220,50 420,105 640,75 C860,45 1040,95 1220,70 C1340,55 1400,80 1440,75 L1440,120 L0,120 Z"></path>
        </svg>
    </div>

    <!-- Main Footer Body (3-Column Layout Matching Reference) -->
    <div class="nmf-content-body">
        <div class="nmf-container">
            
            <!-- Column 1 (Left): Brand, Address & Interactive Google Map -->
            <div class="nmf-col nmf-col-left">
                <div class="nmf-brand-header">
                    <img src="<?php echo $logo_url; ?>" alt="NWP Logo" class="nmf-brand-logo">
                    <div class="nmf-brand-text">
                        <h4 class="nmf-brand-title" data-i18n="footerBrandMain"><?php echo t('footerBrandMain'); ?></h4>
                        <span class="nmf-brand-sub" data-i18n="footerBrandSub"><?php echo t('footerBrandSub'); ?></span>
                    </div>
                </div>

                <div class="nmf-address-box">
                    <p class="nmf-addr-line" data-i18n="footerAddr1"><?php echo t('footerAddr1'); ?></p>
                    <p class="nmf-addr-line" data-i18n="footerAddr2"><?php echo t('footerAddr2'); ?></p>
                    <p class="nmf-addr-line" data-i18n="footerAddr3"><?php echo t('footerAddr3'); ?></p>
                </div>

                <!-- Google Map Preview Card -->
                <?php
                $site_cfg = function_exists('get_site_settings') ? get_site_settings() : [];
                $map_open = $site_cfg['map_open_url'] ?? 'https://maps.google.com/?q=North+Western+Provincial+Council+Complex+Kurunegala';
                $map_embed = $site_cfg['map_embed_url'] ?? 'https://maps.google.com/maps?q=North%20Western%20Provincial%20Council%20Complex,%20Kurunegala&t=&z=14&ie=UTF8&iwloc=&output=embed';
                ?>
                <div class="nmf-map-card">
                    <div class="nmf-map-header">
                        <a href="<?php echo htmlspecialchars($map_open); ?>" target="_blank" rel="noopener" class="nmf-map-link">
                            Maps ↗
                        </a>
                        <span class="nmf-map-label">North Western Provincial Council...</span>
                    </div>
                    <div class="nmf-map-frame-wrap">
                        <iframe 
                            src="<?php echo htmlspecialchars($map_embed); ?>" 
                            width="100%" 
                            height="110" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Provincial Treasury Location Map">
                        </iframe>
                    </div>
                </div>
            </div>

            <!-- Column 2 (Center): Slogan & Mission Message -->
            <div class="nmf-col nmf-col-center">
                <div class="nmf-center-box">
                    <h3 class="nmf-slogan" data-i18n="footerSlogan">
                        <?php echo t('footerSlogan'); ?>
                    </h3>
                    <p class="nmf-slogan-desc" data-i18n="footerDesc">
                        <?php echo t('footerDesc'); ?>
                    </p>
                    <div class="nmf-contact-chips">
                        <div class="nmf-chip">
                            <span>📞</span>
                            <span><?php echo htmlspecialchars($site_cfg['contact_phone'] ?? '+94 (037) 222 3000'); ?></span>
                        </div>
                        <div class="nmf-chip">
                            <span>✉️</span>
                            <span><?php echo htmlspecialchars($site_cfg['contact_email'] ?? 'treasury@nw.gov.lk'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Column 3 (Right): Quick Links with Colorful Banner Buttons -->
            <div class="nmf-col nmf-col-right">
                <h4 class="nmf-links-heading" data-i18n="footerQuickLinks"><?php echo t('footerQuickLinks'); ?></h4>
                <div class="nmf-portal-buttons">
                    <?php
                    $footer_lang = function_exists('get_current_lang') ? get_current_lang() : 'si';
                    $quick_links_decoded = json_decode((string)($site_cfg['footer_quick_links'] ?? ''), true);
                    if (is_array($quick_links_decoded) && count($quick_links_decoded) > 0):
                        $preset_bgs = [
                            'orange'  => 'btn-orange',
                            'green'   => 'btn-green',
                            'yellow'  => 'btn-yellow',
                            'blue'    => 'btn-blue',
                            'teal'    => 'btn-teal',
                            'purple'  => 'btn-purple',
                        ];
                        $extra_bgs = [
                            'crimson' => 'linear-gradient(135deg, #9F1239, #6B0F1A)',
                            'indigo'  => 'linear-gradient(135deg, #4F46E5, #3730A3)',
                        ];
                        foreach ($quick_links_decoded as $ql):
                            $q_url = trim((string)($ql['url'] ?? '#'));
                            if ($q_url === '') $q_url = '#';
                            $q_label = $ql['label_' . $footer_lang] ?? ($ql['label_en'] ?? ($ql['label_si'] ?? ($ql['label_ta'] ?? 'Link')));
                            $q_color = trim((string)($ql['color'] ?? 'orange'));
                            $q_class = $preset_bgs[$q_color] ?? '';
                            $q_style = '';
                            if ($q_class === '') {
                                if (isset($extra_bgs[$q_color])) {
                                    $q_style = 'background:' . $extra_bgs[$q_color] . ';';
                                } elseif (preg_match('/^#[0-9A-Fa-f]{3,8}$/', $q_color)) {
                                    $q_style = 'background:linear-gradient(135deg, ' . $q_color . ', ' . $q_color . 'dd);';
                                } else {
                                    $q_class = 'btn-orange';
                                }
                            }
                            $q_target = ($q_url !== '#') ? 'target="_blank" rel="noopener"' : '';
                    ?>
                        <a href="<?php echo htmlspecialchars($q_url); ?>" <?php echo $q_target; ?> class="nmf-portal-btn <?php echo htmlspecialchars($q_class); ?>"<?php echo $q_style ? ' style="' . htmlspecialchars($q_style) . '"' : ''; ?>>
                            <span><?php echo htmlspecialchars($q_label); ?></span>
                        </a>
                    <?php
                        endforeach;
                    else:
                    ?>
                        <a href="<?php echo htmlspecialchars($site_cfg['link_prov_portal'] ?? 'http://www.nw.gov.lk'); ?>" target="_blank" rel="noopener" class="nmf-portal-btn btn-orange">
                            <span data-i18n="btnProvPortal"><?php echo t('btnProvPortal'); ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($site_cfg['link_gov_office'] ?? 'http://www.governor.nw.gov.lk'); ?>" target="_blank" rel="noopener" class="nmf-portal-btn btn-green">
                            <span data-i18n="btnGovOffice"><?php echo t('btnGovOffice'); ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($site_cfg['link_chief_min'] ?? '#'); ?>" <?php echo (!empty($site_cfg['link_chief_min']) && $site_cfg['link_chief_min'] !== '#') ? 'target="_blank" rel="noopener"' : ''; ?> class="nmf-portal-btn btn-yellow">
                            <span data-i18n="btnChiefMin"><?php echo t('btnChiefMin'); ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($site_cfg['link_council_sec'] ?? '#'); ?>" <?php echo (!empty($site_cfg['link_council_sec']) && $site_cfg['link_council_sec'] !== '#') ? 'target="_blank" rel="noopener"' : ''; ?> class="nmf-portal-btn btn-blue">
                            <span data-i18n="btnCouncilSec"><?php echo t('btnCouncilSec'); ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($site_cfg['link_prov_cab'] ?? '#'); ?>" <?php echo (!empty($site_cfg['link_prov_cab']) && $site_cfg['link_prov_cab'] !== '#') ? 'target="_blank" rel="noopener"' : ''; ?> class="nmf-portal-btn btn-teal">
                            <span data-i18n="btnProvCab"><?php echo t('btnProvCab'); ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($site_cfg['link_chief_sec'] ?? 'http://www.cs.nw.gov.lk'); ?>" target="_blank" rel="noopener" class="nmf-portal-btn btn-purple">
                            <span data-i18n="btnChiefSec"><?php echo t('btnChiefSec'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <!-- Social Icons & Citizen Call 1919 Bar -->
    <?php
    $fb_url = trim((string)($site_cfg['social_facebook'] ?? ''));
    $wa_url = function_exists('nwp_format_whatsapp_url') ? nwp_format_whatsapp_url((string)($site_cfg['social_whatsapp'] ?? '')) : '';
    $tw_url = trim((string)($site_cfg['social_twitter'] ?? ''));
    $ig_url = trim((string)($site_cfg['social_instagram'] ?? ''));
    $li_url = trim((string)($site_cfg['social_linkedin'] ?? ''));
    $yt_url = trim((string)($site_cfg['social_youtube'] ?? ''));
    $hotline = trim((string)($site_cfg['citizen_hotline'] ?? '1919'));
    ?>
    <div class="nmf-social-row">
        <div class="nmf-social-icons">
            <?php if ($fb_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($fb_url); ?>" target="_blank" rel="noopener" aria-label="Facebook" title="Facebook" class="nmf-social-icon">f</a>
            <?php endif; ?>
            <?php if ($wa_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($wa_url); ?>" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp" class="nmf-social-icon" style="color:#25D366;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zm5.8 14.08c-.24.68-1.42 1.3-1.97 1.38-.52.08-1.18.11-1.91-.12-.44-.14-1-.33-1.72-.64-3.03-1.31-5-4.37-5.15-4.57-.15-.2-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.05-2.52.27-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.52.25.6.86 2.08.93 2.23.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.3.31-.13.61.18.3.78 1.29 1.68 2.09 1.15 1.03 2.12 1.35 2.42 1.5.3.15.48.13.66-.08.18-.2.76-.89.96-1.19.2-.3.4-.25.68-.15.28.1 1.77.83 2.07.98.3.15.5.23.58.35.08.13.08.73-.17 1.41z"/></svg>
                </a>
            <?php endif; ?>
            <?php if ($tw_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($tw_url); ?>" target="_blank" rel="noopener" aria-label="Twitter" title="X / Twitter" class="nmf-social-icon">𝕏</a>
            <?php endif; ?>
            <?php if ($ig_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($ig_url); ?>" target="_blank" rel="noopener" aria-label="Instagram" title="Instagram" class="nmf-social-icon">📷</a>
            <?php endif; ?>
            <?php if ($li_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($li_url); ?>" target="_blank" rel="noopener" aria-label="LinkedIn" title="LinkedIn" class="nmf-social-icon">in</a>
            <?php endif; ?>
            <?php if ($yt_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($yt_url); ?>" target="_blank" rel="noopener" aria-label="YouTube" title="YouTube" class="nmf-social-icon">▶</a>
            <?php endif; ?>
            <?php
            $custom_socials_raw = json_decode((string)($site_cfg['custom_social_links'] ?? '[]'), true);
            if (is_array($custom_socials_raw)):
                foreach ($custom_socials_raw as $cs):
                    $cs_name = trim((string)($cs['name'] ?? ''));
                    $cs_url  = trim((string)($cs['url'] ?? ''));
                    if ($cs_url === '') continue;
                    $hay = strtolower($cs_name . ' ' . $cs_url);
                    $cs_icon = '🌐';
                    if (str_contains($hay, 'tiktok')) {
                        $cs_icon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 0 0-.79-.05A6.34 6.34 0 0 0 3.15 15a6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.34-6.34V8.87a8.16 8.16 0 0 0 4.76 1.52v-3.4a4.85 4.85 0 0 1-1-.3z"/></svg>';
                    } elseif (str_contains($hay, 'telegram') || str_contains($hay, 't.me')) {
                        $cs_icon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/></svg>';
                    } elseif (str_contains($hay, 'threads')) {
                        $cs_icon = '@';
                    } elseif (str_contains($hay, 'github')) {
                        $cs_icon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56v-2.17c-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11 11 0 0 1 5.79 0c2.21-1.49 3.18-1.18 3.18-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.83 1.19 3.09 0 4.42-2.69 5.4-5.26 5.68.41.36.78 1.06.78 2.14v3.17c0 .31.21.68.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>';
                    } elseif (str_contains($hay, 'viber')) {
                        $cs_icon = '🟣';
                    } elseif (str_contains($hay, 'pinterest')) {
                        $cs_icon = '📌';
                    } elseif (str_contains($hay, 'discord')) {
                        $cs_icon = '💬';
                    } elseif (str_contains($hay, 'facebook') || str_contains($hay, 'fb.com')) {
                        $cs_icon = 'f';
                    } elseif (str_contains($hay, 'instagram')) {
                        $cs_icon = '📷';
                    } elseif (str_contains($hay, 'linkedin')) {
                        $cs_icon = 'in';
                    } elseif (str_contains($hay, 'youtube') || str_contains($hay, 'youtu.be')) {
                        $cs_icon = '▶';
                    } elseif (str_contains($hay, 'twitter') || str_contains($hay, 'x.com')) {
                        $cs_icon = '𝕏';
                    }
            ?>
                <a href="<?php echo htmlspecialchars($cs_url); ?>" target="_blank" rel="noopener" aria-label="<?php echo htmlspecialchars($cs_name ?: 'Social'); ?>" title="<?php echo htmlspecialchars($cs_name ?: $cs_url); ?>" class="nmf-social-icon"><?php echo $cs_icon; ?></a>
            <?php
                endforeach;
            endif;
            ?>
        </div>
        <div class="nmf-citizen-service">
            <span data-i18n="footerCitizenText"><?php echo t('footerCitizenText'); ?></span>
            <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $hotline)); ?>" class="nmf-call-pill">📞 Call <?php echo htmlspecialchars($hotline); ?></a>
        </div>
    </div>

    <!-- Bottom Copyright Bar -->
    <div class="nmf-bottom-bar">
        <div class="nmf-bottom-container">
            <div class="nmf-copyright">
                <span data-i18n="footerCopy"><?php echo t('footerCopy'); ?></span>
            </div>
            <div class="nmf-admin-links">
                <?php if (!empty($_SESSION['admin_user']) && is_array($_SESSION['admin_user'])): ?>
                    <span class="nmf-admin-tag">👤 <?php echo htmlspecialchars((string)($_SESSION['admin_user']['name'] ?? $_SESSION['admin_user']['username'] ?? 'Admin')); ?></span>
                    <a href="<?php echo base_url('admin/index.php'); ?>" class="nmf-admin-btn dashboard">📊 Dashboard</a>
                    <a href="<?php echo base_url('admin/logout.php'); ?>" class="nmf-admin-btn logout">🚪 Logout</a>
                <?php else: ?>
                    <a href="<?php echo base_url('admin/login.php'); ?>" class="nmf-admin-btn login">
                        <svg width="16" height="14" viewBox="0 0 640 512" fill="currentColor" style="flex-shrink: 0;" aria-hidden="true"><path d="M224 256c70.7 0 128-57.3 128-128S294.7 0 224 0 96 57.3 96 128s57.3 128 128 128zm-45.7 48C79.8 304 0 383.8 0 482.3 0 498.7 13.3 512 29.7 512H301c-6.8-19.4-10.7-40.3-10.7-62 0-31.4 8.7-60.8 23.8-86-29.3-37.1-74.4-60-125.8-60zm309.7 4.3l-128 56.9c-7.2 3.2-12 10.3-12 18.2v104.9c0 97.4 69.8 187.2 165.6 208.5 7.6 1.7 15.4 1.7 23 0 95.8-21.3 165.6-111.1 165.6-208.5V383.4c0-7.9-4.8-15-12-18.2l-128-56.9a43.5 43.5 0 0 0-34.2 0z"/></svg>
                        <span>Staff Portal</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>

<?php
$f_page = $current_page ?? 'home';
$f_is_home = ($f_page === 'home');
$b_home_url      = $f_is_home ? '#section-home' : base_url('');
$b_divisions_url = base_url('divisions.php');
$b_downloads_url = base_url('downloads.php');
$b_rti_url       = base_url('rti.php');
$b_contact_url   = $f_is_home ? '#contact'      : base_url('#contact');

$active_idx = 0;
if ($f_page === 'divisions') $active_idx = 1;
elseif ($f_page === 'downloads') $active_idx = 2;
elseif ($f_page === 'rti') $active_idx = 3;
elseif ($f_page === 'contact') $active_idx = 4;
?>
<!-- Mobile Floating Dock Curved Cutout Navigation Bar (Exact Reference Design Match) -->
<nav class="nwp-bottom-nav" id="nwp-bottom-nav" aria-label="Mobile Bottom Navigation">
    <!-- SVG Canvas for the Dynamic Curved Notch Cutout and White Contour Rim -->
    <svg class="nwp-bnav-svg-bg" id="nwp-bnav-svg-bg" preserveAspectRatio="none">
        <defs>
            <linearGradient id="nwpNavGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#420A13" stop-opacity="0.68"/>
                <stop offset="50%" stop-color="#5A101B" stop-opacity="0.66"/>
                <stop offset="100%" stop-color="#6E1320" stop-opacity="0.62"/>
            </linearGradient>
            <filter id="nwpGlowFilter" x="-20%" y="-20%" width="140%" height="140%">
                <feDropShadow dx="0" dy="8" stdDeviation="16" flood-color="#000000" flood-opacity="0.30"/>
            </filter>
        </defs>
        <!-- Dynamic Curved Path with Notch Scoop (Clear Frosted Glass Pill) -->
        <path id="nwp-bnav-path" fill="url(#nwpNavGrad)" stroke="rgba(255, 255, 255, 0.28)" stroke-width="1.2" filter="url(#nwpGlowFilter)" />
        <!-- White Scoop Contour Rim -->
        <path id="nwp-bnav-rim" fill="none" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round" />
    </svg>

    <!-- Floating Circular Button rising out of the scoop -->
    <div class="nwp-floating-circle" id="nwp-floating-circle">
        <span class="nwp-floating-icon" id="nwp-floating-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
        </span>
    </div>

    <div class="nwp-bnav-container">
        <ul class="nwp-bnav-list" id="nwp-bnav-list">
            <li class="nwp-bnav-item <?php echo $active_idx === 0 ? 'active' : ''; ?>" data-index="0" data-target="section-home">
                <a href="<?php echo $b_home_url; ?>" class="nwp-bnav-link" aria-label="<?php echo t('navHome'); ?>">
                    <span class="nwp-bnav-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                    </span>
                    <span class="nwp-bnav-text" data-i18n="navHome"><?php echo t('navHome'); ?></span>
                </a>
            </li>
            <li class="nwp-bnav-item <?php echo $active_idx === 1 ? 'active' : ''; ?>" data-index="1" data-target="divisions">
                <a href="<?php echo $b_divisions_url; ?>" class="nwp-bnav-link" aria-label="<?php echo t('navDivisions'); ?>">
                    <span class="nwp-bnav-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M12 1L2 6v2h20V6L12 1zm-7 9v9h2v-9H5zm5 0v9h2v-9h-2zm5 0v9h2v-9h-2zm5 0v9h2v-9h-2zM2 20v2h20v-2H2z"/></svg>
                    </span>
                    <span class="nwp-bnav-text" data-i18n="navDivisions"><?php echo t('navDivisions'); ?></span>
                </a>
            </li>
            <li class="nwp-bnav-item <?php echo $active_idx === 2 ? 'active' : ''; ?>" data-index="2" data-target="downloads">
                <a href="<?php echo $b_downloads_url; ?>" class="nwp-bnav-link" aria-label="<?php echo t('navDownloads'); ?>">
                    <span class="nwp-bnav-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
                    </span>
                    <span class="nwp-bnav-text" data-i18n="navDownloads"><?php echo t('navDownloads'); ?></span>
                </a>
            </li>
            <li class="nwp-bnav-item <?php echo $active_idx === 3 ? 'active' : ''; ?>" data-index="3" data-target="rti">
                <a href="<?php echo $b_rti_url; ?>" class="nwp-bnav-link" aria-label="<?php echo t('navRti'); ?>">
                    <span class="nwp-bnav-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
                    </span>
                    <span class="nwp-bnav-text" data-i18n="navRti"><?php echo t('navRti'); ?></span>
                </a>
            </li>
            <li class="nwp-bnav-item <?php echo $active_idx === 4 ? 'active' : ''; ?>" data-index="4" data-target="contact">
                <a href="<?php echo $b_contact_url; ?>" class="nwp-bnav-link" aria-label="<?php echo t('navContact'); ?>">
                    <span class="nwp-bnav-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M20.01 15.38c-1.23 0-2.42-.2-3.53-.56a.977.977 0 0 0-1.01.24l-2.2 2.2a15.053 15.053 0 0 1-6.59-6.59l2.2-2.21c.28-.26.36-.65.25-1.01A11.36 11.36 0 0 1 8.5 3.99c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1 0 9.39 7.61 17 17 17 .55 0 1-.45 1-1v-3.5c0-.55-.45-1-.99-1.11z"/></svg>
                    </span>
                    <span class="nwp-bnav-text" data-i18n="navContact"><?php echo t('navContact'); ?></span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<?php
$pin_lang = function_exists('get_current_lang') ? get_current_lang() : 'si';
$pin_title = $pin_lang === 'si' ? 'ආයතනික Unique Code ඇතුළත් කරන්න' : ($pin_lang === 'ta' ? 'நிறுவனத்தின் Unique Code ஐ உள்ளிடவும்' : 'Enter Institution Unique Code');
$pin_sub = $pin_lang === 'si' ? 'මෙම භාණ්ඩාගාර මුද්‍රිත ලේඛනය බාගත කිරීම සඳහා අදාළ ආයතනයට හිමි Unique Code එක ඇතුළත් කරන්න.' : ($pin_lang === 'ta' ? 'இந்த திறைசேரி அச்சு ஆவணத்தைப் பதிவிறக்க குறித்த நிறுவனத்திற்குரிய Unique Code ஐ உள்ளிடவும்.' : 'Please enter the authorized Unique Code assigned to the target institution to download this Treasury Print.');
$pin_placeholder = $pin_lang === 'si' ? 'උදා: LC-201-A7' : ($pin_lang === 'ta' ? 'எ.கா: LC-201-A7' : 'e.g. LC-201-A7');
$pin_cancel = $pin_lang === 'si' ? 'අවලංගු කරන්න' : ($pin_lang === 'ta' ? 'ரத்து செய்' : 'Cancel');
$pin_submit = $pin_lang === 'si' ? 'තහවුරු කර බාගත කරන්න' : ($pin_lang === 'ta' ? 'சரிபார்த்து பதிவிறக்கவும்' : 'Verify & Download');
$pin_err_empty = $pin_lang === 'si' ? 'කරුණාකර PIN අංකය ඇතුළත් කරන්න.' : ($pin_lang === 'ta' ? 'தயவுசெய்து PIN எண்ணை உள்ளிடவும்.' : 'Please enter the PIN.');
$pin_err_net = $pin_lang === 'si' ? 'සම්බන්ධතා දෝෂයකි. නැවත උත්සාහ කරන්න.' : ($pin_lang === 'ta' ? 'இணைப்புப் பிழை. மீண்டும் முயற்சிக்கவும்.' : 'Connection error. Please try again.');
?>
<!-- Treasury Print PIN Verification Modal -->
<div id="nwpPinModal" class="nwp-pin-backdrop" aria-hidden="true" data-endpoint="<?php echo htmlspecialchars(base_url('download_protected.php')); ?>" data-err-empty="<?php echo htmlspecialchars($pin_err_empty); ?>" data-err-net="<?php echo htmlspecialchars($pin_err_net); ?>">
    <div class="nwp-pin-dialog" role="dialog" aria-modal="true" aria-labelledby="nwpPinTitle">
        <button type="button" class="nwp-pin-close" onclick="nwpClosePinModal()" aria-label="Close">✕</button>
        <div class="nwp-pin-icon-wrap">🔒</div>
        <h3 id="nwpPinTitle" class="nwp-pin-title"><?php echo $pin_title; ?></h3>
        <p id="nwpPinDocTitle" class="nwp-pin-doc-name"></p>

        <!-- Mode Switcher: Registered Institution PIN vs Public User Email OTP -->
        <div class="nwp-dl-mode-tabs" role="tablist">
            <button type="button" id="nwpModeTabPin" class="nwp-dl-mode-tab active" onclick="nwpSwitchDlMode('pin')">
                <span>🏛️</span> <span><?php echo $pin_lang === 'si' ? 'ලියාපදිංචි ආයතන (PIN)' : ($pin_lang === 'ta' ? 'பதிவு நிறுவனம் (PIN)' : 'Institution PIN'); ?></span>
            </button>
            <button type="button" id="nwpModeTabPublic" class="nwp-dl-mode-tab" onclick="nwpSwitchDlMode('public')">
                <span>👤</span> <span><?php echo $pin_lang === 'si' ? 'මහජන බාගත කිරීම (Email OTP)' : ($pin_lang === 'ta' ? 'பொது பதிவிறக்கம் (OTP)' : 'Public User (Email OTP)'); ?></span>
            </button>
        </div>

        <!-- Mode 1: Institution PIN Form -->
        <div id="nwpDlPanelPin">
            <p class="nwp-pin-desc"><?php echo $pin_sub; ?></p>
            <form id="nwpPinForm" onsubmit="return nwpSubmitPinDownload(event);">
                <input type="hidden" id="nwpPinDocId" value="">
                <div class="nwp-pin-input-wrap">
                    <input type="password" id="nwpPinInput" class="nwp-pin-input" inputmode="text" autocomplete="off" placeholder="<?php echo htmlspecialchars($pin_placeholder); ?>" style="text-transform: uppercase; letter-spacing: 1.5px;" required>
                    <button type="button" id="nwpPinToggleBtn" class="nwp-pin-toggle" onclick="nwpTogglePinVisibility()" aria-label="Show PIN" aria-pressed="false" title="Show / Hide PIN">
                        <svg class="nwp-eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="nwp-eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
                <div id="nwpPinError" class="nwp-pin-error" role="alert"></div>
                <div class="nwp-pin-actions">
                    <button type="button" class="nwp-pin-btn-cancel" onclick="nwpClosePinModal()"><?php echo $pin_cancel; ?></button>
                    <button type="submit" id="nwpPinSubmitBtn" class="nwp-pin-btn-submit">📥 <span><?php echo $pin_submit; ?></span></button>
                </div>
            </form>
        </div>

        <!-- Mode 2: Public Unregistered User (Details + Email OTP) -->
        <div id="nwpDlPanelPublic" style="display:none;">
            <p class="nwp-pin-desc">
                <?php echo $pin_lang === 'si'
                    ? 'ලියාපදිංචි නොවූ පරිශීලකයින් සඳහා: ඔබගේ තොරතුරු ඇතුළත් කර Email වෙත ලැබෙන OTP කේතය තහවුරු කර බාගත කරන්න.'
                    : ($pin_lang === 'ta'
                        ? 'பதிவு செய்யாத பயனர்கள்: உங்கள் விவரங்களை உள்ளிட்டு Email OTP மூலம் பதிவிறக்கவும்.'
                        : 'Not registered in DB? Enter your details to receive a 6-digit verification OTP via email.'); ?>
            </p>

            <!-- Step 1: User Details Form -->
            <form id="nwpPubStep1Form" onsubmit="return nwpSendPublicOtp(event);">
                <div class="nwp-pub-grid">
                    <input type="text" id="nwpPubName" class="nwp-pub-input" placeholder="<?php echo $pin_lang === 'si' ? 'සම්පූර්‍ණ නම *' : ($pin_lang === 'ta' ? 'முழுப் பெயர் *' : 'Full Name *'); ?>" required>
                    <input type="text" id="nwpPubNic" class="nwp-pub-input" placeholder="<?php echo $pin_lang === 'si' ? 'ජා.හැ. අංකය (NIC) *' : ($pin_lang === 'ta' ? 'NIC எண் *' : 'NIC Number *'); ?>" required>
                    <input type="tel" id="nwpPubMobile" class="nwp-pub-input" placeholder="<?php echo $pin_lang === 'si' ? 'දුරකථන අංකය *' : ($pin_lang === 'ta' ? 'தொலைபேசி *' : 'Mobile No *'); ?>" required>
                    <input type="email" id="nwpPubEmail" class="nwp-pub-input" placeholder="<?php echo $pin_lang === 'si' ? 'විද්‍යුත් තැපෑල (Email) *' : ($pin_lang === 'ta' ? 'மின்னஞ்சல் *' : 'Email Address *'); ?>" required>
                </div>
                <div id="nwpPubStep1Error" class="nwp-pin-error" role="alert"></div>
                <div class="nwp-pin-actions">
                    <button type="button" class="nwp-pin-btn-cancel" onclick="nwpClosePinModal()"><?php echo $pin_cancel; ?></button>
                    <button type="submit" id="nwpPubSendBtn" class="nwp-pin-btn-submit">✉️ <span><?php echo $pin_lang === 'si' ? 'OTP කේතය එවන්න' : ($pin_lang === 'ta' ? 'OTP அனுப்பு' : 'Send OTP'); ?></span></button>
                </div>
            </form>

            <!-- Step 2: Enter 6-Digit Email OTP -->
            <form id="nwpPubStep2Form" style="display:none;" onsubmit="return nwpVerifyPublicOtp(event);">
                <div class="nwp-pub-otp-banner">
                    <div class="nwp-pub-otp-top">
                        <span id="nwpPubOtpSentMsg" class="nwp-pub-otp-msg"></span>
                        <button type="button" class="nwp-pub-change-btn" onclick="nwpResetPublicOtpStep()"><?php echo $pin_lang === 'si' ? 'වෙනස් කරන්න' : ($pin_lang === 'ta' ? 'மாற்று' : 'Change'); ?></button>
                    </div>
                    <div class="nwp-pub-otp-timer-row">
                        <span class="nwp-pub-otp-timer" id="nwpPubOtpTimer" data-expired-msg="<?php echo htmlspecialchars($pin_lang === 'si' ? 'OTP කේතය කල් ඉකුත් වී ඇත. නව කේතයක් ලබාගන්න.' : ($pin_lang === 'ta' ? 'OTP காலாவதியாகிவிட்டது. புதிய OTP பெறவும்.' : 'OTP expired. Please request a new code.')); ?>">⏱️ <span id="nwpPubOtpCountdown">05:00</span></span>
                        <button type="button" id="nwpPubResendBtn" class="nwp-pub-change-btn" onclick="nwpSendPublicOtp(event)" style="display:none;">🔄 <?php echo $pin_lang === 'si' ? 'නැවත එවන්න' : ($pin_lang === 'ta' ? 'மீண்டும் அனுப்பு' : 'Resend OTP'); ?></button>
                    </div>
                </div>
                <input type="text" id="nwpPubOtpInput" class="nwp-pin-input" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" style="text-align:center; letter-spacing:6px; font-weight:800; font-size:1.15rem;" required>
                <div id="nwpPubStep2Error" class="nwp-pin-error" role="alert"></div>
                <div class="nwp-pin-actions">
                    <button type="button" class="nwp-pin-btn-cancel" onclick="nwpResetPublicOtpStep()">← <?php echo $pin_lang === 'si' ? 'ආපසු' : ($pin_lang === 'ta' ? 'பின்' : 'Back'); ?></button>
                    <button type="submit" id="nwpPubVerifyBtn" class="nwp-pin-btn-submit">📥 <span><?php echo $pin_submit; ?></span></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$wa_float_url = ($wa_url ?? '') !== '' ? $wa_url : 'https://wa.me/94372223000';
?>
<a href="<?php echo htmlspecialchars($wa_float_url); ?>" target="_blank" rel="noopener" class="nwp-wa-float" aria-label="Chat on WhatsApp" title="WhatsApp">
    <svg viewBox="0 0 64 64" width="56" height="56" aria-hidden="true">
        <path fill="#FFFFFF" d="M32.4 4C17.2 4 4.8 16.3 4.8 31.4c0 5 1.4 9.8 3.9 14L4 60l15.1-4.5c4.1 2.2 8.7 3.4 13.3 3.4C47.6 58.9 60 46.6 60 31.4 60 16.3 47.6 4 32.4 4z"/>
        <path fill="#25D366" d="M32.4 9.2c-12.3 0-22.3 9.9-22.3 22.2 0 4.3 1.2 8.4 3.5 12l.5.8-2.3 8.4 8.7-2.3.8.5c3.4 2 7.2 3.1 11.1 3.1 12.3 0 22.3-9.9 22.3-22.2 0-12.3-10-22.5-22.3-22.5z"/>
        <path fill="#FFFFFF" d="M44.7 37.9c-.7-.3-4-2-4.6-2.2-.6-.2-1.1-.3-1.5.3-.5.7-1.7 2.2-2.1 2.7-.4.4-.8.5-1.5.2-.7-.3-2.9-1.1-5.5-3.4-2-1.8-3.4-4.1-3.8-4.7-.4-.7 0-1 .3-1.4.3-.3.7-.8 1-1.2.3-.4.4-.7.7-1.1.2-.5.1-.9-.1-1.2-.2-.3-1.5-3.6-2.1-5-.5-1.3-1.1-1.1-1.5-1.1h-1.3c-.5 0-1.2.2-1.8.9-.6.7-2.4 2.3-2.4 5.7 0 3.4 2.5 6.6 2.8 7.1.3.5 4.8 7.4 11.7 10.3 1.6.7 2.9 1.1 3.9 1.4 1.6.5 3.1.4 4.3.3 1.3-.2 4-1.6 4.6-3.2.6-1.6.6-2.9.4-3.2-.2-.3-.6-.5-1.3-.8z"/>
    </svg>
</a>

<?php
try {
    require_once __DIR__ . '/analytics.php';
    $analytics_db = isset($db) && $db instanceof PDO ? $db : get_db_connection();
    nwp_record_analytics_event($analytics_db, 'view', (string)($current_page ?? 'home'));
} catch (Throwable $e) {
    // Silent fail so analytics never blocks page rendering
}
?>
<script>
window.NWP_ANALYTICS = {
    endpoint: <?php echo json_encode(base_url('track_analytics.php')); ?>,
    page: <?php echo json_encode((string)($current_page ?? 'home')); ?>
};
</script>
<!-- Interactive Scripts with auto-cache busting -->
<script src="<?php echo base_url('assets/js/main.js?v=' . filemtime(__DIR__ . '/../assets/js/main.js')); ?>"></script>
</body>
</html>
