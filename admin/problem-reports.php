<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$aid = (int)$admin['id'];
$table_ok = true;
if (is_post()) {
    csrf_check();
    $status = post_str('status'); $note = post_str('note'); $pid = (int)($_POST['report_id'] ?? 0);
    if (!in_array($status, ['open', 'in_progress', 'resolved'], true)) flash('error', 'Choose a status.');
    elseif (mb_strlen($note) > 500) flash('error', 'The reply can be at most 500 characters.');
    else {
        try {
            $st = $pdo->prepare('SELECT user_id, subject FROM problem_reports WHERE id = ?'); $st->execute([$pid]);
            if ($row = $st->fetch()) {
                $pdo->prepare('UPDATE problem_reports SET status = ?, admin_note = ?, handled_by = ? WHERE id = ?')->execute([$status, $note !== '' ? $note : null, $aid, $pid]);
                notify($pdo, (int)$row['user_id'], 'problem_update', 'Your problem report "' . mb_strimwidth($row['subject'], 0, 60, '...') . '" is now: ' . str_replace('_', ' ', $status) . '.' . ($note !== '' ? ' Reply: ' . $note : ''), 'student/settings-report.php');
                flash('success', 'Problem report successfully updated.');
            }
        } catch (PDOException $ex) { flash('error', 'Could not update the report.'); }
    }
    redirect('admin/problem-reports.php' . (isset($_GET['tab']) ? '?tab=' . urlencode($_GET['tab']) : ''));
}
$tab = ($_GET['tab'] ?? 'open') === 'resolved' ? 'resolved' : 'open';
$rows = [];
try {
    $cond = $tab === 'open' ? "pr.status <> 'resolved'" : "pr.status = 'resolved'";
    $rows = $pdo->query("SELECT pr.*, u.nickname, u.email FROM problem_reports pr JOIN users u ON u.id = pr.user_id WHERE $cond ORDER BY pr.created_at DESC LIMIT 50")->fetchAll();
} catch (PDOException $ex) { $table_ok = false; }
$page_title = 'Problem Reports';
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<?php if (!$table_ok): ?><div class="alert alert-warning">The problem_reports table is missing. Import <code>sql/update_v2.sql</code> in phpMyAdmin.</div><?php endif; ?>
<div class="tabs"><a class="<?= $tab === 'open' ? 'active' : '' ?>" href="?tab=open">Open</a><a class="<?= $tab === 'resolved' ? 'active' : '' ?>" href="?tab=resolved">Resolved</a></div>
<?php if ($table_ok && !$rows): ?><div class="card empty">No <?= e($tab) ?> problem reports.</div><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="card">
    <p><strong><?= e($r['subject']) ?></strong> <span class="badge badge-gray"><?= e($r['category']) ?></span>
        <span class="badge <?= $r['status'] === 'resolved' ? 'badge-green' : ($r['status'] === 'in_progress' ? 'badge-orange' : 'badge-red') ?>"><?= e(str_replace('_', ' ', $r['status'])) ?></span></p>
    <p class="muted">From <a href="<?= e(url('admin/student-view.php?id=' . (int)$r['user_id'])) ?>"><?= e($r['nickname']) ?></a> (<?= e($r['email']) ?>) on <?= e(fmt_datetime($r['created_at'])) ?><?= $r['page_url'] ? ' &middot; Where: ' . e($r['page_url']) : '' ?></p>
    <div class="content-preview"><?= e($r['description']) ?></div>
    <form method="post" class="btn-row"><?= csrf_field() ?><input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
        <select name="status" style="width:auto"><?php foreach (['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved'] as $v => $l): ?><option value="<?= e($v) ?>" <?= $r['status'] === $v ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <input type="text" name="note" maxlength="500" placeholder="Reply to the student (optional)" value="<?= e($r['admin_note']) ?>" style="max-width:340px">
        <button class="btn btn-primary btn-sm" type="submit">Update</button></form>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
