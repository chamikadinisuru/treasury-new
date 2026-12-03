<?php
/**
 * Contact Us Page Template
 */
$lang = get_current_lang();
?>

<!-- MODERN GLASS BANNER -->
<div class="nwp-page-banner">
    <div class="nwp-page-banner-content">
        <div class="nwp-kicker" data-i18n="contactPageKicker"><?php echo t('contactPageKicker'); ?></div>
        <h1 class="nwp-page-title" data-i18n="contactPageTitle"><?php echo t('contactPageTitle'); ?></h1>
        <p class="nwp-page-desc" data-i18n="contactPageDesc"><?php echo t('contactPageDesc'); ?></p>
    </div>
</div>

<div class="nwp-inner-container">

    <div class="nwp-two-col-wrap">
        
        <!-- Contact Details Card -->
        <div class="nwp-card-white nwp-contact-glass-card">
            <h2 class="nwp-subhead" data-i18n="contactOfficeHead"><?php echo t('contactOfficeHead'); ?></h2>
            <p style="font-size: 0.95rem; color: #475569; margin-bottom: 24px; line-height: 1.6;" data-i18n="contactOfficeIntro">
                <?php echo t('contactOfficeIntro'); ?>
            </p>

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
                    <div class="nwp-contact-val">+94 (037) 222 3000 / +94 (037) 222 4500</div>
                </div>
            </div>

            <div class="nwp-contact-item">
                <div class="nwp-contact-icon">📠</div>
                <div>
                    <div class="nwp-contact-label" data-i18n="faxLabel"><?php echo t('faxLabel'); ?></div>
                    <div class="nwp-contact-val">+94 (037) 222 2345</div>
                </div>
            </div>

            <div class="nwp-contact-item">
                <div class="nwp-contact-icon">✉️</div>
                <div>
                    <div class="nwp-contact-label" data-i18n="emailLabel"><?php echo t('emailLabel'); ?></div>
                    <div class="nwp-contact-val">treasury@nw.gov.lk / info@treasurynwp.gov.lk</div>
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

        <!-- Quick Message Form Card (Saves to MySQL) -->
        <div class="nwp-card-white nwp-inquiry-glass-card">
            <h2 class="nwp-subhead" data-i18n="contactFormHead"><?php echo t('contactFormHead'); ?></h2>
            
            <div id="inquiryFeedback" style="display: none; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; font-weight: 600;"></div>

            <form id="nwpInquiryForm">
                <div class="form-row">
                    <div>
                        <label class="form-label" data-i18n="formName"><?php echo t('formName'); ?> *</label>
                        <input type="text" name="name" class="form-control" required placeholder="<?php echo $lang === 'en' ? 'e.g. John Doe' : ($lang === 'ta' ? 'உதா: கே. ஏ. பெரேரா' : 'උදා: කේ. ඒ. පෙරේරා'); ?>">
                    </div>
                    <div>
                        <label class="form-label" data-i18n="formEmail"><?php echo t('formEmail'); ?> *</label>
                        <input type="email" name="email" class="form-control" required placeholder="name@example.com">
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label class="form-label" data-i18n="formPhone"><?php echo t('formPhone'); ?></label>
                        <input type="tel" name="phone" class="form-control" placeholder="07X XXXXXXX">
                    </div>
                    <div>
                        <label class="form-label" data-i18n="formDivision"><?php echo t('formDivision'); ?></label>
                        <select name="division" class="form-control">
                            <option value="General"><?php echo $lang === 'en' ? 'General Inquiries' : ($lang === 'ta' ? 'பொது விசாரணைகள்' : 'සාමාන්‍ය විමසීම්'); ?></option>
                            <option value="Budget"><?php echo $lang === 'en' ? 'Budget Department' : ($lang === 'ta' ? 'வரவுசெலவுத் திட்டம்' : 'අයවැය අංශය'); ?></option>
                            <option value="Revenue"><?php echo $lang === 'en' ? 'Revenue & Finance' : ($lang === 'ta' ? 'வருமானம் மற்றும் நிதி' : 'ආදායම් හා මුදල් අංශය'); ?></option>
                            <option value="Accounts"><?php echo $lang === 'en' ? 'Accounts & Payments' : ($lang === 'ta' ? 'கணக்குகள் மற்றும் கொடுப்பனவுகள்' : 'ගිණුම් හා ගෙවීම් අංශය'); ?></option>
                            <option value="Audit"><?php echo $lang === 'en' ? 'Internal Audit' : ($lang === 'ta' ? 'உள் தணிக்கை' : 'අභ්‍යන්තර විගණනය'); ?></option>
                            <option value="RTI"><?php echo $lang === 'en' ? 'Right to Information' : ($lang === 'ta' ? 'தகவல் அறியும் உரிமை' : 'තොරතුරු දැනගැනීමේ අයිතිය'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" data-i18n="formMessage"><?php echo t('formMessage'); ?> *</label>
                    <textarea name="message" class="form-control" rows="3" required placeholder="<?php echo $lang === 'en' ? 'Type your inquiry or message here...' : ($lang === 'ta' ? 'உங்கள் செய்தியை இங்கே உள்ளிடவும்...' : 'ඔබගේ පණිවිඩය මෙහි සටහන් කරන්න...'); ?>"></textarea>
                </div>

                <button type="submit" class="nwp-btn nwp-btn-gold" style="width: 100%; justify-content: center;" data-i18n="formSubmit">
                    <?php echo t('formSubmit'); ?>
                </button>
            </form>
        </div>

    </div>

    <!-- Map Full Width Section -->
    <div class="nwp-card-white" style="margin-top: 30px; padding: 16px;">
        <h3 class="nwp-subhead" style="margin-bottom: 14px;">
            <span>🗺️</span> <span data-i18n="mapHead"><?php echo t('mapHead'); ?></span>
        </h3>
        <iframe 
            src="https://maps.google.com/maps?q=North%20Western%20Provincial%20Council%20Complex,%20Kurunegala&t=&z=15&ie=UTF8&iwloc=&output=embed" 
            width="100%" 
            height="360" 
            style="border:0; border-radius: 8px;" 
            allowfullscreen="" 
            loading="lazy" 
            title="Location Map">
        </iframe>
    </div>

</div>

<style>
.inquiry-alert.success {
    background: #ECFDF5;
    color: #065F46;
    border: 1px solid #A7F3D0;
}
.inquiry-alert.error {
    background: #FEF2F2;
    color: #991B1B;
    border: 1px solid #FECACA;
}
</style>
