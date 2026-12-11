<?php
/**
 * About Us Page Template
 */
?>

<!-- MODERN GLASS BANNER -->
<div class="nwp-page-banner">
    <div class="nwp-page-banner-content">
        <div class="nwp-kicker" data-i18n="aboutKicker"><?php echo t('aboutKicker'); ?></div>
        <h1 class="nwp-page-title" data-i18n="aboutTitle"><?php echo t('aboutTitle'); ?></h1>
        <p class="nwp-page-desc" data-i18n="aboutDesc"><?php echo t('aboutDesc'); ?></p>
    </div>
</div>

<div class="nwp-inner-container">
    
    <!-- Institutional Introduction Card -->
    <div class="nwp-card-white nwp-about-intro-card" style="margin-bottom: 30px;">
        <div class="nwp-about-intro-header">
            <span class="nwp-about-intro-icon">🏛️</span>
            <h2 class="nwp-subhead nwp-about-intro-title" data-i18n="aboutIntroHead"><?php echo t('aboutIntroHead'); ?></h2>
        </div>
        <p class="nwp-about-intro-p" data-i18n="aboutIntroP1">
            <?php echo t('aboutIntroP1'); ?>
        </p>
        <p class="nwp-about-intro-p" style="margin: 0;" data-i18n="aboutIntroP2">
            <?php echo t('aboutIntroP2'); ?>
        </p>
    </div>

    <!-- Vision & Mission Dual Cards -->
    <div class="nwp-vision-mission-wrap" style="margin-bottom: 30px;">
        <div class="nwp-vm-card vision">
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

        <div class="nwp-vm-card mission">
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

    <!-- Key Objectives Card -->
    <div class="nwp-card-white nwp-objectives-card">
        <div class="nwp-objectives-header">
            <span class="nwp-objectives-icon">🎯</span>
            <h2 class="nwp-subhead nwp-objectives-title" data-i18n="aboutObjHead"><?php echo t('aboutObjHead'); ?></h2>
        </div>
        <ul class="nwp-styled-list">
            <li data-i18n="aboutObj1"><?php echo t('aboutObj1'); ?></li>
            <li data-i18n="aboutObj2"><?php echo t('aboutObj2'); ?></li>
            <li data-i18n="aboutObj3"><?php echo t('aboutObj3'); ?></li>
            <li data-i18n="aboutObj4"><?php echo t('aboutObj4'); ?></li>
            <li data-i18n="aboutObj5"><?php echo t('aboutObj5'); ?></li>
        </ul>
    </div>

</div>
