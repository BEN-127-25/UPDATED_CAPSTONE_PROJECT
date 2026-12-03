<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('tenant'); $uid = (int)$u['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $rid = (int)($_POST['id'] ?? 0);
    $r = q("SELECT x.id, x.property_id, p.owner_id, p.name FROM reservations x JOIN properties p ON p.id=x.property_id WHERE x.id=? AND x.tenant_id=? AND x.status='pending'", [$rid, $uid])->fetch();
    if ($r) { q("UPDATE reservations SET status='cancelled' WHERE id=?", [$rid]); notify((int)$r['owner_id'], 'A tenant cancelled a reservation for ' . $r['name'] . '.', 'manage/reservations.php'); flash('success', 'Reservation cancelled.'); }
    else flash('error', 'Only pending reservations can be cancelled.');
    redirect('tenant/reservations.php');
}
$rows = q('SELECT x.*, p.name, r.room_number FROM reservations x JOIN properties p ON p.id=x.property_id JOIN rooms r ON r.id=x.room_id WHERE x.tenant_id=? ORDER BY x.created_at DESC', [$uid])->fetchAll();
dash_header($u, 'Reservations', 'tenant/reservations.php'); ?>
<div class="table-wrap"><table><thead><tr><th>Property</th><th>Room</th><th>Move-in</th><th>Stay</th><th>Status</th><th>Note</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['room_number']) ?></td><td><?= e($r['move_in_date']) ?></td><td><?= (int)$r['stay_months'] ?> mo.</td><td><?= status_chip($r['status']) ?></td><td><?= e($r['decision_note'] ?? '') ?></td>
<td><?php if ($r['status'] === 'pending'): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-white btn-sm">Cancel</button></form><?php elseif ($r['status'] === 'approved'): ?><a class="btn btn-glow btn-sm" href="<?= url('tenant/stay.php') ?>">Open my stay</a><?php endif; ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="muted">No reservations yet. <a href="' . e(url('browse.php')) . '" style="text-decoration:underline">Find rentals</a></td></tr>'; ?></tbody></table></div>
<?php dash_footer();
