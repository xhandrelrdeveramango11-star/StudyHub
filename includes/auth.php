<?php
// Starts the session and provides login/role checks. Include this at the top of every page.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}
require_once __DIR__ . '/csrf.php';

// The logged-in user row (re-read from the database on every request), or null.
function current_user(): ?array {
    global $pdo;
    static $cache = false;
    if ($cache !== false) return $cache;
    $cache = null;
    if (!empty($_SESSION['uid'])) {
        $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch();
        if ($u && array_key_exists('public_id', $u) && !$u['public_id'] && $u['role'] === 'member') {   // give older accounts an ID
            try {
                $pid = generate_public_id($pdo);
                $pdo->prepare('UPDATE users SET public_id = ? WHERE id = ? AND public_id IS NULL')->execute([$pid, $u['id']]);
                $u['public_id'] = $pid;
            } catch (Throwable $e) { /* try again on the next request */ }
        }
        if ($u && $u['account_status'] === 'active') $cache = $u;
        else unset($_SESSION['uid']);
    }
    return $cache;
}
function require_login(): array {
    $u = current_user();
    if (!$u || $u['role'] !== 'member') redirect('login.php');
    return $u;
}
function require_admin(): array {
    $u = current_user();
    if (!$u || $u['role'] !== 'admin') redirect('admin/login.php');
    return $u;
}

// Checks email + password for the given role. Returns [user or null, error message or null].
function attempt_login(string $email, string $password, string $role): array {
    global $pdo;
    if (($_SESSION['lock_until'] ?? 0) > time()) return [null, 'Too many attempts. Please wait a minute and try again.'];
    $st = $pdo->prepare('SELECT * FROM users WHERE email = ? AND role = ?');
    $st->execute([strtolower($email), $role]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) {
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        return [null, 'Incorrect email or password.'];
    }
    $_SESSION['fails'] = 0;
    return [$u, null];
}
// Starts the session for a verified user. Deactivated students only get the appeal page.
function complete_login(array $u): string {
    global $pdo;
    session_regenerate_id(true);
    unset($_SESSION['uid'], $_SESSION['limited_uid']);
    if ($u['account_status'] === 'deactivated') {
        $_SESSION['limited_uid'] = (int)$u['id'];
        return 'account-status.php';
    }
    $_SESSION['uid'] = (int)$u['id'];
    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$u['id']]);
    return $u['role'] === 'admin' ? 'admin/dashboard.php' : 'student/home.php';
}
