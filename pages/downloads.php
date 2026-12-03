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
            <button class="nwp-pill active" type="button" data-filter="all" data-i18n="dlFilterAll"><?php echo t('dlFilterAll'); ?></button>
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
                <button class="nwp-pill" type="button" data-filter="<?php echo htmlspecialchars($k); ?>">
                    <span><?php echo $cat_icon; ?></span><span><?php echo htmlspecialchars($cat_title); ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- MAIN DOWNLOADS MASTER TABLE (CONNECTED TO MYSQL) -->
    <div class="nwp-table-card">
        <div class="nwp-table-responsive">
            <table id="nwpMasterTable" class="nwp-master-table">
                <thead>
                    <tr>
                        <th class="nwp-th-ref" style="width: 140px;" data-i18n="dlColRef"><?php echo t('dlColRef'); ?></th>
                        <th class="nwp-th-title" data-i18n="dlColTitle"><?php echo t('dlColTitle'); ?></th>
                        <th class="nwp-th-app" style="width: 180px;" data-i18n="dlColApp"><?php echo t('dlColApp'); ?></th>
                        <th class="nwp-th-date" style="width: 120px;" data-i18n="dlColDate"><?php echo t('dlColDate'); ?></th>
                        <th class="nwp-th-action" style="width: 160px; text-align: center;" data-i18n="dlColAction"><?php echo t('dlColAction'); ?></th>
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
                        ?>
                            <tr data-category="<?php echo $cat_slug; ?>">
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
                                        <a class="nwp-table-dl-btn nwp-card-dl-btn" href="<?php echo base_url($dl['file_path']); ?>" target="_blank" rel="noopener">
                                            📥 <span data-i18n="downloadBtn"><?php echo t('downloadBtn'); ?></span>
                                        </a>
                                    </div>
                                </td>
                                <td class="nwp-td-app">
                                    <span class="nwp-dept-tag" data-i18n-dynamic="true" data-orig-text="<?php echo htmlspecialchars($dl['applicable']); ?>"><?php echo htmlspecialchars($division_name); ?></span>
                                </td>
                                <td class="nwp-td-date"><?php echo htmlspecialchars($dl['issue_date']); ?></td>
                                <td class="nwp-td-action" style="text-align: center;">
                                    <a class="nwp-table-dl-btn" href="<?php echo base_url($dl['file_path']); ?>" target="_blank" rel="noopener">
                                        📥 <span class="nwp-dl-btn-label" data-i18n="downloadBtn"><?php echo t('downloadBtn'); ?></span>
                                    </a>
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
