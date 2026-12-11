<?php
/**
 * Shared Division & Sub-Division Telephone Directory Block
 * Rendered inside Contact Us Telephone item on Home & Contact pages.
 */
$default_main_tel = get_site_setting('contact_phone', '+94 (037) 222 3000 / +94 (037) 222 4500');
$div_phone_items = [
    [
        'group' => t('divAcc'),
        'items' => [
            ['label' => t('divAccSub1'), 'key' => 'phone_div_acc_treasury'],
            ['label' => t('divAccSub2'), 'key' => 'phone_div_acc_license'],
        ],
    ],
    [
        'group' => t('divRev'),
        'items' => [
            ['label' => t('divRevSub1'), 'key' => 'phone_div_rev_section'],
            ['label' => t('divRevSub2'), 'key' => 'phone_div_rev_admin'],
        ],
    ],
    [
        'group' => t('divBud'),
        'items' => [
            ['label' => t('divBud'), 'key' => 'phone_div_budget'],
        ],
    ],
];

try {
    $cp_db = isset($db) && $db instanceof PDO ? $db : get_db_connection();
    $extra_cp_divs = $cp_db->query("SELECT id, title FROM treasury_divisions WHERE link NOT IN ('divisions.php#budget', 'divisions.php#revenue', 'divisions.php#accounts') ORDER BY division_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($extra_cp_divs)) {
        $extra_items = [];
        foreach ($extra_cp_divs as $ecd) {
            $extra_items[] = [
                'label' => $ecd['title'],
                'key'   => 'phone_div_extra_' . (int)$ecd['id'],
            ];
        }
        $div_phone_items[] = [
            'group' => ($lang === 'en' ? 'Other Divisions' : ($lang === 'ta' ? 'ஏனைய பிரிவுகள்' : 'වෙනත් අංශ')),
            'items' => $extra_items,
        ];
    }
} catch (Throwable $e) {}
?>
<div class="nwp-contact-val"><?php echo htmlspecialchars($default_main_tel); ?></div>
<div class="nwp-div-phones-list">
    <?php foreach ($div_phone_items as $grp): ?>
        <div class="nwp-div-phone-group">
            <div class="nwp-div-phone-group-title"><?php echo htmlspecialchars($grp['group']); ?></div>
            <?php foreach ($grp['items'] as $it):
                $num = trim((string)get_site_setting($it['key'], '+94 (037) 222 3000'));
                if ($num === '') continue;
                $tel_href = preg_replace('/[^0-9+]/', '', $num);
            ?>
                <div class="nwp-div-phone-row">
                    <span class="nwp-div-phone-name"><?php echo htmlspecialchars($it['label']); ?></span>
                    <a href="tel:<?php echo htmlspecialchars($tel_href); ?>" class="nwp-div-phone-num"><?php echo htmlspecialchars($num); ?></a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
