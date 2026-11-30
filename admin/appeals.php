<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$aid = (int)$admin['id'];

if (is_post()) {
    csrf_check();
    $appeal_id = (int)($_POST['appeal_id'] ?? 0);
    $decision = post_str('decision'); $note = post_str('note');
    $st = $pdo->prepare("SELECT * FROM appeals WHERE id = ? AND status = 'pending'"); $st->execute([$appeal_id]);
    $ap = $st->fetch();
    if (!$ap) flash('error', 'That appeal was already decided or does not exist.');
    elseif (!in_array($decision, ['approve', 'reject'], true)) flash('error', 'Choose approve or reject.');
    elseif (mb_strlen($note) < 5) flash('error', 'Enter your administrative decision or explanation (at least 5 characters).');
    else {
        $pdo->beginTransaction();
        $approved = $decision === 'approve';
        $pdo->prepare('UPDATE appeals SET status = ?, decided_by = ?, decision_note = ?, decided_at = NOW() WHERE id = ?')
            ->execute([$approved ? 'approved' : 'rejected', $aid, $note, $appeal_id]);
        if ($approved) {
            $pdo->prepare('UPDATE account_deactivations SET reactivated_at = NOW(), reactivated_by = ? WHERE id = ?')->execute([$aid, $ap['deactivation_id']]);
            $pdo->prepare("UPDATE users SET account_status = 'active' WHERE id = ?")->execute([$ap['user_id']]);
            notify($pdo, (int)$ap['user_id'], 'appeal_approved', 'Your appeal was approved. ' . $note);
            notify($pdo, (int)$ap['user_id'], 'reactivated', 'Your account was reactivated. Welcome back.');
        } else {
            notify($pdo, (int)$ap['user_id'], 'appeal_rejected', 'Your appeal was rejected. ' . $note, 'account-status.php');
        }
        log_action($pdo, $aid, $approved ? 'appeal_approved' : 'appeal_rejected', (int)$ap['user_id'], 'appeal', $appeal_id, $note);
        $pdo->commit();
        flash($approved ? 'success' : 'delete', $approved ? 'Appeal approved. The account was successfully reactivated.' : 'Appeal rejected.');
    }
    redirect('admin/appeals.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$tab = ($_GET['status'] ?? 'pending') === 'decided' ? 'decided' : 'pending';
$cond = $tab === 'pending' ? "ap.status = 'pending'" : "ap.status <> 'pending'";
$rows = $pdo->query("SELECT ap.*, u.nickname, u.real_name, u.email, d.deactivated_at, d.violation_category, d.reason AS deact_reason, d.warnings_in_month, d.severe_override,
        da.nickname AS decider,
        (SELECT COUNT(*) FROM warnings w WHERE w.user_id = ap.user_id) AS total_warnings
    FROM appeals ap JOIN users u ON u.id = ap.user_id JOIN account_deactivations d ON d.id = ap.deactivation_id
    LEFT JOIN users da ON da.id = ap.decided_by WHERE $cond ORDER BY ap.submitted_at DESC LIMIT 50")->fetchAll();
$page_title = 'Appeals';
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<div class="tabs"><a class="<?= $tab === 'pending' ? 'active' : '' ?>" href="?status=pending">Pending</a><a class="<?= $tab === 'decided' ? 'active' : '' ?>" href="?status=decided">Decided</a></div>
<?php if (!$rows): ?><div class="card empty">No <?= e($tab) ?> appeals.</div><?php endif; ?>
<?php foreach ($rows as $a): ?>
<div class="card">
    <div class="page-head" style="margin-bottom:.4rem"><h3 style="margin:0"><a href="<?= e(url('admin/student-view.php?id=' . (int)$a['user_id'])) ?>"><?= e($a['nickname']) ?></a> <span class="muted">(<?= e($a['real_name']) ?>, <?= e($a['email']) ?>)</span></h3>
        <span class="badge <?= $a['status'] === 'pending' ? 'badge-orange' : ($a['status'] === 'approved' ? 'badge-green' : 'badge-red') ?>"><?= e(ucfirst($a['status'])) ?></span></div>
    <p class="muted">Appeal submitted <?= e(fmt_datetime($a['submitted_at'])) ?></p>
    <p><strong>Original violation:</strong> <?= e($a['violation_category']) ?> (deactivated <?= e(fmt_datetime($a['deactivated_at'])) ?>)<?= $a['severe_override'] ? ' <span class="badge badge-orange">severe override</span>' : '' ?><br>
       <strong>Deactivation reason:</strong> <?= e($a['deact_reason']) ?><br>
       <strong>Warnings:</strong> <?= (int)$a['warnings_in_month'] ?> in that month, <?= (int)$a['total_warnings'] ?> in total (<a href="<?= e(url('admin/student-view.php?id=' . (int)$a['user_id'])) ?>">full history</a>)</p>
    <p><strong>Appeal reason:</strong> <?= e($a['reason']) ?></p>
    <div class="content-preview"><?= e($a['statement']) ?></div>
    <?php if ($a['status'] === 'pending'): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="appeal_id" value="<?= (int)$a['id'] ?>">
        <div class="form-group"><label>Administrative decision / explanation</label><textarea name="note" required style="min-height:70px"></textarea></div>
        <div class="btn-row">
            <button class="btn btn-primary btn-sm" type="submit" name="decision" value="approve" data-confirm="Approve this appeal and reactivate the account?">Approve</button>
            <button class="btn btn-danger btn-sm" type="submit" name="decision" value="reject" data-confirm="Reject this appeal? The decision will be final.">Reject</button>
        </div>
    </form>
    <?php else: ?>
        <p><strong>Decision by <?= e($a['decider'] ?? '-') ?> on <?= e(fmt_datetime($a['decided_at'])) ?>:</strong> <?= e($a['decision_note']) ?></p>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
