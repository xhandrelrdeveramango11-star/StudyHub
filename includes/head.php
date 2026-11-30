<?php
// Shared <head>. Set $page_title (and optionally $user, $is_admin_area) before including.
$html_theme = (!empty($user) && !empty($user['theme_preference'])) ? $user['theme_preference'] : 'light';
$asset_v = '?v=' . ASSET_VERSION;
?><!DOCTYPE html>
<html lang="en" data-theme="<?= e($html_theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? APP_NAME) ?> | <?= APP_NAME ?></title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(BASE_URL) ?>">
<link rel="icon" href="<?= e(url('assets/img/logo.svg')) ?>" type="image/svg+xml">
<?php include __DIR__ . '/theme_head.php'; ?>
<link rel="stylesheet" href="<?= e(url('assets/css/base.css') . $asset_v) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/layout.css') . $asset_v) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/bubbles.css') . $asset_v) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/calendar.css') . $asset_v) ?>">
<?php if (!empty($is_admin_area)): ?><link rel="stylesheet" href="<?= e(url('assets/css/admin.css') . $asset_v) ?>"><?php endif; ?>
</head>
