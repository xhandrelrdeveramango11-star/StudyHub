<?php
// Administrator page header. Before including: $admin = require_admin(); set $page_title.
$user = $admin;
$is_admin_area = true;
include __DIR__ . '/../head.php';
?>
<body class="app admin-area">
<?php include __DIR__ . '/../bubbles.php'; ?>
<div class="shell">
<?php include __DIR__ . '/admin_sidebar.php'; ?>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="content-wrap">
    <header class="topbar">
        <button type="button" class="icon-btn mobile-only" id="mobileMenuBtn" aria-label="Open menu"><?= icon('menu') ?></button>
        <h1 class="topbar-title"><?= e($page_title) ?></h1>
        <div class="topbar-actions">
            <button type="button" class="icon-btn" id="themeToggle" aria-label="Switch light/dark theme" title="Switch light/dark theme"><span class="show-light"><?= icon('moon') ?></span><span class="show-dark"><?= icon('sun') ?></span></button>
            <span class="topbar-user"><?= icon('shield', 18) ?><span><?= e($admin['nickname']) ?></span></span>
        </div>
    </header>
    <main class="main" id="main">
        <div class="container container-wide">
            <?php include __DIR__ . '/../flashes.php'; ?>
