<?php
require_once __DIR__ . '/includes/auth.php';
if (is_post()) {
    csrf_check();
    $to = (($_POST['to'] ?? '') === 'admin') ? 'admin/login.php' : 'login.php';
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    flash('info', 'You have been logged out.');
    redirect($to);
}
redirect('login.php');
