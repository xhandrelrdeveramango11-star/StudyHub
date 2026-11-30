<?php
// Suspends (deactivates) an account and records everything. Call it inside a database transaction.
// Used automatically when a student reaches 3 warnings in a calendar month, and for manual suspensions.
function suspend_account(PDO $pdo, int $user_id, int $admin_id, string $category, string $reason, int $warnings_in_month, int $severe): void {
    $pdo->prepare('INSERT INTO account_deactivations (user_id, deactivated_by, violation_category, reason, warnings_in_month, severe_override) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$user_id, $admin_id, $category, $reason, $warnings_in_month, $severe]);
    $pdo->prepare("UPDATE users SET account_status = 'deactivated' WHERE id = ?")->execute([$user_id]);
    notify($pdo, $user_id, 'deactivated', 'Your account has been suspended for violating the rules of StudyHub (' . $category . '). Log in to read the details and submit an appeal.');
    log_action($pdo, $admin_id, $severe ? 'suspend_severe' : 'auto_suspend', $user_id, 'user', $user_id, $category . ': ' . $reason);
}
