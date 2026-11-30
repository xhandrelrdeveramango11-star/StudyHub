<?php
require_once __DIR__ . '/../includes/auth.php';
$cu = current_user();
if ($cu && $cu['role'] === 'admin') redirect('admin/dashboard.php');
$page_title = 'Administrator login';
$page_scripts = [];
$error = ''; $email = '';
if (is_post()) {
    csrf_check();
    $email = post_str('email');
    [$u, $error] = attempt_login($email, (string)($_POST['password'] ?? ''), 'admin');
    if ($u) redirect(complete_login($u));
}
include __DIR__ . '/../includes/public_header.php';
?>
<div class="card">
    <h2>Administrator login</h2>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
        <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus></div>
        <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
        <button class="btn btn-primary" type="submit">Log in</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/public_footer.php'; ?>
