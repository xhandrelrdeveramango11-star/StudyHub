<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$uid = (int)$user['id'];
$errors = [];
if (is_post()) {
    csrf_check();
    $cur = (string)($_POST['current_password'] ?? ''); $new = (string)($_POST['new_password'] ?? ''); $conf = (string)($_POST['confirm_password'] ?? '');
    if (!password_verify($cur, $user['password_hash'])) $errors[] = 'Your current password is incorrect.';
    if (strlen($new) < PASSWORD_MIN || strlen($new) > 72) $errors[] = 'New password must be ' . PASSWORD_MIN . ' to 72 characters.';
    elseif ($new !== $conf) $errors[] = 'The new passwords do not match.';
    if (!$errors) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
        session_regenerate_id(true);
        flash('success', 'Password successfully changed.');
        redirect('student/settings.php');
    }
}
$page_title = 'Change Password';
include __DIR__ . '/../includes/header.php';
?>
<p><a class="btn btn-secondary btn-sm" href="<?= e(url('student/settings.php')) ?>">&lsaquo; Back to Settings</a></p>
<div class="card">
    <h3 class="card-title">Change password</h3>
    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" style="max-width:420px"><?= csrf_field() ?>
        <div class="form-group"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
        <div class="form-group"><label for="new_password">New password</label><input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
            <div class="help">At least <?= PASSWORD_MIN ?> characters.</div></div>
        <div class="form-group"><label for="confirm_password">Confirm new password</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required></div>
        <button class="btn btn-primary" type="submit">Change password</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
