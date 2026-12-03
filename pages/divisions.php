<?php
/**
 * Divisions Page Template - Trilingual Supported
 */
$lang = get_current_lang();
?>

<!-- MODERN GLASS BANNER -->
<div class="nwp-page-banner">
    <div class="nwp-page-banner-content">
        <div class="nwp-kicker" data-i18n="divPageKicker"><?php echo t('divPageKicker'); ?></div>
        <h1 class="nwp-page-title" data-i18n="divPageTitle"><?php echo t('divPageTitle'); ?></h1>
        <p class="nwp-page-desc" data-i18n="divPageDesc"><?php echo t('divPageDesc'); ?></p>
    </div>
</div>

<div class="nwp-inner-container">

    <!-- Division Filter: Desktop Tabs -->
    <div class="division-tabs-bar">
        <button type="button" class="div-tab-pill active" id="tab-all" onclick="filterDivisionView('all', this)">
            <span>🏛️</span> <span><?php echo $lang === 'en' ? 'All Divisions' : ($lang === 'ta' ? 'அனைத்து பிரிவுகள்' : 'සියලු අංශ'); ?></span>
        </button>
        <button type="button" class="div-tab-pill" id="tab-budget" onclick="filterDivisionView('budget', this)">
            <span>📊</span> <span><?php echo $lang === 'en' ? 'Budget Department' : ($lang === 'ta' ? 'வரவுசெலவுத் திட்டம்' : 'අයවැය දෙපාර්තමේන්තුව'); ?></span>
        </button>
        <button type="button" class="div-tab-pill" id="tab-revenue" onclick="filterDivisionView('revenue', this)">
            <span>💰</span> <span><?php echo $lang === 'en' ? 'Finance & Revenue' : ($lang === 'ta' ? 'நிதி மற்றும் வருமானம்' : 'මුදල් හා ආදායම්'); ?></span>
        </button>
        <button type="button" class="div-tab-pill" id="tab-accounts" onclick="filterDivisionView('accounts', this)">
            <span>📑</span> <span><?php echo $lang === 'en' ? 'Accounts & Payments' : ($lang === 'ta' ? 'கணக்குகள் & கொடுப்பனவுகள்' : 'ගිණුම් හා ගෙවීම්'); ?></span>
        </button>
        <button type="button" class="div-tab-pill" id="tab-audit" onclick="filterDivisionView('audit', this)">
            <span>🛡️</span> <span><?php echo $lang === 'en' ? 'Internal Audit' : ($lang === 'ta' ? 'உள் தணிக்கை' : 'අභ්‍යන්තර විගණන'); ?></span>
        </button>
    </div>

    <!-- Mobile Division Filter: Ultra-clean Custom Floating Glass Dropdown -->
    <div class="div-mobile-filter-wrap">
        <div class="nwp-custom-dd" id="divDropdown">
            <button type="button" class="nwp-custom-dd-btn" id="divDropdownTrigger" aria-expanded="false" aria-haspopup="listbox">
                <span class="nwp-custom-dd-left">
                    <span class="nwp-custom-dd-badge" id="divDropdownBadge">🏛️</span>
                    <span class="nwp-custom-dd-value" id="divDropdownSelected">
                        <span class="nwp-dd-text" id="divDropdownText"><?php echo $lang === 'en' ? 'All Divisions' : ($lang === 'ta' ? 'அனைத்து பிரிவுகள்' : 'සියලු අංශ'); ?></span>
                    </span>
                </span>
                <span class="nwp-custom-dd-chevron">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>
            </button>

            <!-- Dropdown Menu Popup -->
            <div class="nwp-custom-dd-menu" id="divDropdownMenu" role="listbox">
                <div class="nwp-custom-dd-header">
                    <span class="nwp-custom-dd-title"><?php echo $lang === 'en' ? 'Select Division' : ($lang === 'ta' ? 'பிரிவை தெரிவுசெய்க' : 'අංශය තෝරන්න'); ?></span>
                    <span class="nwp-custom-dd-count">5 <?php echo $lang === 'en' ? 'Divisions' : ($lang === 'ta' ? 'பிரிவுகள்' : 'අංශ'); ?></span>
                </div>
                <div class="nwp-custom-dd-items">
                    <div class="nwp-custom-dd-item active" data-dept="all" role="option" aria-selected="true" onclick="filterDivisionView('all')">
                        <div class="nwp-dd-item-left">
                            <span class="nwp-dd-item-icon">🏛️</span>
                            <div class="nwp-dd-item-meta">
                                <span class="nwp-dd-item-title"><?php echo $lang === 'en' ? 'All Divisions' : ($lang === 'ta' ? 'அனைத்து பிரிவுகள்' : 'සියලු අංශ'); ?></span>
                            </div>
                        </div>
                        <span class="nwp-dd-item-check">✓</span>
                    </div>

                    <div class="nwp-custom-dd-item" data-dept="budget" role="option" aria-selected="false" onclick="filterDivisionView('budget')">
                        <div class="nwp-dd-item-left">
                            <span class="nwp-dd-item-icon">📊</span>
                            <div class="nwp-dd-item-meta">
                                <span class="nwp-dd-item-title"><?php echo $lang === 'en' ? 'Budget Department' : ($lang === 'ta' ? 'வரவுசெலவுத் திட்டம்' : 'අයවැය දෙපාර්තමේන්තුව'); ?></span>
                            </div>
                        </div>
                        <span class="nwp-dd-item-check">✓</span>
                    </div>

                    <div class="nwp-custom-dd-item" data-dept="revenue" role="option" aria-selected="false" onclick="filterDivisionView('revenue')">
                        <div class="nwp-dd-item-left">
                            <span class="nwp-dd-item-icon">💰</span>
                            <div class="nwp-dd-item-meta">
                                <span class="nwp-dd-item-title"><?php echo $lang === 'en' ? 'Finance & Revenue' : ($lang === 'ta' ? 'நிதி மற்றும் வருமானம்' : 'මුදල් හා ආදායම්'); ?></span>
                            </div>
                        </div>
                        <span class="nwp-dd-item-check">✓</span>
                    </div>

                    <div class="nwp-custom-dd-item" data-dept="accounts" role="option" aria-selected="false" onclick="filterDivisionView('accounts')">
                        <div class="nwp-dd-item-left">
                            <span class="nwp-dd-item-icon">📑</span>
                            <div class="nwp-dd-item-meta">
                                <span class="nwp-dd-item-title"><?php echo $lang === 'en' ? 'Accounts & Payments' : ($lang === 'ta' ? 'கணக்குகள் & கொடுப்பனவுகள்' : 'ගිණුම් හා ගෙවීම්'); ?></span>
                            </div>
                        </div>
                        <span class="nwp-dd-item-check">✓</span>
                    </div>

                    <div class="nwp-custom-dd-item" data-dept="audit" role="option" aria-selected="false" onclick="filterDivisionView('audit')">
                        <div class="nwp-dd-item-left">
                            <span class="nwp-dd-item-icon">🛡️</span>
                            <div class="nwp-dd-item-meta">
                                <span class="nwp-dd-item-title"><?php echo $lang === 'en' ? 'Internal Audit' : ($lang === 'ta' ? 'உள் தணிக்கை' : 'අභ්‍යන්තර විගණන'); ?></span>
                            </div>
                        </div>
                        <span class="nwp-dd-item-check">✓</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Division 1: Budget Department -->
    <div id="budget" class="nwp-division-block">
        <div class="nwp-div-header">
            <div class="nwp-div-badge">01</div>
            <div>
                <h2 class="nwp-div-heading"><?php echo $lang === 'en' ? 'Budget Department' : ($lang === 'ta' ? 'வரவுசெலவுத் திட்டத் திணைக்களம்' : 'අයවැය දෙපාර්තමේන්තුව'); ?></h2>
                <div class="nwp-div-sub"><?php echo $lang === 'en' ? 'Annual estimates, appropriation statutes & resource allocation' : ($lang === 'ta' ? 'வருடாந்த மதிப்பீடுகள் மற்றும் நிதி ஒதுக்கீடுகள்' : 'වාර්ෂික ඇස්තමේන්තු, විසර්ජන ප්‍රඥප්ති හා ප්‍රතිපාදන කළමනාකරණය'); ?></div>
            </div>
        </div>
        <div class="nwp-div-content">
            <p style="margin-bottom: 14px; font-weight: 500;">
                <?php echo $lang === 'en' 
                    ? 'The Budget Division prepares and implements the annual financial plan of the North Western Provincial Council. Key responsibilities include:' 
                    : ($lang === 'ta' ? 'வரவுசெலவுத் திட்டப் பிரிவு வடமேல் மாகாண சபையின் வருடாந்த நிதித் திட்டத்தை தயாரித்து செயல்படுத்துகிறது:' : 'අයවැය අංශය මගින් වයඹ පළාත් සභාවේ වාර්ෂික මූල්‍ය සැලැස්ම සකස් කිරීම හා ක්‍රියාත්මක කිරීම සිදු කෙරේ. මෙහි ප්‍රධාන කාර්යයන්:'); ?>
            </p>
            <ul class="nwp-styled-list">
                <?php if ($lang === 'en'): ?>
                    <li>Calling, analyzing, and synthesizing annual budget estimates of provincial ministries and departments.</li>
                    <li>Drafting the Annual Appropriation Statute and facilitating its submission to the Provincial Council.</li>
                    <li>Investigating and granting approvals for supplementary estimates and resource reallocations (Virement Procedure).</li>
                    <li>Determining recurrent and capital expenditures and managing fund allocations.</li>
                    <li>Budget monitoring, fiscal data compilation, analysis, and inter-departmental budget discussions.</li>
                    <li>Aligning budgetary plans with national policy priorities and macroeconomic guidelines.</li>
                <?php elseif ($lang === 'ta'): ?>
                    <li>மாகாண அமைச்சுக்கள் மற்றும் திணைக்களங்களின் வருடாந்த வரவுசெலவுத் திட்ட மதிப்பீடுகளைப் பெறுதல் மற்றும் தொகுத்தல்.</li>
                    <li>வருடாந்த ஒதுக்கீட்டுச் சட்டத்தை வரைந்து மாகாண சபைக்கு சமர்ப்பித்தல்.</li>
                    <li>மேலதிக மதிப்பீடுகள் மற்றும் நிதிப் பரிமாற்றங்களை ஆய்வு செய்து ஒப்புதல் அளித்தல்.</li>
                    <li>மீளும் மற்றும் மூலதனச் செலவினங்களைத் தீர்மானித்தல் மற்றும் நிதியை நிர்வகித்தல்.</li>
                    <li>வரவுசெலவுத் திட்ட தரவு சேகரிப்பு, பகுப்பாய்வு மற்றும் வரவுசெலவுத் திட்டக் குழுக்கள்.</li>
                <?php else: ?>
                    <li>පළාත් අමාත්‍යාංශ හා දෙපාර්තමේන්තුවල වාර්ෂික අයවැය ඇස්තමේන්තු කැඳවීම, විශ්ලේෂණය හා සම්පාදනය.</li>
                    <li>වාර්ෂික විසර්ජන ප්‍රඥප්තිය කෙටුම්පත් කිරීම හා ගරු පළාත් සභාව වෙත ඉදිරිපත් කිරීමට කටයුතු සම්පාදනය.</li>
                    <li>පරිපූරක ඇස්තමේන්තු හා ප්‍රතිපාදන මාරු කිරීම් (Virement Procedure) විමර්ශනය හා අනුමැතිය ලබාදීම.</li>
                    <li>පුනරාවර්තන හා ප්‍රාග්ධන වියදම් තීරණය කිරීම හා මුදල් වෙන්කිරීම් කළමනාකරණය.</li>
                    <li>අයවැය කළමනාකරණය හා පාලනය, අයවැය දත්ත රැස් කිරීම හා විශ්ලේෂණය.</li>
                    <li>ජාතික ප්‍රතිපත්ති ප්‍රමුඛතා හා සැළසුම් තොරතුරු තබා ගැනීම.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Division 2: Finance & Revenue Department -->
    <div id="revenue" class="nwp-division-block">
        <div class="nwp-div-header">
            <div class="nwp-div-badge" style="background: var(--secondary-blue);">02</div>
            <div>
                <h2 class="nwp-div-heading"><?php echo $lang === 'en' ? 'Finance & Revenue Department' : ($lang === 'ta' ? 'நிதி மற்றும் வருமான திணைக்களம்' : 'මුදල් හා ආදායම් දෙපාර්තමේන්තුව'); ?></h2>
                <div class="nwp-div-sub"><?php echo $lang === 'en' ? 'Provincial revenue collection, treasury banking & cash flow management' : ($lang === 'ta' ? 'மாகாண வருவாய் சேகரிப்பு மற்றும் பண முகாமைத்துவம்' : 'පළාත් ආදායම් එකතුකිරීම්, බැංකු ගිණුම් හා මුදල් ලැබීම් පාලනය'); ?></div>
            </div>
        </div>
        <div class="nwp-div-content">
            <p style="margin-bottom: 14px; font-weight: 500;">
                <?php echo $lang === 'en' 
                    ? 'Maximizing provincial revenues and managing daily treasury disbursements and bank operations:' 
                    : ($lang === 'ta' ? 'மாகாண சபைக்கு வர வேண்டிய வருவாயை அதிகரிப்பதும் பணப்புழக்கத்தை நிர்வகிப்பதும் இதன் முக்கிய பொறுப்பாகும்:' : 'පළාත් සභාවට අයවිය යුතු ආදායම් උපරිම කරගැනීම සහ දෛනික මුදල් ලැබීම් කළමනාකරණය කිරීම මෙම අංශයේ මූලික වගකීමයි:'); ?>
            </p>
            <ul class="nwp-styled-list">
                <?php if ($lang === 'en'): ?>
                    <li>Supervision and monitoring of deed fees, court fines, stamp duty, and provincial tax revenues.</li>
                    <li>Treasury principal bank account operations and daily cash-flow management.</li>
                    <li>Revenue forecasting and formulation of revenue policy reforms.</li>
                    <li>Monthly performance review of provincial revenue collecting officers.</li>
                    <li>Formulation and revision of financial rules and delegated authorities.</li>
                <?php elseif ($lang === 'ta'): ?>
                    <li>பத்திரக் கட்டணங்கள், நீதிமன்ற அபராதங்கள் மற்றும் முத்திரை வரிகள் போன்ற வருவாயை மேற்பார்வையிடல்.</li>
                    <li>திறைசேரி பிரதான வங்கிக் கணக்கு நடவடிக்கைகள் மற்றும் பணப்புழக்க முகாமைத்துவம்.</li>
                    <li>வருவாய் மதிப்பீடுகள் மற்றும் வருவாய் அறிக்கைகளைத் தயாரித்தல்.</li>
                    <li>வருவாய் சேகரிக்கும் அதிகாரிகளின் மாதாந்த முன்னேற்றத்தை மதிப்பாய்வு செய்தல்.</li>
                <?php else: ?>
                    <li>ඔප්පු ගාස්තු, උසාවි දඩ හා වෙනත් පළාත් බදු ආදායම් එකතු කිරීම අධීක්ෂණය.</li>
                    <li>භාණ්ඩාගාර ප්‍රධාන බැංකු ගිණුම් මෙහෙයුම් හා දෛනික මුදල් ප්‍රවාහ කළමනාකරණය.</li>
                    <li>පළාත් ආදායම් පුරෝකථනය හා ආදායම් ප්‍රතිපත්ති සංශෝධන යෝජනා සකස් කිරීම.</li>
                    <li>ආදායම් එකතුකරන නිලධාරීන්ගේ මාසික ප්‍රගතිය සමාලෝචනය කිරීම.</li>
                    <li>මූල්‍ය රීති පැනවීම හා සංශෝධනය.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Division 3: Accounts & Payments Department -->
    <div id="accounts" class="nwp-division-block">
        <div class="nwp-div-header">
            <div class="nwp-div-badge" style="background: var(--gov-maroon);">03</div>
            <div>
                <h2 class="nwp-div-heading"><?php echo $lang === 'en' ? 'Accounts & Payments Department' : ($lang === 'ta' ? 'கணக்குகள் மற்றும் கொடுப்பனவுகள் திணைக்களம்' : 'ගිණුම් හා ගෙවීම් දෙපාර්තමේන්තුව'); ?></h2>
                <div class="nwp-div-sub"><?php echo $lang === 'en' ? 'Annual financial statements, monthly summaries & provincial payments' : ($lang === 'ta' ? 'வருடாந்த நிதி அறிக்கைகள் மற்றும் கொடுப்பனவுகள்' : 'වාර්ෂික මූල්‍ය ප්‍රකාශන, මාසික ගිණුම් සාරාංශ හා ගෙවීම්'); ?></div>
            </div>
        </div>
        <div class="nwp-div-content">
            <p style="margin-bottom: 14px; font-weight: 500;">
                <?php echo $lang === 'en' 
                    ? 'Maintaining comprehensive provincial accounts in strict adherence to public sector accounting standards:' 
                    : ($lang === 'ta' ? 'பொதுத்துறை கணக்கியல் தரநிலைகளுக்கு ஏற்ப மாகாணத்தின் அனைத்துக் கணக்குகளையும் பேணுதல்:' : 'රාජ්‍ය ගිණුම්කරණ ප්‍රමිතීන්ට අනුකූලව පළාතේ සමස්ත ගිණුම් නිසි පරිදි පවත්වා ගැනීම මෙම අංශය මගින් සිදු කරයි:'); ?>
            </p>
            <ul class="nwp-styled-list">
                <?php if ($lang === 'en'): ?>
                    <li>Preparation and submission of Annual Financial Statements of the NWPC to the Auditor General.</li>
                    <li>Preparation of monthly accounting summaries and forwarding to the General Treasury of Sri Lanka.</li>
                    <li>Advance accounts administration, staff loans, and public deposit accounts reconciliation.</li>
                    <li>Parliamentary and Provincial Public Accounts Committee (COPA) reporting.</li>
                    <li><strong>Provincial Motor Traffic Division:</strong> Issuance of Motor Vehicle Revenue Licenses and online e-Revenue licensing services.</li>
                <?php elseif ($lang === 'ta'): ?>
                    <li>வருடாந்த இறுதி நிதி அறிக்கைகளைத் தயாரித்து கணக்காய்வாளர் நாயகத்திற்கு சமர்ப்பித்தல்.</li>
                    <li>அனைத்து மாகாண செலவினங்கள் மீதான மாதாந்த கணக்கு சுருக்கங்களை தயாரித்து இலங்கை திறைசேரிக்கு அனுப்புதல்.</li>
                    <li>முன்பணக் கணக்குகள் மற்றும் பொது வைப்புக் கணக்குகளை நிர்வகித்தல்.</li>
                    <li><strong>மாகாண மோட்டார் வாகனப் பிரிவு:</strong> வாகன வருவாய் உரிமங்களை வழங்குதல் மற்றும் இணையவழி இ-வருவாய் உரிமச் சேவை.</li>
                <?php else: ?>
                    <li>වයඹ පළාත් සභාවේ වාර්ෂික අවසන් මූල්‍ය ප්‍රකාශන පිළියෙළ කිරීම හා විගණකාධිපති වෙත ඉදිරිපත් කිරීම.</li>
                    <li>සියලුම පළාත් වියදම් පිළිබඳ මාසික ගිණුම් සාරාංශ සකස් කිරීම හා ශ්‍රී ලංකා මහා භාණ්ඩාගාරය වෙත යොමු කිරීම.</li>
                    <li>අත්තිකාරම් ගිණුම් පාලනය, නිලධාරී ණය ගිණුම් හා තැන්පතු ගිණුම් නිරවුල් කිරීම්.</li>
                    <li>පාර්ලිමේන්තු හා පළාත් රාජ්‍ය ගිණුම් කාරක සභා (COPA) වාර්තාකරණ කටයුතු.</li>
                    <li><strong>පළාත් මෝටර් රථ අංශය:</strong> වාහන ආදායම් බලපත්‍ර නිකුත් කිරීම හා විද්‍යුත් ආදායම් බලපත්‍ර (e-Revenue License) සේවාව.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Division 4: Internal Audit & Finance Division -->
    <div id="audit" class="nwp-division-block">
        <div class="nwp-div-header">
            <div class="nwp-div-badge" style="background: #16A34A;">04</div>
            <div>
                <h2 class="nwp-div-heading"><?php echo $lang === 'en' ? 'Internal Audit & Finance Division' : ($lang === 'ta' ? 'உள் தணிக்கை மற்றும் நிதிப் பிரிவு' : 'මුදල් හා අභ්‍යන්තර විගණන අංශය'); ?></h2>
                <div class="nwp-div-sub"><?php echo $lang === 'en' ? 'Fiscal discipline, internal control reviews & operational efficiency' : ($lang === 'ta' ? 'நிதி ஒழுக்கம் மற்றும் உள் கட்டுப்பாட்டு பரிசோதனை' : 'මූල්‍ය විනය, අභ්‍යන්තර පාලන පරීක්ෂාව හා කාර්යක්ෂමතාව'); ?></div>
            </div>
        </div>
        <div class="nwp-div-content">
            <p style="margin-bottom: 14px; font-weight: 500;">
                <?php echo $lang === 'en' 
                    ? 'Ensuring effective utilization of state assets and adherence to financial protocols:' 
                    : ($lang === 'ta' ? 'அரசு வளங்கள் முறையாகப் பயன்படுத்தப்படுவதையும் நிதி விதிமுறைகளைப் பின்பற்றுவதையும் உறுதிசெய்தல்:' : 'රාජ්‍ය සම්පත් නිසි පරිදි භාවිතා වන්නේද යන්න සහ මූල්‍ය ක්‍රියාපටිපාටිය තහවුරු කිරීම මෙම අංශයේ කාර්යභාරයයි:'); ?>
            </p>
            <ul class="nwp-styled-list">
                <?php if ($lang === 'en'): ?>
                    <li>Continuous audit reviews of financial and inventory control systems across provincial institutions.</li>
                    <li>Follow-up and resolution of queries and reports issued by the Auditor General.</li>
                    <li>Advisory on preventative mechanisms against waste, corruption, and financial irregularities.</li>
                    <li>Conducting regular Audit & Management Committees (AMC).</li>
                <?php elseif ($lang === 'ta'): ?>
                    <li>மாகாண நிறுவனங்களின் நிதி மற்றும் சரக்கு கட்டுப்பாட்டு அமைப்புகளை தொடர்ச்சியாக பரிசோதித்தல்.</li>
                    <li>கணக்காய்வாளர் நாயகத்தின் வினவல்கள் மற்றும் கணக்காய்வு அறிக்கைகள் குறித்து பின்தொடர்தல்.</li>
                    <li>கணக்காய்வு மற்றும் முகாமைத்துவக் குழுக்களை (AMC) நடத்துதல்.</li>
                <?php else: ?>
                    <li>පළාත් සභා ආයතනවල මූල්‍ය හා තොග පාලන පද්ධතිවල ක්‍රියාකාරීත්වය නිරන්තර පරීක්ෂාවට ලක් කිරීම.</li>
                    <li>විගණකාධිපති දෙපාර්තමේන්තුවේ විමසුම් හා විගණන වාර්තා පිළිබඳ පසු විපරම් කිරීම.</li>
                    <li>ආයතනික දූෂණ හා නාස්තිය වැළැක්වීමේ ක්‍රමවේද හඳුන්වා දීම හා උපදෙස් ලබාදීම.</li>
                    <li>විගණන හා කළමනාකරණ කමිටු (Audit & Management Committees) නිතිපතා පැවැත්වීම.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

</div>

<script>
function filterDivisionView(deptId, btn) {
    document.querySelectorAll('.div-tab-pill').forEach(b => b.classList.remove('active'));
    if (btn) {
        btn.classList.add('active');
    } else {
        const found = document.getElementById('tab-' + deptId);
        if (found) found.classList.add('active');
    }

    // Sync Mobile Custom Dropdown
    document.querySelectorAll('#divDropdown .nwp-custom-dd-item').forEach(item => {
        const isMatch = item.getAttribute('data-dept') === deptId;
        item.classList.toggle('active', isMatch);
        item.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        if (isMatch) {
            const icon = item.querySelector('.nwp-dd-item-icon')?.textContent || '';
            const title = item.querySelector('.nwp-dd-item-title')?.textContent || '';
            const badgeEl = document.getElementById('divDropdownBadge');
            const textEl = document.getElementById('divDropdownText');
            if (badgeEl) badgeEl.textContent = icon;
            if (textEl) textEl.textContent = title;
        }
    });

    // Close mobile dropdown if open
    const dd = document.getElementById('divDropdown');
    const trigger = document.getElementById('divDropdownTrigger');
    if (dd) dd.classList.remove('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');

    const blocks = document.querySelectorAll('.nwp-division-block');
    blocks.forEach(block => {
        if (deptId === 'all' || block.id === deptId) {
            block.style.display = 'block';
            block.style.animation = 'none';
            block.offsetHeight; // trigger reflow
            block.style.animation = 'slideDownFade 0.35s cubic-bezier(0.16, 1, 0.3, 1)';
        } else {
            block.style.display = 'none';
        }
    });

    if (deptId !== 'all') {
        const target = document.getElementById(deptId);
        if (target) {
            setTimeout(() => {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 60);
        }
        if (history.replaceState) {
            history.replaceState(null, null, '#' + deptId);
        }
    } else {
        if (history.replaceState) {
            history.replaceState(null, null, window.location.pathname);
        }
    }
}

// Initialize mobile custom dropdown toggle
document.addEventListener('DOMContentLoaded', function() {
    const divTrigger = document.getElementById('divDropdownTrigger');
    const divDropdown = document.getElementById('divDropdown');
    if (divTrigger && divDropdown) {
        divTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = divDropdown.classList.toggle('is-open');
            divTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        document.addEventListener('click', function(e) {
            if (!divDropdown.contains(e.target)) {
                divDropdown.classList.remove('is-open');
                divTrigger.setAttribute('aria-expanded', 'false');
            }
        });
    }
});

function checkAndApplyHash() {
    const params = new URLSearchParams(window.location.search);
    const deptParam = params.get('dept') || params.get('division');
    let hash = window.location.hash.replace('#', '');
    const activeTarget = deptParam || hash;

    if (activeTarget && ['budget', 'revenue', 'accounts', 'audit'].includes(activeTarget)) {
        filterDivisionView(activeTarget);
    } else if (activeTarget === 'all') {
        filterDivisionView('all');
    }
}

// Check URL hash or query param on load & on hashchange
document.addEventListener('DOMContentLoaded', checkAndApplyHash);
window.addEventListener('hashchange', checkAndApplyHash);
</script>
