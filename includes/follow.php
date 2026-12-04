<?php
// Helpers for the follow system. "Follow" is one-way: you can follow someone without them following you back.

function follow_tables_ok(PDO $pdo): bool {          // false until sql/update_v3.sql has been imported
    static $ok = null;
    if ($ok !== null) return $ok;
    try { $pdo->query('SELECT 1 FROM follows LIMIT 1'); $ok = true; } catch (PDOException $e) { $ok = false; }
    return $ok;
}
// [followers, following] for a user (only active accounts are counted)
function follow_counts(PDO $pdo, int $uid): array {
    $a = $pdo->prepare("SELECT COUNT(*) FROM follows f JOIN users u ON u.id = f.follower_id WHERE f.following_id = ? AND u.account_status = 'active'");
    $a->execute([$uid]);
    $b = $pdo->prepare("SELECT COUNT(*) FROM follows f JOIN users u ON u.id = f.following_id WHERE f.follower_id = ? AND u.account_status = 'active'");
    $b->execute([$uid]);
    return [(int)$a->fetchColumn(), (int)$b->fetchColumn()];
}
function is_following(PDO $pdo, int $me, int $target): bool {
    $st = $pdo->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?');
    $st->execute([$me, $target]);
    return (bool)$st->fetchColumn();
}
// May $viewer see $owner's followers / following list? ($type is 'followers' or 'following'.)
function list_visible(array $owner, string $type, int $viewer): bool {
    if ((int)$owner['id'] === $viewer) return true;
    $col = $type === 'followers' ? 'followers_visibility' : 'following_visibility';
    return !array_key_exists($col, $owner) || $owner[$col] === 'public';
}
function follow_button(int $id, string $nick, bool $following): string {
    return '<button type="button" class="btn btn-sm follow-btn ' . ($following ? 'btn-secondary is-following' : 'btn-primary') . '" data-user="' . $id . '" data-nick="' . e($nick) . '">'
         . '<span class="follow-label">' . ($following ? 'Following' : 'Follow') . '</span></button>';
}
// One person in a list. $p needs: id, nickname, profile_picture, user_type, course, bio, i_follow.
function render_person_row(array $p, int $viewer): string {
    ob_start(); ?>
    <div class="person-row">
        <a href="<?= e(url('student/user.php?id=' . (int)$p['id'])) ?>"><?= avatar_img($p['profile_picture'], 'avatar avatar-md') ?></a>
        <div class="person-info">
            <a href="<?= e(url('student/user.php?id=' . (int)$p['id'])) ?>"><strong><?= e($p['nickname']) ?></strong></a>
            <span class="badge badge-gray"><?= e(user_type_label($p)) ?></span>
            <?php if (!empty($p['public_id'])): ?><span class="muted idtag"><?= e($p['public_id']) ?></span><?php endif; ?>
            <?php if (!empty($p['course'])): ?><div class="muted"><?= e($p['course']) ?></div><?php endif; ?>
            <?php if (!empty($p['bio'])): ?><div class="muted"><?= e(excerpt($p['bio'], 90)) ?></div><?php endif; ?>
        </div>
        <?php if ((int)$p['id'] !== $viewer) echo follow_button((int)$p['id'], $p['nickname'], (bool)$p['i_follow']); ?>
    </div>
    <?php
    return ob_get_clean();
}
