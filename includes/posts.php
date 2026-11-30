<?php
// Helpers for reading posts. ONE rule decides who can see a post (visible_post_clause),
// so private-room posts can never leak into search, favorites, history or the home page.

// SQL condition: published post that is general, in a public room, or in a room the viewer belongs to.
// Needs the named parameter :viewer.
function visible_post_clause(string $p = 'p', string $r = 'r'): string {
    return "($p.status = 'published' AND ($p.room_id IS NULL OR ($r.status = 'active' AND ($r.visibility = 'public'
        OR EXISTS (SELECT 1 FROM room_members rm WHERE rm.room_id = $p.room_id AND rm.user_id = :viewer)))))";
}
function post_select_sql(): string {
    return "SELECT p.*, u.nickname, u.profile_picture, u.user_type, s.name AS subject_name,
            r.name AS room_name, r.visibility AS room_visibility,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = 'visible') AS comment_count
        FROM posts p JOIN users u ON u.id = p.user_id JOIN subject_tags s ON s.id = p.subject_id
        LEFT JOIN rooms r ON r.id = p.room_id";
}
// $where starts with ' AND ...' and uses named parameters from $params.
function fetch_posts(PDO $pdo, int $viewer, string $where, array $params, int $limit, int $offset, string $order = 'p.created_at DESC'): array {
    $sql = post_select_sql() . ' WHERE ' . visible_post_clause() . $where
         . ' ORDER BY ' . $order . ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
    $params[':viewer'] = $viewer;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
function count_posts(PDO $pdo, int $viewer, string $where, array $params): int {
    $sql = 'SELECT COUNT(*) FROM posts p LEFT JOIN rooms r ON r.id = p.room_id WHERE ' . visible_post_clause() . $where;
    $params[':viewer'] = $viewer;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int)$st->fetchColumn();
}
// One post the viewer may open, or null.
function get_visible_post(PDO $pdo, int $viewer, int $post_id): ?array {
    $rows = fetch_posts($pdo, $viewer, ' AND p.id = :pid', [':pid' => $post_id], 1, 0);
    return $rows[0] ?? null;
}

// One list row (used on home, explore, favorites, rooms, profiles).
function render_post_row(array $p): string {
    ob_start(); ?>
    <article class="post-row">
        <a class="post-title" href="<?= e(url('student/post.php?id=' . (int)$p['id'])) ?>"><?= e($p['title']) ?></a>
        <p class="post-excerpt"><?= e(excerpt($p['explanation'], 180)) ?></p>
        <div class="meta">
            <?= avatar_img($p['profile_picture']) ?>
            <a href="<?= e(url('student/user.php?id=' . (int)$p['user_id'])) ?>"><?= e($p['nickname']) ?></a>
            <span class="tag"><?= e($p['subject_name']) ?></span>
            <?php if (!empty($p['room_name'])): ?>
                <span class="badge badge-gray"><?= e($p['room_name']) ?><?= $p['room_visibility'] === 'private' ? ' (private)' : '' ?></span>
            <?php endif; ?>
            <?php if ($p['image_path']): ?><span class="badge badge-gray">Image</span><?php endif; ?>
            <span class="muted"><?= e(fmt_datetime($p['created_at'])) ?></span>
            <span class="muted"><?= (int)$p['comment_count'] ?> comments</span>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

// Owner deletes their own post (soft delete). The image file is removed to save hosting space.
function delete_own_post(PDO $pdo, int $uid, int $post_id): bool {
    $st = $pdo->prepare("SELECT image_path FROM posts WHERE id = ? AND user_id = ? AND status <> 'deleted'");
    $st->execute([$post_id, $uid]);
    $row = $st->fetch();
    if (!$row) return false;
    $pdo->prepare("UPDATE posts SET status = 'deleted', image_path = NULL WHERE id = ?")->execute([$post_id]);
    delete_image($row['image_path']);
    return true;
}
