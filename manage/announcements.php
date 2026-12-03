<?php
require_once __DIR__ . '/../includes/functions.php';
$u = manage_user(); $uid = (int)$u['id']; $props = scope_properties($u); $ids = array_keys($props);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $aid = (int)($_POST['id'] ?? 0);
    if ($act === 'create') {
        $pid = (int)($_POST['property_id'] ?? 0); $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? ''); require_perm($u, $pid, 'can_post_announcements');
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150 || mb_strlen($body) < 3 || mb_strlen($body) > 3000) flash('error', 'Add a title and a message.');
        else { $needs = false; if ($u['role'] === 'staff') $needs = (bool)q('SELECT sp.announcements_need_approval FROM property_staff ps JOIN staff_permissions sp ON sp.property_staff_id=ps.id WHERE ps.staff_user_id=? AND ps.property_id=?', [$uid, $pid])->fetchColumn();
            q('INSERT INTO announcements (property_id, author_id, title, body, status) VALUES (?,?,?,?,?)', [$pid, $uid, $title, $body, $needs ? 'pending_approval' : 'published']);
            if (!$needs) foreach (q("SELECT o.tenant_id FROM room_occupants o JOIN rooms r ON r.id=o.room_id WHERE r.property_id=? AND o.status='active'", [$pid])->fetchAll(PDO::FETCH_COLUMN) as $t) notify((int)$t, 'New announcement: ' . $title, 'tenant/stay.php?tab=announcements');
            else { $own = (int)q('SELECT owner_id FROM properties WHERE id=?', [$pid])->fetchColumn(); notify($own, 'An announcement is waiting for your approval: ' . $title, 'manage/announcements.php'); }
            flash('success', $needs ? 'Sent to the owner for approval.' : 'Announcement published.'); }
    } else {
        $a = q('SELECT * FROM announcements WHERE id=?', [$aid])->fetch(); if (!$a || !in_array((int)$a['property_id'], $ids, true)) { http_response_code(403); exit('Not allowed.'); }
        if ($u['role'] !== 'owner' && (int)$a['author_id'] !== $uid) { http_response_code(403); exit('Only the owner or the author can change this.'); }
        if ($act === 'approve' && $u['role'] === 'owner') { q("UPDATE announcements SET status='published' WHERE id=?", [$aid]); foreach (q("SELECT o.tenant_id FROM room_occupants o JOIN rooms r ON r.id=o.room_id WHERE r.property_id=? AND o.status='active'", [$a['property_id']])->fetchAll(PDO::FETCH_COLUMN) as $t) notify((int)$t, 'New announcement: ' . $a['title'], 'tenant/stay.php?tab=announcements'); flash('success', 'Published.'); }
        elseif ($act === 'archive') { q("UPDATE announcements SET status='archived' WHERE id=?", [$aid]); flash('success', 'Archived. Tenants no longer see it.'); }
        elseif ($act === 'delete') { q('DELETE FROM announcements WHERE id=?', [$aid]); flash('success', 'Deleted.'); }
        elseif ($act === 'edit') { $t = trim($_POST['title'] ?? ''); $b = trim($_POST['body'] ?? ''); if ($t === '' || $b === '') flash('error', 'Title and message are required.'); else { q('UPDATE announcements SET title=?, body=? WHERE id=?', [$t, $b, $aid]); flash('success', 'Updated.'); } }
    }
    redirect('manage/announcements.php');
}
$rows = $ids ? q('SELECT a.*, p.name AS pname, u.full_name FROM announcements a JOIN properties p ON p.id=a.property_id JOIN users u ON u.id=a.author_id WHERE a.property_id IN (' . in_clause($ids) . ') ORDER BY (a.status="pending_approval") DESC, a.created_at DESC LIMIT 100', $ids)->fetchAll() : [];
$postable = array_filter($props, fn($n, $id) => can_do($u, (int)$id, 'can_post_announcements'), ARRAY_FILTER_USE_BOTH);
dash_header($u, 'Announcements', 'manage/announcements.php'); ?>
<?php if ($postable): ?><form method="post" class="card white"><?= csrf_field() ?><input type="hidden" name="action" value="create"><h3>New announcement</h3><div class="cols-2"><div class="field"><label>Property (visible to its current tenants)</label><select class="input" name="property_id"><?php foreach ($postable as $id => $n) echo '<option value="' . $id . '">' . e($n) . '</option>'; ?></select></div><div class="field"><label>Title</label><input class="input" name="title" required></div></div><div class="field"><label>Message</label><textarea class="input" name="body" rows="3" required></textarea></div><div class="form-actions"><button class="btn btn-glow">Publish</button></div></form>
<?php else: ?><p class="hint">You do not have permission to post announcements.</p><?php endif; ?>
<?php foreach ($rows as $a): $mine = $u['role'] === 'owner' || (int)$a['author_id'] === $uid; ?><div class="card white"><div class="row between"><h3><?= e($a['title']) ?></h3><?= status_chip($a['status']) ?></div><p class="muted"><?= e($a['pname']) ?> &middot; <?= e(substr($a['created_at'], 0, 16)) ?> &middot; <?= e($a['full_name']) ?></p><p class="mt"><?= nl2br(e($a['body'])) ?></p>
<?php if ($mine): ?><form method="post" class="row mt"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><?php if ($a['status'] === 'pending_approval' && $u['role'] === 'owner'): ?><button class="btn btn-glow btn-sm" name="action" value="approve">Approve and publish</button><?php endif; ?><?php if ($a['status'] !== 'archived'): ?><button class="btn btn-white btn-sm" name="action" value="archive">Archive</button><?php endif; ?><button class="btn btn-white btn-sm" name="action" value="delete" onclick="return confirm('Delete this announcement?')">Delete</button></form>
<details class="mt"><summary class="muted" style="cursor:pointer">Edit</summary><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><div class="field"><input class="input" name="title" value="<?= e($a['title']) ?>"></div><div class="field"><textarea class="input" name="body" rows="3"><?= e($a['body']) ?></textarea></div><div class="form-actions"><button class="btn btn-white btn-sm">Save changes</button></div></form></details><?php endif; ?></div>
<?php endforeach; if (!$rows) echo '<p class="muted">No announcements yet.</p>'; dash_footer();
