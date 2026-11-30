<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$uid = (int)$user['id'];
$errors = [];
$f = ['category' => '', 'subject' => '', 'description' => '', 'page_url' => ''];
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = post_str($k);
    if (!in_array($f['category'], PROBLEM_CATEGORIES, true)) $errors[] = 'Choose what kind of problem this is.';
    if (mb_strlen($f['subject']) < 3 || mb_strlen($f['subject']) > 120) $errors[] = 'The title must be 3 to 120 characters.';
    if (mb_strlen($f['description']) < 10 || mb_strlen($f['description']) > 2000) $errors[] = 'Describe the problem in 10 to 2000 characters.';
    if (mb_strlen($f['page_url']) > 255) $errors[] = 'The page or place is too long.';
    if (!$errors) {
        try {
            $pdo->prepare('INSERT INTO problem_reports (user_id, category, subject, description, page_url) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, $f['category'], $f['subject'], $f['description'], $f['page_url'] !== '' ? $f['page_url'] : null]);
            flash('success', 'Problem report successfully sent. Thank you!');
            redirect('student/settings-report.php');
        } catch (PDOException $ex) {
            $errors[] = 'Could not send the report. The database update (sql/update_v2.sql) may not be applied yet.';
        }
    }
}
$mine = [];
try {
    $st = $pdo->prepare('SELECT * FROM problem_reports WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 10');
    $st->execute([$uid]);
    $mine = $st->fetchAll();
} catch (PDOException $ex) { /* table not created yet */ }
$page_title = 'Report a Problem';
include __DIR__ . '/../includes/header.php';
?>
<p><a class="btn btn-secondary btn-sm" href="<?= e(url('student/settings.php')) ?>">&lsaquo; Back to Settings</a></p>
<div class="card">
    <h3 class="card-title">Report a problem</h3>
    <p class="muted">Found a bug or something confusing? Tell us. To report a person or a post, use the Report button on that post or comment instead.</p>
    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
        <div class="form-group"><label for="category">What kind of problem?</label>
            <select id="category" name="category" required><option value="">Choose one</option>
                <?php foreach (PROBLEM_CATEGORIES as $c): ?><option value="<?= e($c) ?>" <?= $f['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="subject">Short title</label><input type="text" id="subject" name="subject" maxlength="120" value="<?= e($f['subject']) ?>" required></div>
        <div class="form-group"><label for="description">What happened?</label><textarea id="description" name="description" maxlength="2000" required><?= e($f['description']) ?></textarea>
            <div class="help">Say what you did, what you expected, and what happened instead.</div></div>
        <div class="form-group"><label for="page_url">Where did it happen? (optional)</label><input type="text" id="page_url" name="page_url" maxlength="255" value="<?= e($f['page_url']) ?>" placeholder="Example: Study Calendar page"></div>
        <button class="btn btn-primary" type="submit">Send report</button>
    </form>
</div>
<?php if ($mine): ?>
<div class="card"><h3 class="card-title">Your recent reports</h3>
    <?php foreach ($mine as $m): ?>
        <div class="notice-item"><strong><?= e($m['subject']) ?></strong>
            <span class="badge <?= $m['status'] === 'resolved' ? 'badge-green' : ($m['status'] === 'in_progress' ? 'badge-orange' : 'badge-gray') ?>"><?= e(str_replace('_', ' ', ucfirst($m['status']))) ?></span>
            <div class="muted"><?= e($m['category']) ?> &middot; <?= e(fmt_datetime($m['created_at'])) ?></div>
            <?php if ($m['admin_note']): ?><div>Reply: <?= e($m['admin_note']) ?></div><?php endif; ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
