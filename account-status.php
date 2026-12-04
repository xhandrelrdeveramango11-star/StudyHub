<?php
// Deactivated students land here after entering the correct password. They can read the reason and appeal.
require_once __DIR__ . '/includes/auth.php';
$uid = (int)($_SESSION['limited_uid'] ?? 0);
if (!$uid) redirect('login.php');

$st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$uid]);
$u = $st->fetch();
if (!$u || $u['account_status'] !== 'deactivated') { unset($_SESSION['limited_uid']); flash('success', 'Your account is active again. Please log in.'); redirect('login.php'); }

$st = $pdo->prepare('SELECT * FROM account_deactivations WHERE user_id = ? AND reactivated_at IS NULL ORDER BY id DESC LIMIT 1');
$st->execute([$uid]);
$deact = $st->fetch();
if (!$deact) { flash('error', 'Your account status could not be found. Contact the administrator.'); redirect('login.php'); }

$st = $pdo->prepare('SELECT * FROM appeals WHERE deactivation_id = ?'); $st->execute([$deact['id']]);
$appeal = $st->fetch();
$errors = [];

if (is_post() && !$appeal) {
    csrf_check();
    $reason = post_str('reason'); $statement = post_str('statement');
    if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) $errors[] = 'Enter a reason for your appeal (3 to 150 characters).';
    if (mb_strlen($statement) < 20 || mb_strlen($statement) > 3000) $errors[] = 'Explain your appeal in at least 20 characters (max 3000).';
    if (!$errors) {
        try {
            $pdo->prepare('INSERT INTO appeals (deactivation_id, user_id, reason, statement) VALUES (?, ?, ?, ?)')
                ->execute([$deact['id'], $uid, $reason, $statement]);
            notify($pdo, $uid, 'appeal_received', 'Your appeal was received and is waiting for review.', 'account-status.php');
            flash('success', 'Appeal successfully submitted.');
            redirect('account-status.php');
        } catch (PDOException $ex) { $errors[] = 'An appeal was already submitted for this case.'; }
    }
}
$st = $pdo->prepare('SELECT * FROM warnings WHERE user_id = ? ORDER BY created_at DESC LIMIT 20'); $st->execute([$uid]);
$warnings = $st->fetchAll();

$page_title = 'Account status';
$page_scripts = [];
include __DIR__ . '/includes/public_header.php';
?>
<div class="card">
    <h2>Your account has been suspended</h2>
    <p><strong><?= e($u['nickname']) ?></strong>, you cannot use StudyHub while your account is suspended. Your posts and comments are kept.</p>
    <p><strong>Date:</strong> <?= e(fmt_datetime($deact['deactivated_at'])) ?><br>
       <strong>Violation:</strong> <?= e($deact['violation_category']) ?><br>
       <strong>Reason:</strong> <?= e($deact['reason']) ?></p>
</div>
<?php if ($warnings): ?>
<div class="card"><h3>Your warning history</h3>
    <?php foreach ($warnings as $w): ?><p><span class="muted"><?= e(fmt_datetime($w['created_at'])) ?></span> &middot; <strong><?= e($w['violation_category']) ?></strong>: <?= e($w['reason']) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card">
    <h3>Appeal</h3>
    <?php if ($appeal): ?>
        <p><strong>Submitted:</strong> <?= e(fmt_datetime($appeal['submitted_at'])) ?><br><strong>Status:</strong>
            <span class="badge <?= $appeal['status'] === 'pending' ? 'badge-orange' : ($appeal['status'] === 'approved' ? 'badge-green' : 'badge-red') ?>"><?= e(ucfirst($appeal['status'])) ?></span></p>
        <p><strong>Your reason:</strong> <?= e($appeal['reason']) ?></p>
        <?php if ($appeal['status'] === 'rejected'): ?>
            <div class="alert alert-error"><strong>Decision (<?= e(fmt_datetime($appeal['decided_at'])) ?>):</strong> <?= e($appeal['decision_note']) ?></div>
            <p class="muted">The decision on this case is final.</p>
        <?php elseif ($appeal['status'] === 'pending'): ?>
            <p class="muted">An administrator will review your appeal. Log in again later to check the decision.</p>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post"><?= csrf_field() ?>
            <div class="form-group"><label>Account</label><input type="text" value="<?= e($u['nickname']) ?>" disabled></div>
            <div class="form-group"><label for="reason">Reason for appeal</label><input type="text" id="reason" name="reason" maxlength="150" required></div>
            <div class="form-group"><label for="statement">Your explanation</label><textarea id="statement" name="statement" maxlength="3000" required></textarea></div>
            <button class="btn btn-primary" type="submit">Submit appeal</button>
        </form>
        <p class="muted" style="margin-top:.5rem">You can submit one appeal for this deactivation.</p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('logout.php')) ?>" style="margin-top:1rem"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" type="submit">Leave this page</button></form>
</div>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
