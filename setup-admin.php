<?php
// One-time page that creates the first administrator. It refuses to run if an admin already exists.
// DELETE this file right after use.
require_once __DIR__ . '/includes/db.php';

$exists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;
$message = '';
$error = '';

if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $nickname = trim($_POST['nickname'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!preg_match(NICKNAME_PATTERN, $nickname) || strlen($nickname) < NICKNAME_MIN || strlen($nickname) > NICKNAME_MAX) {
        $error = 'Nickname must be 3-30 characters: letters, numbers, underscore or dot.';
    } elseif (strlen($password) < PASSWORD_MIN) {
        $error = 'Password must be at least ' . PASSWORD_MIN . ' characters.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO users (email, password_hash, nickname, real_name, role)
             VALUES (?, ?, ?, 'Administrator', 'admin')"
        );
        $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $nickname]);
        $message = 'Administrator created. Now DELETE setup-admin.php from the server.';
        $exists = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>StudyHub admin setup</title></head>
<body style="font-family:sans-serif;max-width:420px;margin:2rem auto">
<h1>StudyHub admin setup</h1>
<?php if ($message): ?>
  <p style="color:green"><?= htmlspecialchars($message) ?></p>
<?php elseif ($exists): ?>
  <p>An administrator already exists. Delete this file.</p>
<?php else: ?>
  <?php if ($error): ?><p style="color:red"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post">
    <p><label>Admin email<br><input type="email" name="email" required style="width:100%"></label></p>
    <p><label>Admin nickname<br><input type="text" name="nickname" required style="width:100%"></label></p>
    <p><label>Password (min <?= PASSWORD_MIN ?> characters)<br><input type="password" name="password" required style="width:100%"></label></p>
    <p><button type="submit">Create administrator</button></p>
  </form>
<?php endif; ?>
</body></html>
