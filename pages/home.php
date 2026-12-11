<?php
/**
 * Home Page Template
 * Organized strictly by Navigation Panel Structure:
 * 1. Home (Hero + Vision & Mission)
 * 2. Divisions (Core Treasury Departments)
 * 3. About Us (Executive Leadership & Mandate)
 * 4. Downloads (Latest Circulars & Rate Books)
 * 5. RTI Service (Right to Information)
 * 6. Contact Us (Hotline, Address & Inquiry)
 */
require_once __DIR__ . '/../includes/hero.php';
$lang = get_current_lang();
?>

<div class="nwp-inner-container">

    <!-- ==========================================================================
         SECTION 1: FEATURED DOWNLOADS & CIRCULARS (LATEST 3 RELEASES)
         Docked directly under Hero Section - Exact Reference Design
         ========================================================================== -->
    <section id="downloads" class="landing-section reveal-on-scroll" aria-label="Featured Downloads and Circulars">
        <?php
        $featured_downloads = get_featured_monthly_downloads(3);
        ?>

        <div class="nwp-featured-header">
            <div class="nwp-featured-title-wrap">
                <h2 class="nwp-featured-title" data-i18n="featuredDownloadsTitle"><?php echo t('featuredDownloadsTitle'); ?></h2>
                <span class="nwp-month-badge">
                    <span class="nwp-month-icon">📄</span>
                    <span data-i18n="featuredLatestBadge"><?php echo t('featuredLatestBadge'); ?></span>
                </span>
            </div>
            <div class="nwp-title-accent-line"></div>
            <p class="nwp-featured-desc" data-i18n="featuredDownloadsDesc"><?php echo t('featuredDownloadsDesc'); ?></p>
        </div>

        <div class="featured-downloads-slider-wrap" id="featuredDownloadsSliderWrap">
            <div class="featured-downloads-grid" id="featuredDownloadsGrid">
                <?php foreach ($featured_downloads as $index => $item): 
                    $is_current_month = (date('Y-m', strtotime($item['issue_date'])) === date('Y-m'));
                    $icon = (stripos($item['category'] ?? '', 'manual') !== false || stripos($item['title'] ?? '', 'manual') !== false) ? '📖' : '📜';
                    
                    // Multilingual Title & Division matching Treasury NWP
                    $doc_title = $item['title'];
                    if ($lang === 'si' && !empty($item['title_si'])) {
                        $doc_title = $item['title_si'];
                    } elseif ($lang === 'ta' && !empty($item['title_ta'])) {
                        $doc_title = $item['title_ta'];
                    } elseif ($lang === 'en' && !empty($item['title_en'])) {
                        $doc_title = $item['title_en'];
                    }

                    $division_name = $item['applicable'] ?? 'Budget Department';
                    if ($lang === 'si' && !empty($item['applicable_si'])) {
                        $division_name = $item['applicable_si'];
                    } elseif ($lang === 'ta' && !empty($item['applicable_ta'])) {
                        $division_name = $item['applicable_ta'];
                    } elseif ($lang === 'en' && !empty($item['applicable_en'])) {
                        $division_name = $item['applicable_en'];
                    }
                ?>
                    <div class="featured-download-card reveal-on-scroll reveal-delay-<?php echo ($index % 3) + 1; ?>" data-index="<?php echo $index; ?>">
                        <div>
                            <div class="featured-card-top">
                                <div class="featured-card-icon"><?php echo $icon; ?></div>
                                <div class="featured-card-heading">
                                    <h3 class="featured-card-title" data-i18n-dynamic="true" data-orig-text="<?php echo htmlspecialchars($item['title']); ?>">
                                        <?php echo htmlspecialchars($doc_title); ?>
                                        <?php if ($index === 0 || $is_current_month): ?>
                                            <span class="nwp-badge-new"><?php echo ($lang === 'si') ? 'නව' : (($lang === 'ta') ? 'புதிய' : 'NEW'); ?></span>
                                        <?php endif; ?>
                                    </h3>
                                </div>
                            </div>
                            <div class="featured-card-meta">
                                <span>🏛️</span>
                                <span data-i18n-dynamic="true" data-orig-text="<?php echo htmlspecialchars($item['applicable'] ?? ''); ?>"><?php echo htmlspecialchars($division_name); ?></span>
                                <span>•</span>
                                <span><?php echo htmlspecialchars($item['file_size'] ?: '2.4 MB'); ?></span>
                            </div>
                        </div>
                        <?php if (is_protected_download_category($item['category'] ?? '')): ?>
                            <a href="#" class="featured-card-btn" data-protected-doc="1" data-doc-id="<?php echo (int)$item['id']; ?>" data-doc-title="<?php echo htmlspecialchars($doc_title); ?>" onclick="return nwpOpenPinModal(this, event);">
                                <span>🔒 <?php echo t('downloadPdfBtn'); ?></span> <span>📄</span>
                            </a>
                        <?php else: ?>
                            <a href="<?php echo base_url($item['file_path']); ?>" target="_blank" class="featured-card-btn">
                                <span><?php echo t('downloadPdfBtn'); ?></span> <span>📄</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Mobile Carousel Indicators (Dots) -->
            <div class="featured-slider-dots" id="featuredSliderDots" aria-label="Downloads Carousel Dots">
                <?php foreach ($featured_downloads as $index => $item): ?>
                    <button type="button" class="featured-slider-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>" aria-label="Slide <?php echo $index + 1; ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="text-align: center; margin-top: 26px;">
            <a href="<?php echo base_url('downloads.php'); ?>" class="nwp-btn nwp-btn-maroon">
                <span>📁</span> <span data-i18n="viewAllCircularsBtn"><?php echo t('viewAllCircularsBtn'); ?></span>
            </a>
        </div>
    </section>

    <!-- ==========================================================================
         SECTION 2: DIVISIONS (Core Treasury Departments)
         ========================================================================== -->
    <section id="divisions" class="landing-section reveal-on-scroll" aria-label="Key Divisions">
        <div class="section-head">
            <div class="section-kicker" data-i18n="coreDeptKicker"><?php echo t('coreDeptKicker'); ?></div>
            <h2 class="section-title" data-i18n="coreDeptTitle"><?php echo t('coreDeptTitle'); ?></h2>
        </div>

        <div class="divisions-preview-grid">
            <div class="division-card reveal-on-scroll reveal-delay-1" id="card-accounts" style="cursor: pointer;" onclick="window.location.href='<?php echo base_url('divisions.php#accounts'); ?>'">
                <div class="division-icon">📑</div>
                <h3 class="division-title" data-i18n="dept3Title"><?php echo t('dept3Title'); ?></h3>
                <p class="division-desc" data-i18n="dept3Desc"><?php echo t('dept3Desc'); ?></p>
                <div class="division-action-wrap" style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 14px;">
                    <a href="<?php echo base_url('divisions.php#accounts'); ?>" class="division-link" onclick="event.stopPropagation();">
                        <span data-i18n="viewDetailsBtn"><?php echo t('viewDetailsBtn'); ?></span> ➔
                    </a>
                </div>
            </div>

            <div class="division-card reveal-on-scroll reveal-delay-2" id="card-revenue" style="cursor: pointer;" onclick="window.location.href='<?php echo base_url('divisions.php#revenue'); ?>'">
                <div class="division-icon">💰</div>
                <h3 class="division-title" data-i18n="dept2Title"><?php echo t('dept2Title'); ?></h3>
                <p class="division-desc" data-i18n="dept2Desc"><?php echo t('dept2Desc'); ?></p>
                <div class="division-action-wrap" style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 14px;">
                    <a href="<?php echo base_url('divisions.php#revenue'); ?>" class="division-link" onclick="event.stopPropagation();">
                        <span data-i18n="viewDetailsBtn"><?php echo t('viewDetailsBtn'); ?></span> ➔
                    </a>
                </div>
            </div>

            <div class="division-card reveal-on-scroll reveal-delay-3" id="card-budget" style="cursor: pointer;" onclick="window.location.href='<?php echo base_url('divisions.php#budget'); ?>'">
                <div class="division-icon">📊</div>
                <h3 class="division-title" data-i18n="dept1Title"><?php echo t('dept1Title'); ?></h3>
                <p class="division-desc" data-i18n="dept1Desc"><?php echo t('dept1Desc'); ?></p>
                <div class="division-action-wrap" style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 14px;">
                    <a href="<?php echo base_url('divisions.php#budget'); ?>" class="division-link" onclick="event.stopPropagation();">
                        <span data-i18n="viewDetailsBtn"><?php echo t('viewDetailsBtn'); ?></span> ➔
                    </a>
                </div>
            </div>
            <?php
            try {
                $extra_home_divs = $db->query("SELECT * FROM treasury_divisions WHERE link NOT IN ('divisions.php#budget', 'divisions.php#revenue', 'divisions.php#accounts') ORDER BY division_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($extra_home_divs as $ed):
                    $ed_slug = 'div-' . (int)$ed['id'];
                    if (!empty($ed['link']) && strpos($ed['link'], '#') !== false) {
                        $parsed_hash = trim(substr($ed['link'], strpos($ed['link'], '#') + 1));
                        if ($parsed_hash !== '') $ed_slug = preg_replace('/[^a-zA-Z0-9_-]/', '', $parsed_hash);
                    }
                    $ed_url = base_url('divisions.php#' . $ed_slug);
            ?>
            <div class="division-card reveal-on-scroll" id="card-<?php echo htmlspecialchars($ed_slug); ?>" style="cursor: pointer;" onclick="window.location.href='<?php echo htmlspecialchars($ed_url); ?>'">
                <div class="division-icon"><?php echo htmlspecialchars($ed['icon'] ?: '🏛️'); ?></div>
                <h3 class="division-title"><?php echo htmlspecialchars($ed['title']); ?></h3>
                <p class="division-desc"><?php echo htmlspecialchars($ed['description']); ?></p>
                <div class="division-action-wrap" style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 14px;">
                    <a href="<?php echo htmlspecialchars($ed_url); ?>" class="division-link" onclick="event.stopPropagation();">
                        <span data-i18n="viewDetailsBtn"><?php echo t('viewDetailsBtn'); ?></span> ➔
                    </a>
                </div>
            </div>
            <?php
                endforeach;
            } catch (Throwable $e) {}
            ?>
        </div>

        <div style="text-align: center; margin-top: 26px;">
            <a href="<?php echo base_url('divisions.php'); ?>" class="nwp-btn nwp-btn-maroon">
                <span>🏛️</span> <span data-i18n="viewAllDivisionsBtn"><?php echo $lang === 'en' ? 'Explore All Divisions' : ($lang === 'ta' ? 'அனைத்து பிரிவுகளையும் காண்க' : 'සියලු භාණ්ඩාගාර අංශ ගවේෂණය කරන්න'); ?></span> ➔
            </a>
        </div>


    </section>

    <!-- ==========================================================================
         SECTION 2: ABOUT US (Institutional Mandate, Vision, Objectives & Leadership)
         ========================================================================== -->
    <section id="about" class="landing-section leadership-section reveal-on-scroll" aria-label="About Us & Leadership">
        <div class="section-head">
            <div class="section-kicker" data-i18n="aboutUsKicker"><?php echo $lang === 'en' ? 'About Us' : ($lang === 'ta' ? 'எங்களை பற்றி' : 'අප පිළිබඳව'); ?></div>
            <h2 class="section-title" data-i18n="aboutUsTitle"><?php echo $lang === 'en' ? 'Vision, Mission, Mandate & Leadership' : ($lang === 'ta' ? 'பார்வை, பணி, நோக்கம் மற்றும் தலைமைத்துவம்' : 'දැක්ම, මෙහෙවර, ආයතනික අරමුණු හා නායකත්වය'); ?></h2>
        </div>

        <!-- Institutional Introduction Card -->
        <div class="nwp-card-white nwp-about-intro-card reveal-on-scroll">
            <div class="nwp-about-intro-header">
                <span class="nwp-about-intro-icon">🏛️</span>
                <h3 class="nwp-subhead nwp-about-intro-title" data-i18n="aboutIntroHead"><?php echo t('aboutIntroHead'); ?></h3>
            </div>
            <p class="nwp-about-intro-p" data-i18n="aboutIntroP1">
                <?php echo t('aboutIntroP1'); ?>
            </p>
            <p class="nwp-about-intro-p" style="margin: 0;" data-i18n="aboutIntroP2">
                <?php echo t('aboutIntroP2'); ?>
            </p>
        </div>

        <!-- Vision & Mission Dual Cards (Styled pixel-perfect to match reference design) -->
        <div class="nwp-vision-mission-wrap reveal-on-scroll">
            <div class="nwp-vm-card vision reveal-delay-1">
                <div class="nwp-vm-header">
                    <div class="nwp-vm-icon-wrap">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="6"/>
                            <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                        </svg>
                    </div>
                    <div>
                        <div class="nwp-vm-sub" data-i18n="ourVisionSub"><?php echo t('ourVisionSub'); ?></div>
                        <h3 class="nwp-vm-title" data-i18n="ourVisionTitle"><?php echo t('ourVisionTitle'); ?></h3>
                    </div>
                </div>
                <div class="nwp-vm-body">
                    <div class="nwp-vm-quote"><?php echo $lang === 'en' ? '"An Optimum Financial Management, a Developed Province."' : ($lang === 'ta' ? '"உகந்த நிதி முகாமைத்துவம், அபிவிருத்தியடைந்த மாகாணம்."' : '"ප්‍රශස්ත මූල්‍ය කළමනාකරණයක්, සංවර්‍ධිත පළාතක්."'); ?></div>
                    <p class="nwp-vm-desc"><?php echo $lang === 'en' ? 'Ensuring high quality, reliable, and equitable public financial services for all citizens in the North Western Province.' : ($lang === 'ta' ? 'வடமேல் மாகாணத்தின் அனைத்துக் குடிமக்களுக்கும் தரமான மற்றும் சமத்துவமான பொது நிதிச் சேவையை உறுதி செய்தல்.' : 'වයඹ පළාතේ සියලුම පුරවැසියන් උදෙසා ගුණාත්මක සහ සාධාරණ රාජ්‍ය මූල්‍ය සේවාවක් තහවුරු කිරීම.'); ?></p>
                </div>
            </div>

            <div class="nwp-vm-card mission reveal-delay-2">
                <div class="nwp-vm-header">
                    <div class="nwp-vm-icon-wrap">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m22 2-7 20-4-9-9-4Z"/>
                            <path d="M22 2 11 13"/>
                        </svg>
                    </div>
                    <div>
                        <div class="nwp-vm-sub" data-i18n="ourMissionSub"><?php echo t('ourMissionSub'); ?></div>
                        <h3 class="nwp-vm-title" data-i18n="ourMissionTitle"><?php echo t('ourMissionTitle'); ?></h3>
                    </div>
                </div>
                <div class="nwp-vm-body">
                    <p class="nwp-vm-desc" data-i18n="ourMissionText"><?php echo t('ourMissionText'); ?></p>
                </div>
            </div>
        </div>

        <!-- Key Strategic Objectives Card -->
        <div class="nwp-card-white nwp-objectives-card reveal-on-scroll">
            <div class="nwp-objectives-header">
                <span class="nwp-objectives-icon">🎯</span>
                <h3 class="nwp-subhead nwp-objectives-title" data-i18n="aboutObjHead"><?php echo t('aboutObjHead'); ?></h3>
            </div>
            <ul class="nwp-styled-list">
                <li data-i18n="aboutObj1"><?php echo t('aboutObj1'); ?></li>
                <li data-i18n="aboutObj2"><?php echo t('aboutObj2'); ?></li>
                <li data-i18n="aboutObj3"><?php echo t('aboutObj3'); ?></li>
                <li data-i18n="aboutObj4"><?php echo t('aboutObj4'); ?></li>
                <li data-i18n="aboutObj5"><?php echo t('aboutObj5'); ?></li>
            </ul>
        </div>

        <!-- Executive Leadership Subhead -->
        <div style="text-align: center; margin: 40px 0 24px 0;">
            <div class="section-kicker" data-i18n="execLeadershipKicker"><?php echo t('execLeadershipKicker'); ?></div>
            <h3 style="font-size: 1.45rem; font-weight: 700; color: #07192F; margin: 4px 0 0 0;" data-i18n="execLeadershipTitle"><?php echo t('execLeadershipTitle'); ?></h3>
        </div>

        <div class="leadership-grid">
            <div class="leader-card reveal-on-scroll reveal-delay-1">
                <img src="<?php echo base_url('uploads/2026/11/csnew.png'); ?>" alt="Chief Secretary" class="leader-photo">
                <h3 class="leader-name" data-i18n="leader1Name"><?php echo t('leader1Name'); ?></h3>
                <div class="leader-role" data-i18n="leader1Role"><?php echo t('leader1Role'); ?></div>
                <p class="leader-desc" data-i18n="leader1Desc"><?php echo t('leader1Desc'); ?></p>
            </div>

            <div class="leader-card reveal-on-scroll reveal-delay-2">
                <img src="<?php echo base_url('uploads/2026/11/dcs.jpg'); ?>" alt="Deputy Chief Secretary" class="leader-photo">
                <h3 class="leader-name" data-i18n="leader2Name"><?php echo t('leader2Name'); ?></h3>
                <div class="leader-role" data-i18n="leader2Role"><?php echo t('leader2Role'); ?></div>
                <p class="leader-desc" data-i18n="leader2Desc"><?php echo t('leader2Desc'); ?></p>
            </div>

            <div class="leader-card reveal-on-scroll reveal-delay-3">
                <img src="<?php echo base_url('uploads/2026/11/direc-2.jpg'); ?>" alt="Director Accounts" class="leader-photo">
                <h3 class="leader-name" data-i18n="leader4Name"><?php echo t('leader4Name'); ?></h3>
                <div class="leader-role" data-i18n="leader4Role"><?php echo t('leader4Role'); ?></div>
                <p class="leader-desc" data-i18n="leader4Desc"><?php echo t('leader4Desc'); ?></p>
            </div>

            <div class="leader-card reveal-on-scroll reveal-delay-4">
                <img src="<?php echo base_url('uploads/2026/11/direc-1.jpg'); ?>" alt="Director Revenue" class="leader-photo">
                <h3 class="leader-name" data-i18n="leader5Name"><?php echo t('leader5Name'); ?></h3>
                <div class="leader-role" data-i18n="leader5Role"><?php echo t('leader5Role'); ?></div>
                <p class="leader-desc" data-i18n="leader5Desc"><?php echo t('leader5Desc'); ?></p>
            </div>

            <div class="leader-card reveal-on-scroll reveal-delay-5">
                <img src="<?php echo base_url('uploads/2026/11/direc-budget.jpg'); ?>" alt="Director Budget" class="leader-photo">
                <h3 class="leader-name" data-i18n="leader3Name"><?php echo t('leader3Name'); ?></h3>
                <div class="leader-role" data-i18n="leader3Role"><?php echo t('leader3Role'); ?></div>
                <p class="leader-desc" data-i18n="leader3Desc"><?php echo t('leader3Desc'); ?></p>
            </div>
        </div>
    </section>

    <!-- ==========================================================================
         SECTION 4: RTI SERVICE (Right to Information Public Service)
         ========================================================================== -->
    <section id="rti" class="landing-section reveal-on-scroll" aria-label="RTI Service">
        <div class="section-head">
            <div class="section-kicker" data-i18n="rtiSectionKicker"><?php echo t('rtiSectionKicker'); ?></div>
            <h2 class="section-title" data-i18n="rtiSectionTitle"><?php echo t('rtiSectionTitle'); ?></h2>
        </div>

        <div class="rti-landing-grid">
            <!-- Left Card: Act & Applications -->
            <div class="nwp-card-white rti-act-card reveal-on-scroll reveal-delay-1">
                <div class="rti-badge">⚖️ Act No. 12 of 2016</div>
                <h3 class="nwp-subhead" style="margin-top: 10px;" data-i18n="rtiIntroHead"><?php echo t('rtiIntroHead'); ?></h3>
                <p style="font-size: 0.94rem; line-height: 1.7; color: #334155;" data-i18n="rtiIntroP">
                    <?php echo t('rtiIntroP'); ?>
                </p>
                <div class="rti-btn-group" style="margin-top: 20px; display: flex; gap: 12px; flex-wrap: wrap;">
                    <a href="<?php echo base_url('rti.php'); ?>" class="nwp-btn nwp-btn-gold">
                        <span>⚖️</span> <span><?php echo $lang === 'en' ? 'RTI Portal & Forms' : ($lang === 'ta' ? 'RTI போர்டல் மற்றும் படிவங்கள்' : 'RTI සේවාව හා ආකෘති පත්‍ර'); ?> ➔</span>
                    </a>
                    <?php
                    $home_rti_url = function_exists('get_latest_rti_file_url') ? get_latest_rti_file_url() : null;
                    if (!empty($home_rti_url)):
                    ?>
                    <a href="<?php echo $home_rti_url; ?>" target="_blank" download class="nwp-btn nwp-btn-outline" style="border-color: #0284C7; color: #0284C7;">
                        <span>📥</span> <span><?php echo $lang === 'en' ? 'Download RTI-01 Form' : ($lang === 'ta' ? 'RTI-01 படிவத்தைப் பதிவிறக்கவும்' : 'RTI-01 අයදුම්පත බාගත කරන්න'); ?></span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Card: Designated Information Officers -->
            <div class="nwp-card-white rti-officer-card reveal-on-scroll reveal-delay-2">
                <h3 style="color: var(--primary-navy); margin: 0 0 8px 0; font-size: 1.15rem;" data-i18n="rtiOfficerHead"><?php echo t('rtiOfficerHead'); ?></h3>
                <p style="font-size: 0.84rem; color: #64748B; margin-bottom: 14px;" data-i18n="rtiOfficerSub"><?php echo t('rtiOfficerSub'); ?></p>

                <div class="rti-contact-lines">
                    <div class="rti-contact-line">
                        <span class="rti-contact-icon">👤</span>
                        <div>
                            <strong><?php echo $lang === 'en' ? 'Designation:' : ($lang === 'ta' ? 'பதவி:' : 'තනතුර:'); ?></strong>
                            <span><?php echo $lang === 'en' ? 'Deputy Chief Secretary (Finance)' : ($lang === 'ta' ? 'பிரதி தலைமைச் செயலாளர் (நிதி)' : 'නියෝජ්‍ය ප්‍රධාන ලේකම් (මූල්‍ය)'); ?></span>
                        </div>
                    </div>
                    <div class="rti-contact-line">
                        <span class="rti-contact-icon">🏢</span>
                        <div>
                            <strong><?php echo $lang === 'en' ? 'Address:' : ($lang === 'ta' ? 'முகவரி:' : 'ලිපිනය:'); ?></strong>
                            <span data-i18n="addrVal"><?php echo t('addrVal'); ?></span>
                        </div>
                    </div>
                    <div class="rti-contact-line">
                        <span class="rti-contact-icon">📞</span>
                        <div>
                            <strong><?php echo $lang === 'en' ? 'Telephone:' : ($lang === 'ta' ? 'தொலைபேசி:' : 'දුරකථන:'); ?></strong>
                            <span>+94 (037) 222 3000 / +94 (037) 222 4501</span>
                        </div>
                    </div>
                    <div class="rti-contact-line">
                        <span class="rti-contact-icon">✉️</span>
                        <div>
                            <strong><?php echo $lang === 'en' ? 'Email:' : ($lang === 'ta' ? 'மின்னஞ்சல்:' : 'විද්‍යුත් තැපෑල:'); ?></strong>
                            <span>rti@treasurynwp.gov.lk</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==========================================================================
         SECTION 6: CONTACT US (Public Coordination, Hotline & Inquiry)
         ========================================================================== -->
    <section id="contact" class="landing-section reveal-on-scroll" aria-label="Contact Us">
        <div class="section-head">
            <div class="section-kicker" data-i18n="contactSectionKicker"><?php echo t('contactSectionKicker'); ?></div>
            <h2 class="section-title" data-i18n="contactSectionTitle"><?php echo t('contactSectionTitle'); ?></h2>
        </div>

        <div class="nwp-two-col-wrap">
            
            <!-- Left Column: Quick Info & Coordination Hotline -->
            <div class="nwp-card-white nwp-contact-glass-card reveal-on-scroll reveal-delay-1">
                <h3 class="nwp-subhead">
                    <span>📍</span> <span data-i18n="hotlineHeading"><?php echo t('hotlineHeading'); ?></span>
                </h3>

                <div class="nwp-contact-item">
                    <div class="nwp-contact-icon">🏢</div>
                    <div>
                        <div class="nwp-contact-label" data-i18n="addrLabel"><?php echo t('addrLabel'); ?></div>
                        <div class="nwp-contact-val" data-i18n="addrVal"><?php echo t('addrVal'); ?></div>
                    </div>
                </div>

                <div class="nwp-contact-item">
                    <div class="nwp-contact-icon">📞</div>
                    <div>
                        <div class="nwp-contact-label" data-i18n="phoneLabel"><?php echo t('phoneLabel'); ?></div>
                        <?php include __DIR__ . '/../includes/contact_phones_block.php'; ?>
                    </div>
                </div>

                <div class="nwp-contact-item">
                    <div class="nwp-contact-icon">📠</div>
                    <div>
                        <div class="nwp-contact-label" data-i18n="faxLabel"><?php echo t('faxLabel'); ?></div>
                        <div class="nwp-contact-val"><?php echo htmlspecialchars(get_site_setting('contact_fax', '+94 (037) 222 2345')); ?></div>
                    </div>
                </div>

                <div class="nwp-contact-item">
                    <div class="nwp-contact-icon">✉️</div>
                    <div>
                        <div class="nwp-contact-label" data-i18n="emailLabel"><?php echo t('emailLabel'); ?></div>
                        <div class="nwp-contact-val"><?php
                            $em1 = get_site_setting('contact_email', 'treasury@nw.gov.lk');
                            $em2 = get_site_setting('contact_email_secondary', 'info@treasurynwp.gov.lk');
                            echo htmlspecialchars($em2 !== '' ? ($em1 . ' / ' . $em2) : $em1);
                        ?></div>
                    </div>
                </div>

                <div class="nwp-contact-item">
                    <div class="nwp-contact-icon">⏰</div>
                    <div>
                        <div class="nwp-contact-label" data-i18n="hoursLabel"><?php echo t('hoursLabel'); ?></div>
                        <div class="nwp-contact-val" data-i18n="hoursVal"><?php echo t('hoursVal'); ?></div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Interactive Quick Inquiry Form -->
            <div class="nwp-card-white nwp-inquiry-glass-card reveal-on-scroll reveal-delay-2">
                <h3 class="nwp-subhead">
                    <span>✉️</span> <span><?php echo $lang === 'en' ? 'Send Citizen Inquiry' : ($lang === 'ta' ? 'விசாரணையை அனுப்பவும்' : 'මහජන විමසීමක් යොමු කරන්න'); ?></span>
                </h3>
                <p style="font-size: 0.85rem; color: #64748B; margin-bottom: 16px;">
                    <?php echo $lang === 'en' 
                        ? 'Submit your financial inquiries, feedback, or payment status requests directly to the Department.' 
                        : ($lang === 'ta' 
                            ? 'உங்கள் நிதி விசாரணைகள் அல்லது கோரிக்கைகளை நேரடியாக திணைக்களத்திற்கு சமர்ப்பிக்கவும்.' 
                            : 'ඔබගේ රාජ්‍ය මූල්‍ය විමසීම් හෝ පණිවිඩ සෘජුවම පළාත් භාණ්ඩාගාරය වෙත යොමු කරන්න.'); ?>
                </p>

                <div id="inquiryFeedback" style="display: none; padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 0.88rem;"></div>

                <form id="nwpInquiryForm">
                    <div class="form-row">
                        <div>
                            <label class="form-label"><?php echo $lang === 'en' ? 'Your Name *' : ($lang === 'ta' ? 'உங்கள் பெயர் *' : 'ඔබගේ නම *'); ?></label>
                            <input type="text" name="name" class="form-control" required placeholder="A.B. Perera">
                        </div>
                        <div>
                            <label class="form-label"><?php echo $lang === 'en' ? 'Email Address *' : ($lang === 'ta' ? 'மின்னஞ்சல் *' : 'විද්‍යුත් තැපෑල *'); ?></label>
                            <input type="email" name="email" class="form-control" required placeholder="name@domain.com">
                        </div>
                    </div>

                    <div class="form-row">
                        <div>
                            <label class="form-label"><?php echo $lang === 'en' ? 'Contact Phone' : ($lang === 'ta' ? 'தொலைபேசி' : 'දුරකථන අංකය'); ?></label>
                            <input type="text" name="phone" class="form-control" placeholder="07XXXXXXXX">
                        </div>
                        <div>
                            <label class="form-label"><?php echo $lang === 'en' ? 'Target Division' : ($lang === 'ta' ? 'பிரிவு' : 'අදාළ අංශය'); ?></label>
                            <select name="division" class="form-control">
                                <?php include __DIR__ . '/../includes/inquiry_division_options.php'; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?php echo $lang === 'en' ? 'Message / Inquiry *' : ($lang === 'ta' ? 'செய்தி *' : 'ඔබගේ විමසීම / පණිවිඩය *'); ?></label>
                        <textarea name="message" class="form-control" rows="3" required placeholder="<?php echo $lang === 'en' ? 'Please describe your inquiry...' : 'කරුණාකර ඔබගේ විමසීම ඇතුළත් කරන්න...'; ?>"></textarea>
                    </div>

                    <button type="submit" class="nwp-btn nwp-btn-gold" style="width: 100%; border: none; cursor: pointer; padding: 12px;">
                        <span>✉️</span> <span><?php echo $lang === 'en' ? 'Submit Inquiry' : ($lang === 'ta' ? 'விசாரணையை சமர்ப்பிக்கவும்' : 'විමසීම යොමු කරන්න'); ?></span>
                    </button>
                </form>
            </div>

        </div>
    </section>

</div>
