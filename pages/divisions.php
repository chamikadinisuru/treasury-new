<?php
/**
 * Divisions Page Template - Trilingual Supported
 */
$lang = get_current_lang();
$div_details = function_exists('get_divisions_detail_data') ? get_divisions_detail_data() : [];
$div_live_hash = md5(json_encode($div_details) . '|' . $lang);
$extra_divisions = [];
try {
    $db_div = isset($db) && $db instanceof PDO ? $db : get_db_connection();
    $extra_divisions = $db_div->query("SELECT * FROM treasury_divisions WHERE link NOT IN ('divisions.php#budget', 'divisions.php#revenue', 'divisions.php#accounts') ORDER BY division_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($extra_divisions as &$ed_item) {
        $slug = 'div-' . (int)$ed_item['id'];
        if (!empty($ed_item['link']) && strpos($ed_item['link'], '#') !== false) {
            $h = trim(substr($ed_item['link'], strpos($ed_item['link'], '#') + 1));
            if ($h !== '') $slug = preg_replace('/[^a-zA-Z0-9_-]/', '', $h);
        }
        $ed_item['_slug'] = $slug;
    }
    unset($ed_item);
} catch (Throwable $e) {}
$total_div_count = count($div_details) + count($extra_divisions);
$div_loc = function($arr, $lang) {
    if (!is_array($arr)) return (string)$arr;
    return (string)($arr[$lang] ?? ($arr['en'] ?? ($arr['si'] ?? ($arr['ta'] ?? ''))));
};
?>

<!-- MODERN GLASS BANNER -->
<div class="nwp-page-banner">
    <div class="nwp-page-banner-content">
        <div class="nwp-kicker" data-i18n="divPageKicker"><?php echo t('divPageKicker'); ?></div>
        <h1 class="nwp-page-title" data-i18n="divPageTitle"><?php echo t('divPageTitle'); ?></h1>
        <p class="nwp-page-desc" data-i18n="divPageDesc"><?php echo t('divPageDesc'); ?></p>
    </div>
</div>

<div class="nwp-inner-container" id="nwp-divisions-live-container" data-live-hash="<?php echo htmlspecialchars($div_live_hash); ?>">

    <!-- Division Filter: Desktop Tabs -->
    <div class="division-tabs-bar">
        <button type="button" class="div-tab-pill active" id="tab-all" onclick="filterDivisionView('all', this)">
            <span>🏛️</span> <span><?php echo $lang === 'en' ? 'All Divisions' : ($lang === 'ta' ? 'அனைத்து பிரிவுகள்' : 'සියලු අංශ'); ?></span>
        </button>
        <?php foreach ($div_details as $dd):
            $dd_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($dd['id'] ?? 'div'));
            $dd_tab_icon = (string)($dd['tab_icon'] ?? '🏛️');
            $dd_tab_lbl = $div_loc($dd['tab_label'] ?? ($dd['title'] ?? ''), $lang);
        ?>
        <button type="button" class="div-tab-pill" id="tab-<?php echo htmlspecialchars($dd_id); ?>" onclick="filterDivisionView('<?php echo htmlspecialchars($dd_id); ?>', this)">
            <span><?php echo htmlspecialchars($dd_tab_icon); ?></span> <span><?php echo htmlspecialchars($dd_tab_lbl); ?></span>
        </button>
        <?php endforeach; ?>
        <?php foreach ($extra_divisions as $ed): ?>
        <button type="button" class="div-tab-pill" id="tab-<?php echo htmlspecialchars($ed['_slug']); ?>" onclick="filterDivisionView('<?php echo htmlspecialchars($ed['_slug']); ?>', this)">
            <span><?php echo htmlspecialchars($ed['icon'] ?: '🏛️'); ?></span> <span><?php echo htmlspecialchars($ed['title']); ?></span>
        </button>
        <?php endforeach; ?>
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
                    <span class="nwp-custom-dd-count"><?php echo $total_div_count; ?> <?php echo $lang === 'en' ? 'Divisions' : ($lang === 'ta' ? 'பிரிவுகள்' : 'අංශ'); ?></span>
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

                    <?php foreach ($div_details as $dd):
                        $dd_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($dd['id'] ?? 'div'));
                        $dd_tab_icon = (string)($dd['tab_icon'] ?? '🏛️');
                        $dd_tab_lbl = $div_loc($dd['tab_label'] ?? ($dd['title'] ?? ''), $lang);
                    ?>
                    <div class="nwp-custom-dd-item" data-dept="<?php echo htmlspecialchars($dd_id); ?>" role="option" aria-selected="false" onclick="filterDivisionView('<?php echo htmlspecialchars($dd_id); ?>')">
                        <div class="nwp-dd-item-left">
                            <span class="nwp-dd-item-icon"><?php echo htmlspecialchars($dd_tab_icon); ?></span>
                            <div class="nwp-dd-item-meta">
                                <span class="nwp-dd-item-title"><?php echo htmlspecialchars($dd_tab_lbl); ?></span>
                            </div>
                        </div>
                        <span class="nwp-dd-item-check">✓</span>
                    </div>
                    <?php endforeach; ?>
                    <?php foreach ($extra_divisions as $ed): ?>
                    <div class="nwp-custom-dd-item" data-dept="<?php echo htmlspecialchars($ed['_slug']); ?>" role="option" aria-selected="false" onclick="filterDivisionView('<?php echo htmlspecialchars($ed['_slug']); ?>')">
                        <div class="nwp-dd-item-left">
                            <span class="nwp-dd-item-icon"><?php echo htmlspecialchars($ed['icon'] ?: '🏛️'); ?></span>
                            <div class="nwp-dd-item-meta">
                                <span class="nwp-dd-item-title"><?php echo htmlspecialchars($ed['title']); ?></span>
                            </div>
                        </div>
                        <span class="nwp-dd-item-check">✓</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <?php foreach ($div_details as $d_idx => $dd):
        $dd_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($dd['id'] ?? ('div-' . $d_idx)));
        $dd_badge = trim((string)($dd['badge'] ?? '')) ?: str_pad((string)($d_idx + 1), 2, '0', STR_PAD_LEFT);
        $dd_badge_bg = trim((string)($dd['badge_bg'] ?? ''));
        $dd_title = $div_loc($dd['title'] ?? '', $lang);
        $dd_sub = $div_loc($dd['sub'] ?? '', $lang);
        $dd_intro = $div_loc($dd['intro'] ?? '', $lang);
        $dd_items = is_array($dd['items'] ?? null) ? $dd['items'] : [];
        $dd_subs = is_array($dd['sub_divisions'] ?? null) ? $dd['sub_divisions'] : [];
    ?>
    <div id="<?php echo htmlspecialchars($dd_id); ?>" class="nwp-division-block">
        <div class="nwp-div-header">
            <div class="nwp-div-badge"<?php echo $dd_badge_bg !== '' ? ' style="background: ' . htmlspecialchars($dd_badge_bg) . ';"' : ''; ?>><?php echo htmlspecialchars($dd_badge); ?></div>
            <div>
                <h2 class="nwp-div-heading"><?php echo htmlspecialchars($dd_title); ?></h2>
                <?php if ($dd_sub !== ''): ?>
                <div class="nwp-div-sub"><?php echo htmlspecialchars($dd_sub); ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="nwp-div-content">
            <?php if ($dd_intro !== ''): ?>
            <p style="margin-bottom: <?php echo count($dd_subs) > 0 ? '18px' : '14px'; ?>; font-weight: 500;">
                <?php echo htmlspecialchars($dd_intro); ?>
            </p>
            <?php endif; ?>

            <?php if (count($dd_items) > 0): ?>
            <ul class="nwp-styled-list">
                <?php foreach ($dd_items as $item):
                    $it_text = $div_loc($item, $lang);
                    if ($it_text === '') continue;
                ?>
                    <li><?php echo htmlspecialchars($it_text); ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <?php if (count($dd_subs) > 0): ?>
            <div class="nwp-sub-divisions-grid">
                <?php foreach ($dd_subs as $s_idx => $sub):
                    $sub_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($sub['id'] ?? ($dd_id . '-sub-' . $s_idx)));
                    $sub_icon = (string)($sub['icon'] ?? '📌');
                    $sub_title = $div_loc($sub['title'] ?? '', $lang);
                    $sub_items = is_array($sub['items'] ?? null) ? $sub['items'] : [];
                    $is_lic = !empty($sub['is_license']);
                ?>
                <div id="<?php echo htmlspecialchars($sub_id); ?>" class="nwp-sub-division-card<?php echo $is_lic ? ' is-license' : ''; ?>">
                    <div class="nwp-sub-division-header">
                        <span class="nwp-sub-division-icon"><?php echo htmlspecialchars($sub_icon); ?></span>
                        <h3 class="nwp-sub-division-title"><?php echo htmlspecialchars($sub_title); ?></h3>
                    </div>
                    <ul class="nwp-styled-list">
                        <?php foreach ($sub_items as $sitem):
                            $sit_text = $div_loc($sitem, $lang);
                            if ($sit_text === '') continue;
                        ?>
                            <li><?php echo htmlspecialchars($sit_text); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php foreach ($extra_divisions as $idx => $ed):
        $badge_num = str_pad((string)(4 + $idx), 2, '0', STR_PAD_LEFT);
    ?>
    <div id="<?php echo htmlspecialchars($ed['_slug']); ?>" class="nwp-division-block">
        <div class="nwp-div-header">
            <div class="nwp-div-badge"><?php echo $badge_num; ?></div>
            <div>
                <h2 class="nwp-div-heading"><?php echo htmlspecialchars($ed['icon'] ?: '🏛️'); ?> <?php echo htmlspecialchars($ed['title']); ?></h2>
                <div class="nwp-div-sub"><?php echo $lang === 'en' ? 'North Western Provincial Treasury Division' : ($lang === 'ta' ? 'வடமேல் மாகாண திறைசேரிப் பிரிவு' : 'වයඹ පළාත් භාණ්ඩාගාර අංශය'); ?></div>
            </div>
        </div>
        <div class="nwp-div-content">
            <p style="margin-bottom: 10px; font-weight: 500; line-height: 1.7;"><?php echo nl2br(htmlspecialchars($ed['description'])); ?></p>
        </div>
    </div>
    <?php endforeach; ?>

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

    const targetEl = activeTarget ? document.getElementById(activeTarget) : null;
    if (targetEl && targetEl.classList.contains('nwp-division-block')) {
        filterDivisionView(activeTarget);
    } else if (activeTarget === 'accounts-section' || activeTarget === 'revenue-license') {
        filterDivisionView('accounts');
        const subTarget = document.getElementById(activeTarget);
        if (subTarget) {
            setTimeout(() => {
                subTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 90);
        }
    } else if (activeTarget === 'revenue-section' || activeTarget === 'admin-treasury-section') {
        filterDivisionView('revenue');
        const subTarget = document.getElementById(activeTarget);
        if (subTarget) {
            setTimeout(() => {
                subTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 90);
        }
    } else if (activeTarget === 'all') {
        filterDivisionView('all');
    }
}

// Check URL hash or query param on load & on hashchange
document.addEventListener('DOMContentLoaded', checkAndApplyHash);
window.addEventListener('hashchange', checkAndApplyHash);

// Real-time background sync with Admin Dashboard changes (every 5 seconds)
(function() {
    const container = document.getElementById('nwp-divisions-live-container');
    if (!container) return;
    let currentHash = container.getAttribute('data-live-hash') || '';
    const checkLiveDivisions = async () => {
        try {
            const url = '<?php echo base_url('divisions.php?live_div_hash=1&lang=' . urlencode($lang)); ?>&_=' + Date.now();
            const res = await fetch(url, { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (data && data.hash && data.hash !== currentHash) {
                const pageRes = await fetch(window.location.pathname + window.location.search + (window.location.search ? '&' : '?') + '_=' + Date.now(), { cache: 'no-store' });
                if (!pageRes.ok) return;
                const html = await pageRes.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.getElementById('nwp-divisions-live-container');
                if (fresh) {
                    const activeTab = document.querySelector('.div-tab-pill.active')?.id?.replace('tab-', '') || 'all';
                    container.innerHTML = fresh.innerHTML;
                    currentHash = data.hash;
                    container.setAttribute('data-live-hash', currentHash);
                    if (activeTab && activeTab !== 'all') {
                        filterDivisionView(activeTab);
                    }
                }
            }
        } catch (e) {}
    };
    setInterval(checkLiveDivisions, 5000);
})();
</script>
