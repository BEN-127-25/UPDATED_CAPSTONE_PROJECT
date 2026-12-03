<?php
require_once __DIR__ . '/../includes/functions.php';
$u = manage_user(); $uid = (int)$u['id']; $ids = managed_property_ids($u);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $rid = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    $r = q("SELECT x.*, p.name AS pname FROM reservations x JOIN properties p ON p.id=x.property_id WHERE x.id=? AND x.status='pending'", [$rid])->fetch();
    if (!$r || !in_array((int)$r['property_id'], $ids, true)) { http_response_code(403); exit('Not allowed.'); }
    require_perm($u, (int)$r['property_id'], 'can_approve_reservations'); $note = trim($_POST['note'] ?? '');
    if ($act === 'reject') {
        q("UPDATE reservations SET status='rejected', decided_by=?, decided_at=NOW(), decision_note=? WHERE id=?", [$uid, $note ?: null, $rid]);
        notify((int)$r['tenant_id'], 'Your reservation for ' . $r['pname'] . ' was not approved.' . ($note ? ' Note: ' . $note : ''), 'tenant/reservations.php'); log_activity($uid, 'reservation_rejected', "res $rid"); flash('success', 'Reservation rejected.');
    } elseif ($act === 'approve') {
        $target = (int)($_POST['room_id'] ?? $r['room_id']);
        if ($target !== (int)$r['room_id']) require_perm($u, (int)$r['property_id'], 'can_assign_rooms');
        db()->beginTransaction();
        try {
            $room = q('SELECT * FROM rooms WHERE id=? AND property_id=? FOR UPDATE', [$target, $r['property_id']])->fetch(); if (!$room) throw new RuntimeException('Choose a room in this property.');
            if (!in_array($room['status'], ['available', 'occupied'], true)) throw new RuntimeException('That room is under maintenance or unavailable.');
            $active = (int)q("SELECT COUNT(*) FROM room_occupants WHERE room_id=? AND status='active'", [$target])->fetchColumn();
            if ($active >= (int)$room['capacity']) throw new RuntimeException('That room is already at full capacity.');
            if (q("SELECT 1 FROM room_occupants WHERE room_id=? AND tenant_id=? AND status='active'", [$target, $r['tenant_id']])->fetchColumn()) throw new RuntimeException('This tenant is already assigned to that room.');
            q("UPDATE reservations SET status='approved', room_id=?, decided_by=?, decided_at=NOW(), decision_note=? WHERE id=?", [$target, $uid, $note ?: null, $rid]);
            q('INSERT INTO room_occupants (room_id, tenant_id, reservation_id, move_in_date) VALUES (?,?,?,?)', [$target, $r['tenant_id'], $rid, $r['move_in_date']]); $oid = (int)db()->lastInsertId();
            $end = (new DateTime($r['move_in_date']))->modify('+' . (int)$r['stay_months'] . ' months')->format('Y-m-d'); $dueDay = min(28, (int)date('j', strtotime($r['move_in_date'])));
            q('INSERT INTO rental_agreements (occupant_id, monthly_rent, due_day, start_date, end_date) VALUES (?,?,?,?,?)', [$oid, $room['monthly_price'], $dueDay, $r['move_in_date'], $end]);
            q('INSERT INTO payments (occupant_id, reservation_id, period_month, amount_due, due_date) VALUES (?,?,?,?,?)', [$oid, $rid, date('Y-m-01', strtotime($r['move_in_date'])), $room['monthly_price'], $r['move_in_date']]);
            sync_room_status($target); db()->commit();
            notify((int)$r['tenant_id'], 'Your reservation for ' . $r['pname'] . ', room ' . $room['room_number'] . ' was approved. Your rental dashboard is now open.', 'tenant/stay.php'); log_activity($uid, 'reservation_approved', "res $rid"); flash('success', 'Approved. The tenant now has access to their rental dashboard.');
        } catch (RuntimeException $ex) { db()->rollBack(); flash('error', $ex->getMessage()); } catch (Throwable $ex) { if (db()->inTransaction()) db()->rollBack(); throw $ex; }
    }
    redirect('manage/reservations.php');
}
$st = $_GET['status'] ?? ''; $rows = [];
if ($ids) { $sql = 'SELECT x.*, p.name AS pname, r.room_number, t.full_name, t.email, t.phone FROM reservations x JOIN properties p ON p.id=x.property_id JOIN rooms r ON r.id=x.room_id JOIN users t ON t.id=x.tenant_id WHERE x.property_id IN (' . in_clause($ids) . ')'; $args = $ids;
    if (in_array($st, ['pending', 'approved', 'rejected', 'cancelled'], true)) { $sql .= ' AND x.status=?'; $args[] = $st; } $rows = q($sql . ' ORDER BY (x.status="pending") DESC, x.created_at DESC LIMIT 200', $args)->fetchAll(); }
dash_header($u, 'Reservations', 'manage/reservations.php'); ?>
<div class="toolbar"><?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $k => $l) echo '<a class="btn btn-sm ' . ($st === $k ? 'btn-glow' : 'btn-white') . '" href="?status=' . $k . '">' . $l . '</a>'; ?></div>
<?php foreach ($rows as $r): $can = can_do($u, (int)$r['property_id'], 'can_approve_reservations'); $canAssign = can_do($u, (int)$r['property_id'], 'can_assign_rooms'); ?>
<div class="card white"><div class="row between"><h3><?= e($r['full_name']) ?> &middot; <?= e($r['pname']) ?>, Room <?= e($r['room_number']) ?></h3><?= status_chip($r['status']) ?></div>
<p class="muted">Move-in <?= e($r['move_in_date']) ?> &middot; <?= (int)$r['stay_months'] ?> month(s) &middot; <?= e($r['phone'] ?? 'No phone') ?> &middot; <?= e($r['email']) ?></p>
<?php if ($r['emergency_contact_name'] || $r['emergency_contact_phone']): ?><p class="muted">Emergency contact: <?= e(trim($r['emergency_contact_name'] . ' ' . $r['emergency_contact_phone'])) ?></p><?php endif; ?><?php if ($r['message']): ?><p class="mt"><?= nl2br(e($r['message'])) ?></p><?php endif; ?>
<?php if ($r['decision_note']): ?><p class="muted">Decision note: <?= e($r['decision_note']) ?></p><?php endif; ?>
<?php if ($r['status'] === 'pending'): if ($can): $free = q('SELECT r.id, r.room_number, ' . FREE_SLOTS_SQL . ' AS fs FROM rooms r WHERE r.property_id=? AND r.status IN ("available","occupied")', [$r['property_id']])->fetchAll(); ?>
<form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><div class="row"><?php if ($canAssign): ?><select class="input" name="room_id" style="max-width:240px"><?php foreach ($free as $f) { $ok = (int)$f['id'] === (int)$r['room_id'] || (int)$f['fs'] > 0; if ($ok) echo '<option value="' . (int)$f['id'] . '"' . ((int)$f['id'] === (int)$r['room_id'] ? ' selected' : '') . '>Room ' . e($f['room_number']) . ((int)$f['id'] === (int)$r['room_id'] ? ' (requested)' : '') . '</option>'; } ?></select><?php endif; ?>
<input class="input" name="note" placeholder="Note to tenant (optional)" style="max-width:300px"><button class="btn btn-glow btn-sm" name="action" value="approve">Approve and assign</button><button class="btn btn-white btn-sm" name="action" value="reject">Reject</button></div></form>
<?php else: ?><p class="hint mt">Waiting for the owner to approve. You can contact the applicant using the details above.</p><?php endif; endif; ?></div>
<?php endforeach; if (!$rows) echo '<p class="muted">No reservations.</p>'; dash_footer();
