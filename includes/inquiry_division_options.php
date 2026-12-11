<?php
/**
 * Shared Division & Sub-Division <option> list for Citizen Inquiry Forms
 */
?>
<option value="General"><?php echo $lang === 'en' ? 'General Inquiry' : ($lang === 'ta' ? 'பொது விசாரணை' : 'සාමාන්‍ය විමසීම'); ?></option>
<option value="Accounts"><?php echo htmlspecialchars(t('divAcc')); ?></option>
<option value="Accounts Section">&nbsp;&nbsp;↳ <?php echo htmlspecialchars(t('divAccSub1')); ?></option>
<option value="Motor Vehicle Revenue License">&nbsp;&nbsp;↳ <?php echo htmlspecialchars(t('divAccSub2')); ?></option>
<option value="Revenue"><?php echo htmlspecialchars(t('divRev')); ?></option>
<option value="Revenue Section">&nbsp;&nbsp;↳ <?php echo htmlspecialchars(t('divRevSub1')); ?></option>
<option value="Admin Section (Treasury)">&nbsp;&nbsp;↳ <?php echo htmlspecialchars(t('divRevSub2')); ?></option>
<option value="Budget"><?php echo htmlspecialchars(t('divBud')); ?></option>
<?php
try {
    $inq_div_db = isset($db) && $db instanceof PDO ? $db : get_db_connection();
    $inq_extra_divs = $inq_div_db->query("SELECT title FROM treasury_divisions WHERE link NOT IN ('divisions.php#budget', 'divisions.php#revenue', 'divisions.php#accounts') ORDER BY division_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($inq_extra_divs as $ied):
?>
<option value="<?php echo htmlspecialchars($ied['title']); ?>"><?php echo htmlspecialchars($ied['title']); ?></option>
<?php
    endforeach;
} catch (Throwable $e) {}
?>
