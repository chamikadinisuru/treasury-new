<?php
/**
 * Staff Inquiries Redirect to Unified Dashboard
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

header('Location: ' . base_url('admin/index.php'));
exit;
            <div style="display: flex; align-items: center; gap: 10px;">
                <?php if ($current_admin): ?>
                    <span style="background: #E2E8F0; padding: 6px 12px; border-radius: 9999px; font-size: 0.82rem; font-weight: 700; color: #1E293B;">
                        👤 <?php echo htmlspecialchars($current_admin['name']); ?> (<?php echo htmlspecialchars($current_admin['role']); ?>)
                    </span>
                    <a href="<?php echo base_url('admin/logout.php'); ?>" class="nwp-btn" style="background: #EF4444; color: #fff; padding: 6px 14px; font-size: 0.85rem;">🚪 Logout</a>
                <?php else: ?>
                    <a href="<?php echo base_url('admin/login.php'); ?>" class="nwp-btn nwp-btn-outline" style="padding: 6px 14px; font-size: 0.85rem;">🔐 Login</a>
                    <a href="<?php echo base_url('admin/register.php'); ?>" class="nwp-btn nwp-btn-gold" style="padding: 6px 14px; font-size: 0.85rem;">📝 Register</a>
                <?php endif; ?>
                <a href="<?php echo base_url(''); ?>" class="nwp-btn nwp-btn-gold" style="padding: 6px 14px; font-size: 0.85rem;">← Back to Site</a>
            </div>
        </div>

        <div class="nwp-table-card">
            <div class="nwp-table-responsive">
                <table class="inquiry-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>දිනය & වේලාව</th>
                            <th>නම</th>
                            <th>විද්‍යුත් තැපෑල & දුරකථන</th>
                            <th>අදාළ අංශය</th>
                            <th>පණිවිඩය</th>
                            <th>තත්ත්වය</th>
                            <th>ක්‍රියාමාර්‍ග</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($inquiries)): ?>
                            <?php foreach ($inquiries as $inq): ?>
                                <tr>
                                    <td>#<?php echo $inq['id']; ?></td>
                                    <td style="white-space: nowrap; font-size: 0.82rem; color: #64748B;"><?php echo $inq['created_at']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($inq['name']); ?></strong></td>
                                    <td>
                                        <div><a href="mailto:<?php echo htmlspecialchars($inq['email']); ?>"><?php echo htmlspecialchars($inq['email']); ?></a></div>
                                        <div style="color: #64748B; font-size: 0.82rem;"><?php echo htmlspecialchars($inq['phone']); ?></div>
                                    </td>
                                    <td><span class="nwp-ref-badge"><?php echo htmlspecialchars($inq['division']); ?></span></td>
                                    <td style="max-width: 320px; line-height: 1.5;"><?php echo nl2br(htmlspecialchars($inq['message'])); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo htmlspecialchars($inq['status']); ?>">
                                            <?php echo htmlspecialchars($inq['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($inq['status'] === 'Pending'): ?>
                                            <a href="inquiries.php?action=resolve&id=<?php echo $inq['id']; ?>" class="nwp-table-dl-btn" style="background: #16A34A; font-size: 0.75rem; padding: 4px 10px;">
                                                සම්පූර්‍ණයි ✓
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #16A34A; font-weight: 700; font-size: 0.8rem;">Resolved ✓</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: #64748B;">
                                    තවමත් කිසිදු විමසීමක් ලැබී නොමැත.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
