<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$one = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$s = [
    'Registered members' => $one("SELECT COUNT(*) FROM users WHERE role = 'member'"),
    'Active accounts' => $one("SELECT COUNT(*) FROM users WHERE role = 'member' AND account_status = 'active'"),
    'Deactivated accounts' => $one("SELECT COUNT(*) FROM users WHERE role = 'member' AND account_status = 'deactivated'"),
    'Study posts' => $one("SELECT COUNT(*) FROM posts WHERE status <> 'deleted'"),
    'Comments' => $one("SELECT COUNT(*) FROM comments WHERE status <> 'deleted'"),
    'Rooms' => $one("SELECT COUNT(*) FROM rooms WHERE status <> 'deleted'"),
    'Reports (all)' => $one('SELECT COUNT(*) FROM reports'),
    'Pending reports' => $one("SELECT COUNT(*) FROM reports WHERE status = 'pending'"),
    'Open problem reports' => (function () use ($pdo) { try { return (int)$pdo->query("SELECT COUNT(*) FROM problem_reports WHERE status <> 'resolved'")->fetchColumn(); } catch (PDOException $e) { return 0; } })(),
    'Pending appeals' => $one("SELECT COUNT(*) FROM appeals WHERE status = 'pending'"),
    'Warnings this month' => (function () use ($pdo) { [$a, $b] = month_bounds(); $st = $pdo->prepare('SELECT COUNT(*) FROM warnings WHERE created_at >= ? AND created_at < ?'); $st->execute([$a, $b]); return (int)$st->fetchColumn(); })(),
];
$recent = $pdo->query('SELECT l.*, a.nickname AS admin_nick, t.nickname AS target_nick FROM moderation_logs l
    JOIN users a ON a.id = l.admin_id LEFT JOIN users t ON t.id = l.target_user_id ORDER BY l.created_at DESC, l.id DESC LIMIT 8')->fetchAll();
$page_title = 'Dashboard';
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<div class="stats-grid">
    <?php foreach ($s as $label => $n): ?><div class="stat"><div class="n"><?= $n ?></div><div class="l"><?= e($label) ?></div></div><?php endforeach; ?>
</div>
<div class="btn-row" style="margin-bottom:1rem">
    <a class="btn btn-primary" href="<?= e(url('admin/appeals.php')) ?>">Review appeals</a>
    <a class="btn btn-secondary" href="<?= e(url('admin/moderation.php')) ?>">Review reports</a>
    <a class="btn btn-secondary" href="<?= e(url('admin/students.php')) ?>">Manage students</a>
</div>
<div class="card"><h3 class="card-title">Recent moderation activity</h3>
    <?php if (!$recent): ?><p class="empty">No moderation actions yet.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Student</th><th>Reason</th></tr></thead><tbody>
        <?php foreach ($recent as $l): ?><tr><td><?= e(fmt_datetime($l['created_at'])) ?></td><td><?= e($l['admin_nick']) ?></td><td><?= e($l['action']) ?></td><td><?= e($l['target_nick'] ?? '-') ?></td><td><?= e(excerpt((string)$l['reason'], 90)) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
