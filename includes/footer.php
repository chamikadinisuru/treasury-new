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
                <div class="nmf-map-card">
                    <div class="nmf-map-header">
                        <a href="https://maps.google.com/?q=North+Western+Provincial+Council+Complex+Kurunegala" target="_blank" rel="noopener" class="nmf-map-link">
                            Maps ↗
                        </a>
                        <span class="nmf-map-label">North Western Provincial Council...</span>
                    </div>
                    <div class="nmf-map-frame-wrap">
                        <iframe 
                            src="https://maps.google.com/maps?q=North%20Western%20Provincial%20Council%20Complex,%20Kurunegala&t=&z=14&ie=UTF8&iwloc=&output=embed" 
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
                            <span>+94 (037) 222 3000</span>
                        </div>
                        <div class="nmf-chip">
                            <span>✉️</span>
                            <span>treasury@nw.gov.lk</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Column 3 (Right): Quick Links with Colorful Banner Buttons -->
            <div class="nmf-col nmf-col-right">
                <h4 class="nmf-links-heading" data-i18n="footerQuickLinks"><?php echo t('footerQuickLinks'); ?></h4>
                <div class="nmf-portal-buttons">
                    <a href="http://www.nw.gov.lk" target="_blank" rel="noopener" class="nmf-portal-btn btn-orange">
                        <span data-i18n="btnProvPortal"><?php echo t('btnProvPortal'); ?></span>
                    </a>
                    <a href="http://www.governor.nw.gov.lk" target="_blank" rel="noopener" class="nmf-portal-btn btn-green">
                        <span data-i18n="btnGovOffice"><?php echo t('btnGovOffice'); ?></span>
                    </a>
                    <a href="#" class="nmf-portal-btn btn-yellow">
                        <span data-i18n="btnChiefMin"><?php echo t('btnChiefMin'); ?></span>
                    </a>
                    <a href="#" class="nmf-portal-btn btn-blue">
                        <span data-i18n="btnCouncilSec"><?php echo t('btnCouncilSec'); ?></span>
                    </a>
                    <a href="#" class="nmf-portal-btn btn-teal">
                        <span data-i18n="btnProvCab"><?php echo t('btnProvCab'); ?></span>
                    </a>
                    <a href="http://www.cs.nw.gov.lk" target="_blank" rel="noopener" class="nmf-portal-btn btn-purple">
                        <span data-i18n="btnChiefSec"><?php echo t('btnChiefSec'); ?></span>
                    </a>
                </div>
            </div>

        </div>
    </div>

    <!-- Social Icons & Citizen Call 1919 Bar -->
    <div class="nmf-social-row">
        <div class="nmf-social-icons">
            <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook" class="nmf-social-icon">f</a>
            <a href="https://twitter.com" target="_blank" rel="noopener" aria-label="Twitter" class="nmf-social-icon">𝕏</a>
            <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram" class="nmf-social-icon">📷</a>
            <a href="https://linkedin.com" target="_blank" rel="noopener" aria-label="LinkedIn" class="nmf-social-icon">in</a>
        </div>
        <div class="nmf-citizen-service">
            <span data-i18n="footerCitizenText"><?php echo t('footerCitizenText'); ?></span>
            <a href="tel:1919" class="nmf-call-pill">📞 Call 1919</a>
        </div>
    </div>

    <!-- Bottom Copyright Bar -->
    <div class="nmf-bottom-bar">
        <div class="nmf-bottom-container">
            <div class="nmf-copyright">
                <span data-i18n="footerCopy"><?php echo t('footerCopy'); ?></span>
            </div>
            <div class="nmf-admin-links">
                <?php if (isset($_SESSION['admin_user'])): ?>
                    <span class="nmf-admin-tag">👤 <?php echo htmlspecialchars($_SESSION['admin_user']['name']); ?></span>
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
$b_divisions_url = $f_is_home ? '#divisions'    : base_url('#divisions');
$b_downloads_url = $f_is_home ? '#downloads'    : base_url('downloads.php');
$b_rti_url       = $f_is_home ? '#rti'          : base_url('#rti');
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
                <stop offset="0%" stop-color="#081e38" stop-opacity="0.68"/>
                <stop offset="50%" stop-color="#0b2e54" stop-opacity="0.66"/>
                <stop offset="100%" stop-color="#0e4077" stop-opacity="0.62"/>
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

<!-- Interactive Scripts with auto-cache busting -->
<script src="<?php echo base_url('assets/js/main.js?v=' . filemtime(__DIR__ . '/../assets/js/main.js')); ?>"></script>
</body>
</html>
