<?php
// Header for pages visitors can see without logging in (landing, login, register, rules).
include __DIR__ . '/head.php';
?>
<body class="public">
<?php include __DIR__ . '/bubbles.php'; ?>
<header class="public-bar">
    <a class="brand" href="<?= e(url('index.php')) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="32" height="32"><span>StudyHub</span></a>
    <nav class="public-nav">
        <a href="<?= e(url('rules.php')) ?>">Rules</a>
        <a href="<?= e(url('login.php')) ?>">Log in</a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Sign up</a>
        <button type="button" class="icon-btn" id="themeToggle" aria-label="Switch light/dark theme" title="Switch light/dark theme"><span class="show-light"><?= icon('moon') ?></span><span class="show-dark"><?= icon('sun') ?></span></button>
    </nav>
</header>
<main class="public-main<?= !empty($main_class) ? ' ' . e($main_class) : '' ?>">
<?php include __DIR__ . '/flashes.php'; ?>
