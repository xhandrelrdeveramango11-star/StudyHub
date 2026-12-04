<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
$is_member = $user && $user['role'] === 'member';
$page_title = 'Rules and Community Guidelines';
$page_scripts = $is_member ? [] : ['rules-gate.js'];
if ($is_member) include __DIR__ . '/includes/header.php';
else include __DIR__ . '/includes/public_header.php';
?>
<div class="card">
    <h2>StudyHub Rules and Community Guidelines</h2>
    <p class="muted">Version <?= e(TERMS_VERSION) ?></p>
    <p>StudyHub is for academic discussion and collaborative learning. By using it you agree to the following:</p>
    <ol class="rules-list">
        <li>StudyHub is intended for <strong>academic discussions only</strong>.</li>
        <li>Communicate <strong>respectfully</strong>. Respect other users' opinions.</li>
        <li>No harassment, bullying, or inappropriate content, including inappropriate images.</li>
        <li>Do not share personal contact information (yours or anyone else's), and do not post images that show private information.</li>
        <li>No impersonation or fake accounts.</li>
        <li>Do not post answers meant to help someone cheat on graded examinations or assignments.</li>
        <li>Give <strong>constructive</strong> comments and corrections.</li>
        <li>Do not intentionally spread misleading academic information.</li>
        <li>Private rooms are for the people the room creator chose. Do not share what is discussed in a private room.</li>
        <li>Administrators may issue warnings or suspend accounts for violations. A suspended account can submit an appeal.</li>
    </ol>
    <h3>Your information</h3>
    <p>Your real name and age are private by default. You choose whether to show them on your profile. Your nickname is always public.</p>
    <h3>Warnings and deactivation</h3>
    <p>Each warning is recorded with a reason. When a student receives three warnings in the same calendar month, the account is suspended automatically for violating these rules. Serious violations may be suspended sooner, with a written justification by the administrator. A suspended student can submit one appeal.</p>

    <div id="rules-end"></div>
    <div class="rules-actions">
        <?php if ($is_member): ?>
            <a class="btn btn-primary" href="<?= e(url('student/settings.php')) ?>">Back to Settings</a>
            <a class="btn btn-secondary" href="<?= e(url('student/home.php')) ?>">Go to Home</a>
        <?php else: ?>
            <a class="btn btn-primary" id="agree-btn" href="<?= e(url('register.php?agreed=1')) ?>">I have read and agree</a>
            <a class="btn btn-secondary" href="<?= e(url(($_GET['from'] ?? '') === 'register' ? 'register.php' : 'index.php')) ?>">Exit without agreeing</a>
            <span class="muted" id="agree-hint" hidden>Scroll to the end of the rules to continue.</span>
        <?php endif; ?>
    </div>
</div>
<?php
if ($is_member) include __DIR__ . '/includes/footer.php';
else include __DIR__ . '/includes/public_footer.php';
