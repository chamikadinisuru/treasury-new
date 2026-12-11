<?php
/**
 * RTI Page Template
 */
$lang = get_current_lang();
?>

<!-- MODERN GLASS BANNER -->
<div class="nwp-page-banner">
    <div class="nwp-page-banner-content">
        <div class="nwp-kicker" data-i18n="rtiPageKicker"><?php echo t('rtiPageKicker'); ?></div>
        <h1 class="nwp-page-title" data-i18n="rtiPageTitle"><?php echo t('rtiPageTitle'); ?></h1>
        <p class="nwp-page-desc" data-i18n="rtiPageDesc"><?php echo t('rtiPageDesc'); ?></p>
    </div>
</div>

<div class="nwp-inner-container">

    <!-- Act Introduction -->
    <div class="nwp-card-white rti-intro-card" style="margin-bottom: 30px;">
        <h2 class="nwp-subhead" data-i18n="rtiIntroHead"><?php echo t('rtiIntroHead'); ?></h2>
        <p class="rti-intro-text" style="font-size: 1rem; line-height: 1.8; color: #334155;" data-i18n="rtiIntroP">
            <?php echo t('rtiIntroP'); ?>
        </p>
    </div>

    <!-- Officers Dual Grid -->
    <div class="rti-dual-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-bottom: 30px;">
        
        <!-- Information Officer -->
        <div class="nwp-card-white rti-officer-card">
            <h3 style="color: var(--primary-navy); margin: 0 0 10px 0; font-size: 1.25rem;" data-i18n="rtiOfficerHead"><?php echo t('rtiOfficerHead'); ?></h3>
            <p style="font-size: 0.9rem; color: #64748B; margin-bottom: 16px;" data-i18n="rtiOfficerSub"><?php echo t('rtiOfficerSub'); ?></p>
            
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">👤</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Name / Designation:' : ($lang === 'ta' ? 'பெயர் / பதவி:' : 'නම / තනතුර:'); ?></strong> 
                        <span><?php echo $lang === 'en' ? 'Deputy Chief Secretary (Finance)' : ($lang === 'ta' ? 'பிரதி தலைமைச் செயலாளர் (நிதி)' : 'නියෝජ්‍ය ප්‍රධාන ලේකම් (මූල්‍ය)'); ?></span>
                    </div>
                </div>
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">🏢</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Address:' : ($lang === 'ta' ? 'முகவரி:' : 'ලිපිනය:'); ?></strong> 
                        <span><?php echo t('addrVal'); ?></span>
                    </div>
                </div>
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">📞</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Telephone:' : ($lang === 'ta' ? 'தொலைபேசி:' : 'දුරකථන:'); ?></strong> 
                        <span><?php echo htmlspecialchars(get_site_setting('rti_officer_phone', '+94 (037) 222 3000 / +94 (037) 222 4501')); ?></span>
                    </div>
                </div>
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">✉️</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Email:' : ($lang === 'ta' ? 'மின்னஞ்சல்:' : 'විද්‍යුත් තැපෑල:'); ?></strong> 
                        <span><?php echo htmlspecialchars(get_site_setting('rti_officer_email', 'rti@treasurynwp.gov.lk')); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Designated Officer -->
        <div class="nwp-card-white rti-act-card">
            <h3 style="color: var(--primary-navy); margin: 0 0 10px 0; font-size: 1.25rem;" data-i18n="rtiDesigHead"><?php echo t('rtiDesigHead'); ?></h3>
            <p style="font-size: 0.9rem; color: #64748B; margin-bottom: 16px;" data-i18n="rtiDesigSub"><?php echo t('rtiDesigSub'); ?></p>
            
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">👤</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Name / Designation:' : ($lang === 'ta' ? 'பெயர் / பதவி:' : 'නම / තනතුර:'); ?></strong> 
                        <span><?php echo $lang === 'en' ? 'Director (Budget)' : ($lang === 'ta' ? 'பணிப்பாளர் (வரவுசெலவுத் திட்டம்)' : 'අධ්‍යක්ෂ (අයවැය)'); ?></span>
                    </div>
                </div>
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">🏢</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Address:' : ($lang === 'ta' ? 'முகவரி:' : 'ලිපිනය:'); ?></strong> 
                        <span><?php echo t('addrVal'); ?></span>
                    </div>
                </div>
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">📞</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Telephone:' : ($lang === 'ta' ? 'தொலைபேசி:' : 'දුරකථන:'); ?></strong> 
                        <span>+94 (037) 222 3005</span>
                    </div>
                </div>
                <div class="rti-contact-line">
                    <span class="rti-contact-icon">✉️</span>
                    <div>
                        <strong><?php echo $lang === 'en' ? 'Email:' : ($lang === 'ta' ? 'மின்னஞ்சல்:' : 'විද්‍යුත් තැපෑල:'); ?></strong> 
                        <span>treasurer@nw.gov.lk</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- RTI Downloads Section -->
    <?php
    $rti_downloads = function_exists('get_rti_downloads') ? get_rti_downloads() : [];
    ?>
    <div class="nwp-card-white">
        <h2 class="nwp-subhead" data-i18n="rtiDownloadsHead"><?php echo t('rtiDownloadsHead'); ?></h2>
        
        <?php if (!empty($rti_downloads)): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; margin-top: 15px;">
                <?php foreach ($rti_downloads as $rdl): 
                    $rdl_title = $rdl['title'];
                    if ($lang === 'si' && !empty($rdl['title_si'])) $rdl_title = $rdl['title_si'];
                    if ($lang === 'ta' && !empty($rdl['title_ta'])) $rdl_title = $rdl['title_ta'];
                    $rdl_file = !empty($rdl['file_path']) ? base_url($rdl['file_path']) : '';
                    if (empty($rdl_file)) continue;
                ?>
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 20px 22px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                    <div>
                        <strong style="color: var(--primary-navy); font-size: 1rem; display: block; margin-bottom: 4px;">
                            <?php echo htmlspecialchars($rdl['ref_no'] ? $rdl['ref_no'] . ' – ' : ''); ?><?php echo htmlspecialchars($rdl_title); ?>
                        </strong>
                        <div style="font-size: 0.85rem; color: #64748B;">
                            <?php echo htmlspecialchars($rdl['file_type'] ?? 'PDF'); ?> &bull; <?php echo htmlspecialchars($rdl['file_size'] ?? 'Document'); ?>
                            <?php if (!empty($rdl['issue_date'])): ?>
                                &bull; <?php echo date('Y-m-d', strtotime($rdl['issue_date'])); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <a class="nwp-btn nwp-btn-gold" style="font-size: 0.85rem; padding: 9px 20px; flex-shrink: 0;" href="<?php echo $rdl_file; ?>" target="_blank" download>
                        📥 <span data-i18n="downloadBtn"><?php echo t('downloadBtn'); ?></span>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 10px; padding: 32px 20px; text-align: center; margin-top: 15px; color: #64748B;">
                <span style="font-size: 2.2rem; display: block; margin-bottom: 8px;">📂</span>
                <p style="margin: 0; font-size: 0.95rem; font-weight: 600; color: #334155;">
                    <?php echo $lang === 'en' ? 'No RTI documents currently published for download.' : ($lang === 'ta' ? 'தற்போது பதிவிறக்கம் செய்ய RTI ஆவணங்கள் எதுவும் இல்லை.' : 'දැනට බාගත කිරීම සඳහා ප්‍රකාශිත RTI ලේඛන හෝ ආකෘති පත්‍ර නොමැත.'); ?>
                </p>
                <small style="display: block; margin-top: 6px; color: #94A3B8; font-size: 0.85rem;">
                    <?php echo $lang === 'en' ? 'Official application forms will appear here once published via the Department Admin Portal.' : ($lang === 'ta' ? 'திணைக்கள நிர்வாக போர்ட்டல் மூலம் வெளியிடப்பட்டவுடன் உத்தியோகபூர்வ படிவங்கள் இங்கு தோன்றும்.' : 'දෙපාර්‍තමේන්තු පරිපාලන පද්ධතිය මඟින් නව RTI ආකෘති පත්‍ර නිකුත් කළ පසු මෙහි දිස්වනු ඇත.'); ?>
                </small>
            </div>
        <?php endif; ?>
    </div>

</div>
