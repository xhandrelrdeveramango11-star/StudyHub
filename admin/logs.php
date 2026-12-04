<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$total = (int)$pdo->query('SELECT COUNT(*) FROM moderation_logs')->fetchColumn();
[$page, $pages, $offset] = paginate($total, 25, get_int('page', 1));
$rows = $pdo->query('SELECT l.*, a.nickname AS admin_nick, t.nickname AS target_nick FROM moderation_logs l JOIN users a ON a.id = l.admin_id
    LEFT JOIN users t ON t.id = l.target_user_id ORDER BY l.created_at DESC, l.id DESC LIMIT 25 OFFSET ' . (int)$offset)->fetchAll();
$page_title = 'Moderation Logs';
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Date and time</th><th>Administrator</th><th>Action</th><th>Student</th><th>Affected</th><th>Reason</th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">No actions logged yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $l): ?><tr><td><?= e(fmt_datetime($l['created_at'])) ?></td><td><?= e($l['admin_nick']) ?></td><td><?= e($l['action']) ?></td>
        <td><?= e($l['target_nick'] ?? '-') ?></td><td><?= e(($l['target_type'] ?? '-') . ($l['target_id'] ? ' #' . $l['target_id'] : '')) ?></td><td><?= e($l['reason']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?= pager($page, $pages) ?>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
