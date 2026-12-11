<?php
/**
 * Downloads Page Template
 */
$all_downloads = get_all_downloads();
?>

<!-- MODERN GLASS BANNER -->
<div class="nwp-page-banner">
    <div class="nwp-page-banner-content">
        <div class="nwp-kicker" data-i18n="dlPageKicker"><?php echo t('dlPageKicker'); ?></div>
        <h1 class="nwp-page-title" data-i18n="dlPageTitle"><?php echo t('dlPageTitle'); ?></h1>
        <p class="nwp-page-desc" data-i18n="dlPageDesc"><?php echo t('dlPageDesc'); ?></p>
    </div>
</div>

<div class="nwp-inner-container">

    <!-- SEARCH & FILTER TOOLBAR -->
    <div class="nwp-dl-toolbar">
        <div class="nwp-search-box-wrap">
            <span class="nwp-search-icon">🔍</span>
            <input id="nwpTableSearch" type="text" placeholder="<?php echo t('dlSearchPlaceholder'); ?>">
        </div>

        <?php 
        $db_categories = get_all_categories();
        $lang = get_current_lang();
        ?>

        <!-- Mobile Custom Category Filter Dropdown (Ultra-clean modern UI) -->
        <div class="nwp-mobile-filter-wrap">
            <div class="nwp-custom-dd" id="nwpCustomDropdown">
                <!-- Trigger Button -->
                <button type="button" class="nwp-custom-dd-btn" id="nwpDropdownTrigger" aria-expanded="false" aria-haspopup="listbox">
                    <span class="nwp-custom-dd-left">
                        <span class="nwp-custom-dd-badge">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                            </svg>
                        </span>
                        <span class="nwp-custom-dd-value" id="nwpDropdownSelected">
                            <span class="nwp-dd-icon">📂</span>
                            <span class="nwp-dd-text"><?php echo t('dlFilterAll'); ?> (All Categories)</span>
                        </span>
                    </span>
                    <span class="nwp-custom-dd-chevron">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </span>
                </button>

                <!-- Hidden select for form compatibility -->
                <select id="nwpCategorySelect" style="display: none;" aria-hidden="true">
                    <option value="all">all</option>
                    <?php foreach ($db_categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['category_key']); ?>"><?php echo htmlspecialchars($cat['category_key']); ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Dropdown Menu Sheet/List -->
                <div class="nwp-custom-dd-menu" id="nwpDropdownMenu" role="listbox">
                    <div class="nwp-custom-dd-header">
                        <span class="nwp-custom-dd-title">📂 Filter by Category</span>
                        <span class="nwp-custom-dd-count"><?php echo count($db_categories) + 1; ?> items</span>
                    </div>
                    <div class="nwp-custom-dd-items">
                        <!-- Option All -->
                        <div class="nwp-custom-dd-item active" data-value="all" role="option" aria-selected="true">
                            <div class="nwp-dd-item-left">
                                <span class="nwp-dd-item-icon">📂</span>
                                <div class="nwp-dd-item-meta">
                                    <span class="nwp-dd-item-title"><?php echo t('dlFilterAll'); ?> (All Categories)</span>
                                </div>
                            </div>
                            <span class="nwp-dd-item-check">✓</span>
                        </div>

                        <!-- Options for each category -->
                        <?php 
                        $rendered_keys_select = [];
                        foreach ($db_categories as $cat): 
                            $k = $cat['category_key'];
                            if (in_array($k, $rendered_keys_select)) continue;
                            $rendered_keys_select[] = $k;

                            $cat_title = $cat['name'];
                            if ($lang === 'si' && !empty($cat['name_si'])) {
                                $cat_title = $cat['name_si'];
                            } elseif ($lang === 'ta' && !empty($cat['name_ta'])) {
                                $cat_title = $cat['name_ta'];
                            }
                            $cat_icon = !empty($cat['icon']) ? $cat['icon'] : '📁';
                        ?>
                            <div class="nwp-custom-dd-item" data-value="<?php echo htmlspecialchars($k); ?>" role="option" aria-selected="false">
                                <div class="nwp-dd-item-left">
                                    <span class="nwp-dd-item-icon"><?php echo $cat_icon; ?></span>
                                    <div class="nwp-dd-item-meta">
                                        <span class="nwp-dd-item-title"><?php echo htmlspecialchars($cat_title); ?></span>
                                    </div>
                                </div>
                                <span class="nwp-dd-item-check">✓</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Filter Pills (Desktop & Tablet) -->
        <div id="nwpCategoryFilters" class="nwp-filter-pills">
            <button class="nwp-pill active" type="button" data-filter="all" data-i18n="dlFilterAll" onclick="return nwpSelectDownloadCategory(this, event);"><?php echo t('dlFilterAll'); ?></button>
            <?php 
            $rendered_keys = [];
            foreach ($db_categories as $cat): 
                $k = $cat['category_key'];
                if (in_array($k, $rendered_keys)) continue;
                $rendered_keys[] = $k;

                $cat_title = $cat['name'];
                if ($lang === 'si' && !empty($cat['name_si'])) {
                    $cat_title = $cat['name_si'];
                } elseif ($lang === 'ta' && !empty($cat['name_ta'])) {
                    $cat_title = $cat['name_ta'];
                }
                $cat_icon = !empty($cat['icon']) ? $cat['icon'] . ' ' : '📁 ';
            ?>
                <button class="nwp-pill" type="button" data-filter="<?php echo htmlspecialchars($k); ?>" onclick="return nwpSelectDownloadCategory(this, event);">
                    <span><?php echo $cat_icon; ?></span><span><?php echo htmlspecialchars($cat_title); ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <?php
        $curY = (int)date('Y');
        $tp_years = [];
        for ($y = $curY + 1; $y >= $curY - 10; $y--) {
            $tp_years[] = (string)$y;
        }
        foreach ($all_downloads as $dl_item) {
            if (strtolower(trim($dl_item['category'] ?? '')) === 'treasury_print' && !empty($dl_item['issue_date'])) {
                $y = date('Y', strtotime($dl_item['issue_date']));
                if ($y && !in_array($y, $tp_years, true)) {
                    $tp_years[] = $y;
                }
            }
        }
        rsort($tp_years);

        $tp_months = [
            '01' => ($lang === 'si' ? 'ජනවාරි' : ($lang === 'ta' ? 'ஜனவரி' : 'January')),
            '02' => ($lang === 'si' ? 'පෙබරවාරි' : ($lang === 'ta' ? 'பிப்ரவரி' : 'February')),
            '03' => ($lang === 'si' ? 'මාර්‍තු' : ($lang === 'ta' ? 'மார்ச்' : 'March')),
            '04' => ($lang === 'si' ? 'අප්‍රේල්' : ($lang === 'ta' ? 'ஏப்ரல்' : 'April')),
            '05' => ($lang === 'si' ? 'මැයි' : ($lang === 'ta' ? 'மே' : 'May')),
            '06' => ($lang === 'si' ? 'ජූනි' : ($lang === 'ta' ? 'ஜூன்' : 'June')),
            '07' => ($lang === 'si' ? 'ජූලි' : ($lang === 'ta' ? 'ஜூலை' : 'July')),
            '08' => ($lang === 'si' ? 'අගෝස්තු' : ($lang === 'ta' ? 'ஆகஸ்ட்' : 'August')),
            '09' => ($lang === 'si' ? 'සැප්තැම්බර්' : ($lang === 'ta' ? 'செப்டம்பர்' : 'September')),
            '10' => ($lang === 'si' ? 'ඔක්තෝබර්' : ($lang === 'ta' ? 'அக்டோபர்' : 'October')),
            '11' => ($lang === 'si' ? 'නොවැම්බර්' : ($lang === 'ta' ? 'நவம்பர்' : 'November')),
            '12' => ($lang === 'si' ? 'දෙසැම්බර්' : ($lang === 'ta' ? 'டிசம்பர்' : 'December')),
        ];
        $tp_institutions = get_all_treasury_institutions();
        ?>
        <!-- Treasury Print Institution, Month & Year Filter Bar (Shown when Treasury Print is active) -->
        <div id="nwpTreasuryDateFilter" class="nwp-date-filter-bar" style="display: none;">
            <div class="nwp-date-filter-label">
                <span>🗓️</span>
                <span><?php echo $lang === 'si' ? 'ආයතනය, වර්‍ෂය සහ මාසය අනුව පෙරහන් කරන්න:' : ($lang === 'ta' ? 'நிறுவனம், ஆண்டு மற்றும் மாதத்தின் அடிப்படையில் வடிகட்டவும்:' : 'Filter by Institution, Year & Month:'); ?></span>
            </div>
            <div class="nwp-date-select-group">
                <select id="nwpFilterInstitution" class="nwp-date-select nwp-inst-select" aria-label="Filter by Institution">
                    <option value="all"><?php echo $lang === 'si' ? '🏛️ සියලු ආයතන' : ($lang === 'ta' ? '🏛️ அனைத்து நிறுவனங்களும்' : '🏛️ All Institutions'); ?></option>
                    <?php foreach ($tp_institutions as $inst): ?>
                        <option value="<?php echo htmlspecialchars($inst['inst_code']); ?>"><?php echo htmlspecialchars($inst['inst_code'] . ' - ' . get_localized_institution_name($inst, $lang)); ?></option>
                    <?php endforeach; ?>
                </select>
                <!-- Mobile Custom Institution Dropdown (Wraps long names inside mobile screen) -->
                <div class="nwp-inst-mobile-wrap">
                    <?php $inst_all_label = $lang === 'si' ? 'සියලු ආයතන' : ($lang === 'ta' ? 'அனைத்து நிறுவனங்களும்' : 'All Institutions'); ?>
                    <div class="nwp-custom-dd" id="nwpInstDropdown" data-default-label="<?php echo htmlspecialchars($inst_all_label); ?>">
                        <button type="button" class="nwp-custom-dd-btn" id="nwpInstTrigger" aria-expanded="false" aria-haspopup="listbox">
                            <span class="nwp-custom-dd-left">
                                <span class="nwp-custom-dd-badge">🏛️</span>
                                <span class="nwp-custom-dd-value" id="nwpInstSelected">
                                    <span class="nwp-dd-text"><?php echo htmlspecialchars($inst_all_label); ?></span>
                                </span>
                            </span>
                            <span class="nwp-custom-dd-chevron">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </span>
                        </button>
                        <div class="nwp-custom-dd-menu" role="listbox">
                            <div class="nwp-custom-dd-item active" data-value="all" role="option" aria-selected="true">
                                <div class="nwp-dd-item-left">
                                    <span class="nwp-dd-item-icon">🏛️</span>
                                    <div class="nwp-dd-item-meta">
                                        <span class="nwp-dd-item-title"><?php echo htmlspecialchars($inst_all_label); ?></span>
                                    </div>
                                </div>
                                <span class="nwp-dd-item-check">✓</span>
                            </div>
                            <?php foreach ($tp_institutions as $inst): ?>
                                <div class="nwp-custom-dd-item" data-value="<?php echo htmlspecialchars($inst['inst_code']); ?>" role="option" aria-selected="false">
                                    <div class="nwp-dd-item-left">
                                        <span class="nwp-dd-item-icon" style="font-size:0.72rem; font-weight:800; color:#0284C7;"><?php echo htmlspecialchars($inst['inst_code']); ?></span>
                                        <div class="nwp-dd-item-meta">
                                            <span class="nwp-dd-item-title"><?php echo htmlspecialchars(get_localized_institution_name($inst, $lang)); ?></span>
                                        </div>
                                    </div>
                                    <span class="nwp-dd-item-check">✓</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <select id="nwpFilterYear" class="nwp-date-select" aria-label="Filter by Year">
                    <option value="all"><?php echo $lang === 'si' ? 'සියලු වර්‍ෂ' : ($lang === 'ta' ? 'அனைத்து ஆண்டுகளும்' : 'All Years'); ?></option>
                    <?php foreach ($tp_years as $yr): ?>
                        <option value="<?php echo htmlspecialchars($yr); ?>"><?php echo htmlspecialchars($yr); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="nwpFilterMonth" class="nwp-date-select" aria-label="Filter by Month">
                    <option value="all"><?php echo $lang === 'si' ? 'සියලු මාස' : ($lang === 'ta' ? 'அனைத்து மாதங்களும்' : 'All Months'); ?></option>
                    <?php foreach ($tp_months as $mKey => $mName): ?>
                        <option value="<?php echo $mKey; ?>"><?php echo htmlspecialchars($mName); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="nwpDateFilterReset" class="nwp-date-reset-btn" title="Reset Date Filter">↺</button>
            </div>
        </div>
    </div>

    <!-- MAIN DOWNLOADS MASTER TABLE (CONNECTED TO MYSQL) -->
    <div class="nwp-table-card">
        <div class="nwp-table-responsive">
            <table id="nwpMasterTable" class="nwp-master-table">
                <thead>
                    <tr>
                        <th class="nwp-th-ref" style="width: 150px;" data-i18n="dlColRef"><?php echo t('dlColRef'); ?></th>
                        <th class="nwp-th-title" data-i18n="dlColTitle"><?php echo t('dlColTitle'); ?></th>
                        <th class="nwp-th-app" style="width: 220px;" data-i18n="dlColApp"><?php echo t('dlColApp'); ?></th>
                        <th class="nwp-th-date" style="width: 120px;" data-i18n="dlColDate"><?php echo t('dlColDate'); ?></th>
                        <th class="nwp-th-action" style="width: 185px; text-align: center;" data-i18n="dlColAction"><?php echo t('dlColAction'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_downloads)): ?>
                        <?php 
                        $lang = get_current_lang();
                        foreach ($all_downloads as $dl): 
                            $badge_class = 'circular';
                            if ($dl['category'] === 'formats' || $dl['category'] === 'form') $badge_class = 'form';
                            if ($dl['category'] === 'payment') $badge_class = 'voucher';
                            if ($dl['category'] === 'prints' || $dl['category'] === 'manual' || $dl['category'] === 'rate_book') $badge_class = 'prints';
                            if ($dl['category'] === 'rti') $badge_class = 'rti';

                            $raw_cat = strtolower(trim($dl['category'] ?? ''));
                            $cat_slug = htmlspecialchars($raw_cat);
                            if ($raw_cat === 'rate_book' || $raw_cat === 'manual' || $raw_cat === 'prints') {
                                $cat_slug = 'prints rate_book manual';
                            } elseif ($raw_cat === 'form' || $raw_cat === 'formats') {
                                $cat_slug = 'formats form';
                            } elseif ($raw_cat === 'rti') {
                                $cat_slug = 'formats rti';
                            }

                            $doc_title = $dl['title'];
                            if ($lang === 'si' && !empty($dl['title_si'])) {
                                $doc_title = $dl['title_si'];
                            } elseif ($lang === 'ta' && !empty($dl['title_ta'])) {
                                $doc_title = $dl['title_ta'];
                            } elseif ($lang === 'en' && !empty($dl['title_en'])) {
                                $doc_title = $dl['title_en'];
                            }

                            $division_name = $dl['applicable'];
                            if ($lang === 'si' && !empty($dl['applicable_si'])) {
                                $division_name = $dl['applicable_si'];
                            } elseif ($lang === 'ta' && !empty($dl['applicable_ta'])) {
                                $division_name = $dl['applicable_ta'];
                            } elseif ($lang === 'en' && !empty($dl['applicable_en'])) {
                                $division_name = $dl['applicable_en'];
                            }
                            $issue_ts = !empty($dl['issue_date']) ? strtotime($dl['issue_date']) : false;
                            $doc_year = $issue_ts ? date('Y', $issue_ts) : '';
                            $doc_month = $issue_ts ? date('m', $issue_ts) : '';
                        ?>
                            <tr data-category="<?php echo $cat_slug; ?>" data-year="<?php echo htmlspecialchars($doc_year); ?>" data-month="<?php echo htmlspecialchars($doc_month); ?>" data-institution="<?php echo htmlspecialchars(trim($dl['institution_code'] ?? '')); ?>">
                                <td class="nwp-td-ref">
                                    <span class="nwp-ref-badge <?php echo $badge_class; ?>">
                                        <?php echo htmlspecialchars($dl['ref_no']); ?>
                                    </span>
                                </td>
                                <td class="nwp-td-title">
                                    <!-- Mobile Card Top: Ref Badge + Dept Tag -->
                                    <div class="nwp-card-top-mobile">
                                        <span class="nwp-ref-badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($dl['ref_no']); ?>
                                        </span>
                                        <span class="nwp-dept-tag" data-i18n-dynamic="true" data-orig-text="<?php echo htmlspecialchars($dl['applicable']); ?>">
                                            🏛️ <?php echo htmlspecialchars($division_name); ?>
                                        </span>
                                    </div>

                                    <div class="nwp-doc-title" data-i18n-dynamic="true" data-orig-text="<?php echo htmlspecialchars($dl['title']); ?>"><?php echo htmlspecialchars($doc_title); ?></div>
                                    <?php if (!empty($dl['description'])): ?>
                                        <div class="nwp-doc-sub" data-i18n-dynamic="true" data-orig-text="<?php echo htmlspecialchars($dl['description']); ?>"><?php echo htmlspecialchars($dl['description']); ?></div>
                                    <?php endif; ?>

                                    <!-- Mobile Card Bottom: Date + Download Button -->
                                    <div class="nwp-card-bottom-mobile">
                                        <span class="nwp-card-date">
                                            📅 <?php echo htmlspecialchars($dl['issue_date']); ?>
                                        </span>
                                        <?php if (is_protected_download_category($dl['category'] ?? '')): ?>
                                            <a class="nwp-table-dl-btn nwp-card-dl-btn" href="#" data-protected-doc="1" data-doc-id="<?php echo (int)$dl['id']; ?>" data-doc-title="<?php echo htmlspecialchars($doc_title); ?>" onclick="return nwpOpenPinModal(this, event);">
                                                🔒 <span data-i18n="downloadBtn"><?php echo t('downloadBtn'); ?></span>
                                            </a>
                                        <?php else: ?>
                                            <a class="nwp-table-dl-btn nwp-card-dl-btn" href="<?php echo base_url($dl['file_path']); ?>" target="_blank" rel="noopener">
                                                📥 <span data-i18n="downloadBtn"><?php echo t('downloadBtn'); ?></span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="nwp-td-app">
                                    <span class="nwp-dept-tag" data-i18n-dynamic="true" data-orig-text="<?php echo htmlspecialchars($dl['applicable']); ?>"><?php echo htmlspecialchars($division_name); ?></span>
                                </td>
                                <td class="nwp-td-date"><?php echo htmlspecialchars($dl['issue_date']); ?></td>
                                <td class="nwp-td-action" style="text-align: center;">
                                    <?php if (is_protected_download_category($dl['category'] ?? '')): ?>
                                        <a class="nwp-table-dl-btn" href="#" data-protected-doc="1" data-doc-id="<?php echo (int)$dl['id']; ?>" data-doc-title="<?php echo htmlspecialchars($doc_title); ?>" onclick="return nwpOpenPinModal(this, event);">
                                            🔒 <span class="nwp-dl-btn-label" data-i18n="downloadBtn"><?php echo t('downloadBtn'); ?></span>
                                        </a>
                                    <?php else: ?>
                                        <a class="nwp-table-dl-btn" href="<?php echo base_url($dl['file_path']); ?>" target="_blank" rel="noopener">
                                            📥 <span class="nwp-dl-btn-label" data-i18n="downloadBtn"><?php echo t('downloadBtn'); ?></span>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 30px;" data-i18n="dlNoResultTitle">No documents found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- No Results Fallback -->
        <div id="nwpNoResults" style="display: none; text-align: center; padding: 40px 20px; color: var(--text-muted);">
            <div style="font-size: 32px; margin-bottom: 10px;">🔍</div>
            <h3 style="margin: 0 0 6px 0; color: var(--primary-navy);" data-i18n="dlNoResultTitle"><?php echo t('dlNoResultTitle'); ?></h3>
            <p style="margin: 0; font-size: 14px;" data-i18n="dlNoResultDesc"><?php echo t('dlNoResultDesc'); ?></p>
        </div>
    </div>

</div>

<script>
(function() {
    window.nwpActiveDownloadCategory = 'all';

    window.nwpRunDownloadsFilter = function() {
        const tableRows = document.querySelectorAll('#nwpMasterTable tbody tr');
        if (!tableRows.length) return;

        const cat = (window.nwpActiveDownloadCategory || 'all').toLowerCase();
        const isTreasuryPrint = (cat === 'treasury_print');
        const dateFilterBar = document.getElementById('nwpTreasuryDateFilter');
        const filterInstSelect = document.getElementById('nwpFilterInstitution');
        const filterYearSelect = document.getElementById('nwpFilterYear');
        const filterMonthSelect = document.getElementById('nwpFilterMonth');
        const searchInput = document.getElementById('nwpTableSearch');
        const noResults = document.getElementById('nwpNoResults');

        if (dateFilterBar) {
            dateFilterBar.style.display = isTreasuryPrint ? 'flex' : 'none';
            if (!isTreasuryPrint) {
                if (filterInstSelect) filterInstSelect.value = 'all';
                if (filterYearSelect) filterYearSelect.value = 'all';
                if (filterMonthSelect) filterMonthSelect.value = 'all';
            }
        }

        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const selectedInst = (isTreasuryPrint && filterInstSelect) ? filterInstSelect.value : 'all';
        const selectedYear = (isTreasuryPrint && filterYearSelect) ? filterYearSelect.value : 'all';
        const selectedMonth = (isTreasuryPrint && filterMonthSelect) ? filterMonthSelect.value : 'all';
        let visibleCount = 0;

        tableRows.forEach(row => {
            const rowCat = (row.getAttribute('data-category') || '').toLowerCase();
            const rowCats = rowCat.split(/\s+/).filter(Boolean);
            const rowInst = (row.getAttribute('data-institution') || '').trim();
            const rowYear = row.getAttribute('data-year') || '';
            const rowMonth = row.getAttribute('data-month') || '';
            const rowText = (row.textContent || '').toLowerCase();

            const matchesCategory = (cat === 'all' || rowCats.includes(cat));
            const matchesQuery = !query || rowText.includes(query);
            const matchesInst = (selectedInst === 'all' || rowInst === selectedInst);
            const matchesYear = (selectedYear === 'all' || rowYear === selectedYear);
            const matchesMonth = (selectedMonth === 'all' || rowMonth === selectedMonth);

            if (matchesCategory && matchesQuery && matchesInst && matchesYear && matchesMonth) {
                row.classList.remove('nwp-row-hidden');
                row.style.removeProperty('display');
                visibleCount++;
            } else {
                row.classList.add('nwp-row-hidden');
                row.style.setProperty('display', 'none', 'important');
            }
        });

        if (noResults) {
            noResults.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    };

    window.nwpSelectDownloadCategory = function(pill, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        if (!pill) return false;
        document.querySelectorAll('#nwpCategoryFilters .nwp-pill').forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
        const filterVal = (pill.getAttribute('data-filter') || 'all').trim();
        window.nwpActiveDownloadCategory = filterVal;

        const customDd = document.getElementById('nwpCustomDropdown');
        const ddSelected = document.getElementById('nwpDropdownSelected');
        if (customDd) {
            customDd.querySelectorAll('.nwp-custom-dd-item').forEach(item => {
                const match = item.getAttribute('data-value') === filterVal;
                item.classList.toggle('active', match);
                item.setAttribute('aria-selected', match ? 'true' : 'false');
                if (match && ddSelected) {
                    const icon = item.querySelector('.nwp-dd-item-icon')?.innerHTML || '📁';
                    const title = item.querySelector('.nwp-dd-item-title')?.innerText || filterVal;
                    ddSelected.innerHTML = `<span class="nwp-dd-icon">${icon}</span> <span class="nwp-dd-text">${title}</span>`;
                }
            });
        }

        window.nwpRunDownloadsFilter();
        return false;
    };
})();
</script>
