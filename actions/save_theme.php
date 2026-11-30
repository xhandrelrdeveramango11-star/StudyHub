<?php
require_once __DIR__ . '/../includes/auth.php';
if (!is_post()) json_out(['ok' => false], 405);
csrf_check(true);
$user = current_user();
if (!$user) json_out(['ok' => false, 'message' => 'Not logged in.'], 401);
$theme = $_POST['theme'] ?? '';
if (!in_array($theme, ['light', 'dark'], true)) json_out(['ok' => false, 'message' => 'Invalid theme.'], 422);
$pdo->prepare('UPDATE users SET theme_preference = ? WHERE id = ?')->execute([$theme, $user['id']]);
json_out(['ok' => true]);
