<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/home.php');

$page_title = 'Log in';
$page_scripts = [];
$error = ''; 
$email = '';
if (is_post()) {
    csrf_check();
    $email = post_str('email');
    [$u, $error] = attempt_login($email, (string)($_POST['password'] ?? ''), 'member');
    if ($u) redirect(complete_login($u));
}
include __DIR__ . '/includes/public_header.php';
?>
<div class="card">
    <div style="text-align:center"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="StudyHub" width="56" height="56"><h2>Log in to StudyHub</h2></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-group"><label for="email">Gmail address</label><input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus></div>
        <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
        <button class="btn btn-primary" type="submit">Log in</button>
    </form>
    <p class="muted" style="margin-top:.75rem">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</div>
<?php include __DIR__ . '/includes/about_system.php'; ?>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
