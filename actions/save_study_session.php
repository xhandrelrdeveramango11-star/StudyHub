<?php
// Saves a finished timer session. Only explicit sessions count as study time.
require_once __DIR__ . '/../includes/auth.php';
if (!is_post()) json_out(['ok' => false], 405);
csrf_check(true);
$user = current_user();
if (!$user || $user['role'] !== 'member') json_out(['ok' => false, 'message' => 'Please log in again.'], 401);

$subject = post_str('subject'); $notes = post_str('notes');
$duration = (int)($_POST['duration_seconds'] ?? 0);
$started = (int)($_POST['started_at'] ?? 0);
$now = time();
if (mb_strlen($subject) < 1 || mb_strlen($subject) > 100) json_out(['ok' => false, 'message' => 'Subject must be 1 to 100 characters.'], 422);
if (mb_strlen($notes) > 500) json_out(['ok' => false, 'message' => 'Notes can be at most 500 characters.'], 422);
if ($duration < STUDY_MIN_SECONDS) json_out(['ok' => false, 'message' => 'Sessions under 1 minute are not saved.'], 422);
if ($duration > STUDY_MAX_SECONDS) json_out(['ok' => false, 'message' => 'A single session can be at most 16 hours.'], 422);
if ($started < $now - 172800 || $started > $now + 60) json_out(['ok' => false, 'message' => 'The session start time looks wrong. Check your device clock.'], 422);

// The session is saved under the day it STARTED (Philippine time).
$pdo->prepare('INSERT INTO study_sessions (user_id, subject, study_date, start_time, end_time, duration_seconds, notes, source)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$user['id'], $subject, date('Y-m-d', $started), date('H:i:s', $started), date('H:i:s', $now), $duration, $notes !== '' ? $notes : null, 'timer']);
flash('success', 'Study session successfully saved.');
json_out(['ok' => true]);
