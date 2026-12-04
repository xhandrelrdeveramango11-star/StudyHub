<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/moderation.php';
$admin = require_admin();
$aid = (int)$admin['id'];
$id = get_int('id');
$st = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'member'"); $st->execute([$id]);
$u = $st->fetch();
if (!$u) { flash('error', 'Student not found.'); redirect('admin/students.php'); }
$self = 'admin/student-view.php?id=' . $id;

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    $category = post_str('category'); $reason = post_str('reason');
    $count = monthly_warning_count($pdo, $id);

    if ($action === 'issue_warning') {
        $rp = (int)($_POST['related_post_id'] ?? 0) ?: null; $rc = (int)($_POST['related_comment_id'] ?? 0) ?: null; $rr = (int)($_POST['related_report_id'] ?? 0) ?: null;
        if (!in_array($category, VIOLATION_CATEGORIES, true)) flash('error', 'Choose a violation category.');
        elseif (mb_strlen($reason) < 5) flash('error', 'A warning needs a written reason (at least 5 characters).');
        elseif ($u['account_status'] !== 'active') flash('error', 'This account is already suspended.');
        else {
            $n = $count + 1;
            $auto = $n >= WARNINGS_FOR_DEACTIVATION;   // the 3rd warning in a calendar month suspends the account automatically
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO warnings (user_id, issued_by, violation_category, reason, related_post_id, related_comment_id, related_report_id, is_final)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$id, $aid, $category, $reason, $rp, $rc, $rr, $auto ? 1 : 0]);
                log_action($pdo, $aid, 'issue_warning', $id, 'user', $id, $category . ': ' . $reason);
                if ($auto) {
                    $why = 'Your account has been suspended for violating the rules of StudyHub. You received ' . $n . ' warnings in ' . date('F Y')
                         . '. Latest violation: ' . $category . '. ' . $reason . ' If you believe this was a mistake, you can submit an appeal.';
                    suspend_account($pdo, $id, $aid, $category, $why, $n, 0);
                } else {
                    notify($pdo, $id, 'warning', 'Warning ' . $n . ' of ' . WARNINGS_FOR_DEACTIVATION . ' this month: ' . $category . '. Reason: ' . $reason
                        . ' At ' . WARNINGS_FOR_DEACTIVATION . ' warnings in the same month your account is suspended automatically.', 'rules.php');
                }
                $pdo->commit();
                if ($auto) flash('delete', 'Warning issued. The account was automatically suspended (' . $n . ' warnings this month).');
                else flash('success', 'Warning ' . $n . ' of ' . WARNINGS_FOR_DEACTIVATION . ' successfully issued.');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('error', 'Could not save the warning. Check the related post, comment or report numbers.');
            }
        }
    } elseif ($action === 'deactivate') {   // manual suspension, for a severe violation only
        if ($u['account_status'] !== 'active') flash('error', 'This account is already suspended.');
        elseif (!in_array($category, VIOLATION_CATEGORIES, true)) flash('error', 'Choose the related violation category.');
        elseif (mb_strlen($reason) < 20) flash('error', 'A severe-violation suspension needs a written justification (at least 20 characters).');
        else {
            $pdo->beginTransaction();
            suspend_account($pdo, $id, $aid, $category, 'Your account has been suspended for violating the rules of StudyHub: ' . $category . '. ' . $reason, $count, 1);
            $pdo->commit();
            flash('delete', 'Account successfully suspended. Posts and comments were kept.');
        }
    } elseif ($action === 'reactivate') {
        if ($u['account_status'] !== 'deactivated') flash('error', 'This account is not suspended.');
        elseif (mb_strlen($reason) < 5) flash('error', 'Enter a note for the reactivation (at least 5 characters).');
        else {
            $pdo->beginTransaction();
            $d = $pdo->prepare('SELECT id FROM account_deactivations WHERE user_id = ? AND reactivated_at IS NULL ORDER BY id DESC LIMIT 1');
            $d->execute([$id]); $did = (int)$d->fetchColumn();
            if ($did) {
                $pdo->prepare('UPDATE account_deactivations SET reactivated_at = NOW(), reactivated_by = ? WHERE id = ?')->execute([$aid, $did]);
                $pdo->prepare("UPDATE appeals SET status = 'approved', decided_by = ?, decision_note = ?, decided_at = NOW() WHERE deactivation_id = ? AND status = 'pending'")
                    ->execute([$aid, 'Account reactivated by an administrator: ' . $reason, $did]);
            }
            $pdo->prepare("UPDATE users SET account_status = 'active' WHERE id = ?")->execute([$id]);
            notify($pdo, $id, 'reactivated', 'Your account was reactivated. You can log in again.');
            log_action($pdo, $aid, 'reactivate', $id, 'user', $id, $reason);
            $pdo->commit();
            flash('success', 'Account successfully reactivated.');
        }
    }
    redirect($self);
}

$st = $pdo->prepare('SELECT w.*, a.nickname AS admin_nick FROM warnings w JOIN users a ON a.id = w.issued_by WHERE w.user_id = ? ORDER BY w.created_at DESC, w.id DESC');
$st->execute([$id]); $warnings = $st->fetchAll();
$st = $pdo->prepare('SELECT d.*, a.nickname AS admin_nick, ap.status AS appeal_status FROM account_deactivations d JOIN users a ON a.id = d.deactivated_by
    LEFT JOIN appeals ap ON ap.deactivation_id = d.id WHERE d.user_id = ? ORDER BY d.id DESC');
$st->execute([$id]); $deacts = $st->fetchAll();
$month_count = monthly_warning_count($pdo, $id);
$posts_n = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ? AND status <> 'deleted'"); $posts_n->execute([$id]);
$page_title = 'Student: ' . $u['nickname'];
include __DIR__ . '/../includes/admin/admin_header.php';
?>
<div class="two-col">
<div>
    <div class="card">
        <h3 class="card-title"><?= e($u['nickname']) ?> <span class="badge <?= $u['account_status'] === 'active' ? 'badge-green' : 'badge-red' ?>"><?= e(ucfirst($u['account_status'])) ?></span></h3>
        <p>Name: <strong><?= e($u['real_name']) ?></strong> &middot; Age: <?= $u['age'] !== null ? (int)$u['age'] : '-' ?><br>
           Email: <?= e($u['email']) ?><br>StudyHub ID: <?= e($u['public_id'] ?? '-') ?><br>Type: <?= e(user_type_label($u)) ?> &middot; Course: <?= e($u['course'] ?? '-') ?><br>
           Registered: <?= e(fmt_datetime($u['created_at'])) ?> &middot; Last login: <?= e(fmt_datetime($u['last_login_at'])) ?><br>
           Posts: <?= (int)$posts_n->fetchColumn() ?></p>
        <p>Warnings this month: <span class="warn-count<?= $month_count >= WARNINGS_FOR_DEACTIVATION ? ' hot' : '' ?>"><?= $month_count ?></span> of <?= WARNINGS_FOR_DEACTIVATION ?>. The account is suspended automatically on warning <?= WARNINGS_FOR_DEACTIVATION ?> in a calendar month.</p>
    </div>
    <div class="card"><h3 class="card-title">Warning history (all months)</h3>
        <?php if (!$warnings): ?><p class="muted">No warnings.</p><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Category</th><th>Reason</th><th>By</th></tr></thead><tbody>
            <?php foreach ($warnings as $w): ?><tr><td><?= e(fmt_datetime($w['created_at'])) ?><?= $w['is_final'] ? ' <span class="badge badge-red">final</span>' : '' ?></td><td><?= e($w['violation_category']) ?></td><td><?= e($w['reason']) ?></td><td><?= e($w['admin_nick']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div>
    <div class="card"><h3 class="card-title">Deactivation history</h3>
        <?php if (!$deacts): ?><p class="muted">Never deactivated.</p><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Deactivated</th><th>Violation / reason</th><th>Warnings that month</th><th>Appeal</th><th>Reactivated</th></tr></thead><tbody>
            <?php foreach ($deacts as $d): ?><tr><td><?= e(fmt_datetime($d['deactivated_at'])) ?><br><span class="muted">by <?= e($d['admin_nick']) ?></span></td>
                <td><strong><?= e($d['violation_category']) ?></strong><?= $d['severe_override'] ? ' <span class="badge badge-orange">severe override</span>' : '' ?><br><?= e($d['reason']) ?></td>
                <td><?= (int)$d['warnings_in_month'] ?></td><td><?= e($d['appeal_status'] ? ucfirst($d['appeal_status']) : 'None') ?></td><td><?= e($d['reactivated_at'] ? fmt_datetime($d['reactivated_at']) : '-') ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div>
</div>
<aside>
    <?php if ($u['account_status'] === 'active'): ?>
    <div class="card"><h3 class="card-title">Issue a warning</h3>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="issue_warning">
            <div class="form-group"><label>Violation category</label><select name="category" required><option value="">Choose</option><?php foreach (VIOLATION_CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Reason (required)</label><textarea name="reason" required style="min-height:90px"></textarea></div>
            <div class="form-row"><div class="form-group"><label>Post # (optional)</label><input type="number" name="related_post_id" min="1" value="<?= get_int('post') ?: '' ?>"></div>
                <div class="form-group"><label>Comment # (optional)</label><input type="number" name="related_comment_id" min="1" value="<?= get_int('comment') ?: '' ?>"></div></div>
            <input type="hidden" name="related_report_id" value="<?= get_int('report') ?: '' ?>">
            <button class="btn btn-primary btn-sm" type="submit">Issue warning</button>
        </form>
    </div>
    <div class="card"><h3 class="card-title">Suspend account (severe violation)</h3>
        <p class="muted">Accounts are suspended automatically on the <?= WARNINGS_FOR_DEACTIVATION ?>rd warning in a calendar month. Use this only for a serious violation that cannot wait.</p>
        <form method="post" data-confirm="Suspend this account now? The student will not be able to log in."><?= csrf_field() ?><input type="hidden" name="action" value="deactivate">
            <div class="form-group"><label>Related violation</label><select name="category" required><option value="">Choose</option><?php foreach (VIOLATION_CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Reason (shown to the student)</label><textarea name="reason" required style="min-height:90px"></textarea></div>
            <button class="btn btn-danger btn-sm" type="submit">Suspend account</button>
        </form>
    </div>
    <?php else: ?>
    <div class="card"><h3 class="card-title">Reactivate account</h3>
        <form method="post" data-confirm="Reactivate this account?"><?= csrf_field() ?><input type="hidden" name="action" value="reactivate">
            <div class="form-group"><label>Note (required)</label><textarea name="reason" required style="min-height:90px"></textarea></div>
            <button class="btn btn-primary btn-sm" type="submit">Reactivate</button>
        </form>
        <p class="muted" style="margin-top:.5rem">To decide a student's appeal, use the <a href="<?= e(url('admin/appeals.php')) ?>">Appeals</a> page.</p>
    </div>
    <?php endif; ?>
</aside>
</div>
<?php include __DIR__ . '/../includes/admin/admin_footer.php'; ?>
