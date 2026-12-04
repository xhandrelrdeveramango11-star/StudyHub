<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/home.php');
$page_title = 'Learn together';
$page_scripts = [];
include __DIR__ . '/includes/public_header.php';
?>
<section class="hero">
    <h1>Explain it simply. Learn it better.</h1>
    <p>StudyHub is a place for students and teachers to share lessons in their own words, ask questions, and discuss in public or private rooms.</p>
    <div class="btn-row" style="justify-content:center">
        <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Create an account</a>
        <a class="btn btn-secondary" href="<?= e(url('login.php')) ?>">Log in</a>
    </div>
</section>
<div class="card">
    <h3>How it works</h3>
    <p><strong>Study posts.</strong> Write what you understand and what you do not. Attach a photo of the problem if it helps.</p>
    <p><strong>Rooms.</strong> Open a public room, or a private room only the people you choose can join.</p>
    <p><strong>Study calendar.</strong> Time your sessions, keep a streak and print your weekly, monthly or yearly progress.</p>
</div>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
