<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$page_title = 'Appearance';
include __DIR__ . '/../includes/header.php';
?>
<p><a class="btn btn-secondary btn-sm" href="<?= e(url('student/settings.php')) ?>">&lsaquo; Back to Settings</a></p>
<div class="card">
    <h3 class="card-title">Theme</h3>
    <p class="muted">Your choice is remembered on this device and on your account. You can also switch from the button at the top of any page.</p>
    <div class="btn-row">
        <button type="button" class="btn btn-secondary" data-set-theme="light"><?= icon('sun') ?> Light mode</button>
        <button type="button" class="btn btn-secondary" data-set-theme="dark"><?= icon('moon') ?> Dark mode</button>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
