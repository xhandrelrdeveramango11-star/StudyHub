<?php
// Phase 1 check page. DELETE this file after testing.
require_once __DIR__ . '/includes/db.php';
$expected = ['users','terms_acceptance','subject_tags','rooms','room_members','posts','comments',
             'favorites','reading_history','study_sessions','reports','warnings',
             'account_deactivations','appeals','notifications','moderation_logs','problem_reports','follows'];
$found = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$missing = array_diff($expected, $found);
$subjects = $pdo->query('SELECT COUNT(*) FROM subject_tags')->fetchColumn();
$admins   = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>StudyHub Phase 1 test</title></head>
<body style="font-family:sans-serif;max-width:600px;margin:2rem auto">
<h1>StudyHub Phase 1 test</h1>
<p>Database connection: <strong style="color:green">OK</strong></p>
<p>Tables found: <?= count(array_intersect($expected, $found)) ?> of <?= count($expected) ?> (expected 18)
<?php if ($missing): ?> &mdash; <strong style="color:red">missing: <?= htmlspecialchars(implode(', ', $missing)) ?></strong><?php endif; ?></p>
<p>Subject tags: <?= (int)$subjects ?> (expected 12)</p>
<p>Admin accounts: <?= (int)$admins ?> (expected 1 after running setup-admin.php)</p>
<p>PHP version: <?= htmlspecialchars(PHP_VERSION) ?> &middot; GD image library:
<?= extension_loaded('gd') ? 'available' : '<strong style="color:red">NOT available</strong>' ?></p>
<p>upload_max_filesize: <?= htmlspecialchars(ini_get('upload_max_filesize')) ?> &middot;
post_max_size: <?= htmlspecialchars(ini_get('post_max_size')) ?></p>
<p style="color:#b45309">Delete test-db.php and setup-admin.php when you are done.</p>
</body></html>
