<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/posts.php';
require_once __DIR__ . '/../includes/upload.php';
$user = require_login();
$uid = (int)$user['id'];
$id = get_int('id');

$post = get_visible_post($pdo, $uid, $id);
$own_hidden = false;
if (!$post) {   // an owner may still open their own post that an administrator hid
    $st = $pdo->prepare(post_select_sql() . " WHERE p.id = :pid AND p.user_id = :uid AND p.status IN ('published','hidden')");
    $st->execute([':pid' => $id, ':uid' => $uid]);
    $post = $st->fetch() ?: null;
    $own_hidden = (bool)$post;
}
if (!$post) {
    http_response_code(404);
    $page_title = 'Not found'; $page_scripts = [];
    include __DIR__ . '/../includes/header.php';
    echo '<div class="card empty">This discussion is not available. It may have been removed, or it is in a private room.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
$is_owner = (int)$post['user_id'] === $uid;
$can_interact = $post['status'] === 'published';

// Saves a report about a post or comment. Returns an error text, or '' on success.
function submit_report(PDO $pdo, int $uid, string $type, int $post_id, ?int $comment_id): string {
    $reason = post_str('reason'); $desc = post_str('description');
    if (!in_array($reason, REPORT_REASONS, true)) return 'Choose a reason for the report.';
    if (mb_strlen($desc) > 500) return 'The description can be at most 500 characters.';
    if ($type === 'post') {
        $st = $pdo->prepare("SELECT id FROM reports WHERE reporter_id = ? AND content_type = 'post' AND post_id = ? AND status = 'pending'");
        $st->execute([$uid, $post_id]);
    } else {
        $st = $pdo->prepare("SELECT id FROM reports WHERE reporter_id = ? AND content_type = 'comment' AND comment_id = ? AND status = 'pending'");
        $st->execute([$uid, $comment_id]);
    }
    if ($st->fetch()) return 'You already reported this. An administrator will review it.';
    $pdo->prepare('INSERT INTO reports (reporter_id, content_type, post_id, comment_id, reason, description) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$uid, $type, $post_id, $comment_id, $reason, $desc !== '' ? $desc : null]);
    return '';
}

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    $back = 'student/post.php?id=' . $id;
    if ($action === 'delete_post') {
        if ($is_owner && delete_own_post($pdo, $uid, $id)) { flash('delete', 'Post successfully deleted.'); redirect('student/my-posts.php'); }
        flash('error', 'That post could not be deleted.'); redirect($back);
    }
    if (!$can_interact) { flash('error', 'This post is not open for new activity.'); redirect($back); }

    $comment_id = (int)($_POST['comment_id'] ?? 0);
    if ($action === 'add_comment') {
        $body = post_str('body');
        if (mb_strlen($body) < 1 || mb_strlen($body) > 2000) flash('error', 'A comment must be 1 to 2000 characters.');
        else {
            $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (?, ?, ?)')->execute([$id, $uid, $body]);
            flash('success', 'Comment successfully added.');
        }
    } elseif ($action === 'edit_comment') {
        $body = post_str('body');
        if (mb_strlen($body) < 1 || mb_strlen($body) > 2000) flash('error', 'A comment must be 1 to 2000 characters.');
        else {
            $st = $pdo->prepare("UPDATE comments SET body = ? WHERE id = ? AND post_id = ? AND user_id = ? AND status = 'visible'");
            $st->execute([$body, $comment_id, $id, $uid]);
            flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Comment successfully updated.' : 'You can only edit your own comments.');
        }
    } elseif ($action === 'delete_comment') {
        $st = $pdo->prepare("UPDATE comments SET status = 'deleted' WHERE id = ? AND post_id = ? AND user_id = ? AND status = 'visible'");
        $st->execute([$comment_id, $id, $uid]);
        flash($st->rowCount() ? 'delete' : 'error', $st->rowCount() ? 'Comment successfully deleted.' : 'You can only delete your own comments.');
    } elseif ($action === 'report_post') {
        if ($is_owner) flash('error', 'You cannot report your own post.');
        else { $err = submit_report($pdo, $uid, 'post', $id, null); flash($err ? 'error' : 'success', $err ?: 'Report successfully sent. An administrator will review it.'); }
    } elseif ($action === 'report_comment') {
        $st = $pdo->prepare("SELECT user_id FROM comments WHERE id = ? AND post_id = ? AND status = 'visible'");
        $st->execute([$comment_id, $id]);
        $c = $st->fetch();
        if (!$c) flash('error', 'That comment was not found.');
        elseif ((int)$c['user_id'] === $uid) flash('error', 'You cannot report your own comment.');
        else { $err = submit_report($pdo, $uid, 'comment', $id, $comment_id); flash($err ? 'error' : 'success', $err ?: 'Report successfully sent. An administrator will review it.'); }
    }
    redirect($back . '#comments');
}

// Record in reading history (one row per post; reopening only updates the time, so refreshes do not pile up).
if ($can_interact && !$own_hidden) {
    $pdo->prepare('INSERT INTO reading_history (user_id, post_id, last_viewed_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE last_viewed_at = NOW()')
        ->execute([$uid, $id]);
}
$st = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND post_id = ?'); $st->execute([$uid, $id]);
$is_fav = (bool)$st->fetchColumn();
$st = $pdo->prepare("SELECT c.*, u.nickname, u.profile_picture, u.user_type FROM comments c JOIN users u ON u.id = c.user_id
    WHERE c.post_id = ? AND c.status = 'visible' ORDER BY c.created_at, c.id LIMIT 300");
$st->execute([$id]);
$comments = $st->fetchAll();

$page_title = 'Discussion';
$page_scripts = ['favorites.js'];
include __DIR__ . '/../includes/header.php';

function report_form(string $action, ?int $comment_id = null): void { ?>
    <details><summary>Report</summary>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="<?= e($action) ?>">
            <?php if ($comment_id): ?><input type="hidden" name="comment_id" value="<?= (int)$comment_id ?>"><?php endif; ?>
            <div class="form-group"><label>Reason</label><select name="reason" required><option value="">Choose a reason</option>
                <?php foreach (REPORT_REASONS as $r): ?><option value="<?= e($r) ?>"><?= e($r) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Details (optional)</label><textarea name="description" maxlength="500" style="min-height:70px"></textarea></div>
            <button class="btn btn-secondary btn-sm" type="submit">Send report</button>
        </form></details>
<?php } ?>
<?php if ($own_hidden): ?><div class="alert alert-warning">An administrator hid this post. Only you can see it.</div><?php endif; ?>
<article class="card post-body">
    <h2><?= e($post['title']) ?></h2>
    <div class="meta">
        <?= avatar_img($post['profile_picture']) ?>
        <a href="<?= e(url('student/user.php?id=' . (int)$post['user_id'])) ?>"><?= e($post['nickname']) ?></a>
        <span class="badge badge-gray"><?= e(user_type_label($post)) ?></span>
        <span class="tag"><?= e($post['subject_name']) ?></span>
        <?php if ($post['room_name']): ?><a class="badge badge-gray" href="<?= e(url('student/room.php?id=' . (int)$post['room_id'])) ?>"><?= e($post['room_name']) ?><?= $post['room_visibility'] === 'private' ? ' (private)' : '' ?></a><?php endif; ?>
        <span class="muted"><?= e(fmt_datetime($post['created_at'])) ?></span>
        <?php if ($post['updated_at']): ?><span class="muted">edited <?= e(fmt_datetime($post['updated_at'])) ?></span><?php endif; ?>
    </div>
    <h3>Explain it simply</h3><div class="text"><?= e($post['explanation']) ?></div>
    <h3>What I don't understand</h3><div class="text"><?= e($post['questions']) ?></div>
    <?php if ($post['image_path']): ?><h3>Attached image</h3><a href="<?= e(post_image_url($id)) ?>" target="_blank" rel="noopener"><img class="post-image" src="<?= e(post_image_url($id)) ?>" alt="Image attached by the author"></a><?php endif; ?>
    <div class="btn-row" style="margin-top:1rem">
        <?php if ($can_interact): ?><button type="button" class="btn btn-secondary btn-sm fav-btn<?= $is_fav ? ' is-fav' : '' ?>" data-post="<?= $id ?>"><?= icon('star', 16) ?> <span class="fav-label"><?= $is_fav ? 'Saved to favorites' : 'Add to favorites' ?></span></button><?php endif; ?>
        <?php if ($is_owner && $can_interact): ?>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('student/edit-post.php?id=' . $id)) ?>">Edit post</a>
            <form method="post" class="inline-form" data-confirm="Delete this post? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="delete_post"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
        <?php endif; ?>
    </div>
    <?php if (!$is_owner && $can_interact) report_form('report_post'); ?>
</article>

<section class="card" id="comments">
    <h3 class="card-title"><?= count($comments) ?> comment<?= count($comments) === 1 ? '' : 's' ?></h3>
    <?php if (!$comments): ?><p class="muted">No comments yet. Share a correction, a question or another explanation.</p><?php endif; ?>
    <?php foreach ($comments as $c): $mine = (int)$c['user_id'] === $uid; ?>
        <div class="comment">
            <?= avatar_img($c['profile_picture'], 'avatar avatar-md') ?>
            <div class="comment-body">
                <div class="meta"><a href="<?= e(url('student/user.php?id=' . (int)$c['user_id'])) ?>"><strong><?= e($c['nickname']) ?></strong></a>
                    <span class="badge badge-gray"><?= e(user_type_label($c)) ?></span>
                    <span class="muted"><?= e(fmt_datetime($c['created_at'])) ?><?= $c['updated_at'] ? ' (edited)' : '' ?></span></div>
                <div class="text"><?= e($c['body']) ?></div>
                <?php if ($can_interact): ?>
                    <?php if ($mine): ?>
                        <div class="btn-row" style="margin-top:.35rem">
                            <details><summary>Edit</summary>
                                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="edit_comment"><input type="hidden" name="comment_id" value="<?= (int)$c['id'] ?>">
                                    <div class="form-group"><textarea name="body" maxlength="2000" required><?= e($c['body']) ?></textarea></div>
                                    <button class="btn btn-primary btn-sm" type="submit">Save</button></form></details>
                            <form method="post" class="inline-form" data-confirm="Delete this comment?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="comment_id" value="<?= (int)$c['id'] ?>"><button class="btn-link" type="submit">Delete</button></form>
                        </div>
                    <?php else: report_form('report_comment', (int)$c['id']); endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if ($can_interact): ?>
    <form method="post" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="add_comment">
        <div class="form-group"><label for="body">Add a comment</label><textarea id="body" name="body" maxlength="2000" required placeholder="Be respectful and constructive."></textarea></div>
        <button class="btn btn-primary" type="submit">Post comment</button>
    </form>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
