<?php
// Helpers for discussion rooms (public or private).

// The room if this user may see it (public, or they are a member), else null.
function get_room_for_user(PDO $pdo, int $room_id, int $uid): ?array {
    $st = $pdo->prepare("SELECT r.*, u.nickname AS owner_nick,
            (SELECT member_role FROM room_members WHERE room_id = r.id AND user_id = :u) AS my_role
        FROM rooms r JOIN users u ON u.id = r.owner_id
        WHERE r.id = :r AND r.status = 'active'");
    $st->execute([':u' => $uid, ':r' => $room_id]);
    $room = $st->fetch();
    if (!$room) return null;
    if ($room['visibility'] === 'private' && $room['my_role'] === null) return null;
    return $room;
}
function room_member_count(PDO $pdo, int $room_id): int {
    $st = $pdo->prepare('SELECT COUNT(*) FROM room_members WHERE room_id = ?');
    $st->execute([$room_id]);
    return (int)$st->fetchColumn();
}
// Rooms the user belongs to (used for the "post to" dropdown).
function my_rooms(PDO $pdo, int $uid): array {
    $st = $pdo->prepare("SELECT r.id, r.name, r.visibility FROM rooms r
        JOIN room_members m ON m.room_id = r.id AND m.user_id = ?
        WHERE r.status = 'active' ORDER BY r.name");
    $st->execute([$uid]);
    return $st->fetchAll();
}
function add_room_member(PDO $pdo, array $room, int $uid, ?int $added_by): bool {
    if (room_member_count($pdo, (int)$room['id']) >= ROOM_MAX_MEMBERS) return false;
    $st = $pdo->prepare('INSERT IGNORE INTO room_members (room_id, user_id, member_role, added_by) VALUES (?, ?, ?, ?)');
    $st->execute([$room['id'], $uid, 'member', $added_by]);
    return $st->rowCount() > 0;
}
// Adds members from a list of nicknames. Returns [added nicknames, problems].
function add_members_by_nicknames(PDO $pdo, array $room, string $input, int $by): array {
    $names = array_slice(array_unique(preg_split('/[\s,;]+/', $input, -1, PREG_SPLIT_NO_EMPTY)), 0, ROOM_MAX_MEMBERS);
    $added = []; $problems = [];
    $find = $pdo->prepare("SELECT id, nickname FROM users WHERE nickname = ? AND role = 'member' AND account_status = 'active'");
    foreach ($names as $n) {
        $find->execute([$n]);
        $u = $find->fetch();
        if (!$u) { $problems[] = $n . ' (not found)'; continue; }
        if ((int)$u['id'] === $by) continue;
        if (add_room_member($pdo, $room, (int)$u['id'], $by)) {
            $added[] = $u['nickname'];
            notify($pdo, (int)$u['id'], 'room_added', 'You were added to the room "' . $room['name'] . '".', 'student/room.php?id=' . (int)$room['id']);
        } else {
            $problems[] = $u['nickname'] . ' (already a member or room is full)';
        }
    }
    return [$added, $problems];
}
