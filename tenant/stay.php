<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('tenant'); $uid = (int)$u['id']; refresh_overdue();
$occSql = 'SELECT o.*, r.room_number, r.room_type, r.capacity, r.property_id, p.name AS pname, p.owner_id, p.rules, p.barangay, p.address_note, ra.monthly_rent, ra.due_day, ra.terms, ra.start_date, ra.end_date, ra.deposit_paid, x.stay_months, x.emergency_contact_name, x.emergency_contact_phone
  FROM room_occupants o JOIN rooms r ON r.id=o.room_id JOIN properties p ON p.id=r.property_id LEFT JOIN rental_agreements ra ON ra.occupant_id=o.id LEFT JOIN reservations x ON x.id=o.reservation_id
  WHERE o.tenant_id=? AND o.status=\'active\'';
$oid = (int)($_GET['o'] ?? 0); $all = q($occSql . ' ORDER BY o.id', [$uid])->fetchAll(); $occ = null;
foreach ($all as $a) if (!$oid || (int)$a['id'] === $oid) { $occ = $a; break; }
if (!$occ) { dash_header($u, 'My stay', 'tenant/stay.php'); echo '<div class="card white"><h3>Your rental dashboard is not active yet</h3><p>It opens after an owner approves your reservation and assigns you to a room.</p><p class="mt"><a class="btn btn-glow" href="' . e(url('tenant/reservations.php')) . '">View reservations</a></p></div>'; dash_footer(); exit; }
$oid = (int)$occ['id']; $pid = (int)$occ['property_id']; $self = 'tenant/stay.php?o=' . $oid;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'maintenance') {
        $cat = $_POST['category'] ?? ''; $desc = trim($_POST['description'] ?? ''); $pri = $_POST['priority'] ?? 'normal';
        if (!in_array($cat, ['plumbing', 'electrical', 'facility', 'cleaning', 'other'], true) || mb_strlen($desc) < 5 || mb_strlen($desc) > 2000 || !in_array($pri, ['low', 'normal', 'high', 'urgent'], true)) flash('error', 'Choose a category and describe the problem (at least 5 characters).');
        else {
            $photo = null; if (!empty($_FILES['photo']['name'])) { $photo = upload_image($_FILES['photo'], 'maintenance'); if (!$photo) { flash('error', 'The photo must be a JPG, PNG or WebP image under 4 MB.'); redirect($self . '&tab=maintenance'); } }
            q('INSERT INTO maintenance_requests (occupant_id, room_id, category, description, photo_path, priority) VALUES (?,?,?,?,?,?)', [$oid, $occ['room_id'], $cat, $desc, $photo, $pri]);
            notify((int)$occ['owner_id'], 'New maintenance request: room ' . $occ['room_number'] . ', ' . $occ['pname'] . '.', 'manage/maintenance.php');
            foreach (q('SELECT staff_user_id FROM property_staff WHERE property_id=?', [$pid])->fetchAll(PDO::FETCH_COLUMN) as $s) notify((int)$s, 'New maintenance request at ' . $occ['pname'] . '.', 'manage/maintenance.php');
            flash('success', 'Request submitted.');
        }
        redirect($self . '&tab=maintenance');
    }
    if ($act === 'review') {
        $rt = (int)($_POST['rating'] ?? 0); $cm = trim($_POST['comment'] ?? '');
        if ($rt < 1 || $rt > 5 || mb_strlen($cm) > 1500) flash('error', 'Choose a rating from 1 to 5.');
        else { q('REPLACE INTO reviews (property_id, tenant_id, rating, comment) VALUES (?,?,?,?)', [$pid, $uid, $rt, $cm ?: null]); flash('success', 'Thank you. Your review is published.'); }
        redirect($self . '&tab=review');
    }
    if ($act === 'privacy') { q('UPDATE room_occupants SET show_in_building_directory=? WHERE id=? AND tenant_id=?', [!empty($_POST['show']) ? 1 : 0, $oid, $uid]); flash('success', 'Privacy setting saved.'); redirect($self); }
}
$tab = $_GET['tab'] ?? 'overview'; $tabs = ['overview' => 'Room and building', 'calendar' => 'Calendar', 'payments' => 'Payments', 'info' => 'My rental info', 'announcements' => 'Announcements', 'maintenance' => 'Maintenance', 'review' => 'Review'];
if (!isset($tabs[$tab])) $tab = 'overview';
dash_header($u, $occ['pname'] . ', Room ' . $occ['room_number'], 'tenant/stay.php'); ?>
<?php if (count($all) > 1): ?><div class="toolbar"><?php foreach ($all as $a) echo '<a class="btn btn-sm ' . ((int)$a['id'] === $oid ? 'btn-glow' : 'btn-white') . '" href="' . e(url('tenant/stay.php?o=' . (int)$a['id'])) . '">' . e($a['pname'] . ' ' . $a['room_number']) . '</a>'; ?></div><?php endif; ?>
<div class="tabs"><?php foreach ($tabs as $k => $l) echo '<a class="' . ($tab === $k ? 'active' : '') . '" href="' . e(url($self . '&tab=' . $k)) . '">' . e($l) . '</a>'; ?></div>
<?php
if ($tab === 'overview') {
    $rooms = q('SELECT r.id, r.room_number, r.room_type, r.status FROM rooms r WHERE r.property_id=? ORDER BY r.room_number', [$pid])->fetchAll();
    $dir = q("SELECT o.room_id, u.full_name FROM room_occupants o JOIN users u ON u.id=o.tenant_id JOIN rooms r ON r.id=o.room_id WHERE r.property_id=? AND o.status='active' AND o.show_in_building_directory=1 AND o.tenant_id<>?", [$pid, $uid])->fetchAll();
    $names = []; foreach ($dir as $d) $names[$d['room_id']][] = $d['full_name']; ?>
<div class="cols-2" style="align-items:start"><div class="card white"><h3><?= e($occ['pname']) ?></h3><ul class="factor-list"><li><span>Barangay</span><span><?= e($occ['barangay']) ?></span></li><li><span>Your room</span><span><?= e($occ['room_number']) ?> (<?= e(ROOM_TYPES[$occ['room_type']]) ?>)</span></li><li><span>Room capacity</span><span><?= (int)$occ['capacity'] ?></span></li></ul>
  <p class="mt"><strong>House rules</strong></p><p class="muted"><?= nl2br(e($occ['rules'] ?: 'No rules recorded.')) ?></p>
  <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="action" value="privacy"><label class="checks"><input type="checkbox" name="show" value="1" <?= $occ['show_in_building_directory'] ? 'checked' : '' ?>>Show my name to other tenants in this building</label><div class="form-actions"><button class="btn btn-white btn-sm">Save</button></div></form></div>
<div class="card white"><h3>Building layout</h3><p class="hint" style="margin-bottom:.8rem">Only room status and, if tenants allow it, their names are shown. Contact details, payments and documents are private.</p>
  <div class="roomgrid"><?php foreach ($rooms as $r): $mine = (int)$r['id'] === (int)$occ['room_id']; ?><div class="roomtile <?= $mine ? 'mine' : ($r['status'] === 'occupied' ? 'occ' : '') ?>"><strong>Room <?= e($r['room_number']) ?></strong><br><span class="muted"><?= $mine ? 'Your room' : e(ucfirst($r['status'])) ?></span><?php if (!$mine && !empty($names[$r['id']])) echo '<br>' . e(implode(', ', $names[$r['id']])); ?></div><?php endforeach; ?></div></div></div>
<?php } elseif ($tab === 'calendar') {
    $m = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m'); $first = new DateTime("$m-01"); $days = (int)$first->format('t'); $lead = (int)$first->format('N') - 1; $ev = [];
    foreach (q('SELECT * FROM payments WHERE occupant_id=? AND (due_date LIKE ? OR paid_at LIKE ?)', [$oid, "$m%", "$m%"])->fetchAll() as $p) {
        $ev[substr($p['due_date'], 0, 10)][] = ['pay', 'Rent due ' . peso($p['amount_due'] - $p['amount_paid'] ?: $p['amount_due']) . ' (' . $p['status'] . ')'];
        if ($p['paid_at']) $ev[substr($p['paid_at'], 0, 10)][] = ['paid', 'Paid ' . peso($p['amount_paid'])]; }
    foreach (q("SELECT title, created_at FROM announcements WHERE property_id=? AND status='published' AND created_at LIKE ?", [$pid, "$m%"])->fetchAll() as $a) $ev[substr($a['created_at'], 0, 10)][] = ['ann', $a['title']];
    foreach (q('SELECT category, status, created_at FROM maintenance_requests WHERE occupant_id=? AND created_at LIKE ?', [$oid, "$m%"])->fetchAll() as $a) $ev[substr($a['created_at'], 0, 10)][] = ['fix', 'Maintenance: ' . $a['category']];
    $prev = (clone $first)->modify('-1 month')->format('Y-m'); $next = (clone $first)->modify('+1 month')->format('Y-m'); ?>
<div class="row between" style="margin-bottom:.8rem"><a class="btn btn-white btn-sm" href="<?= e(url($self . '&tab=calendar&m=' . $prev)) ?>">Previous</a><strong><?= e($first->format('F Y')) ?></strong><a class="btn btn-white btn-sm" href="<?= e(url($self . '&tab=calendar&m=' . $next)) ?>">Next</a></div>
<div class="cal"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d) echo '<div class="dow">' . $d . '</div>'; for ($i = 0; $i < $lead; $i++) echo '<div class="day empty"></div>';
 for ($d = 1; $d <= $days; $d++) { $key = sprintf('%s-%02d', $m, $d); echo '<div class="day' . ($key === date('Y-m-d') ? ' today' : '') . '">' . $d; foreach ($ev[$key] ?? [] as [$t, $l]) echo '<span class="ev ' . ($t === 'ann' ? '' : $t) . '" title="' . e($l) . '">' . e($l) . '</span>'; echo '</div>'; } ?></div>
<p class="hint mt">Orange: rent due. Green: payment received. Blue: announcement. Red: your maintenance request.</p>
<?php } elseif ($tab === 'payments') {
    $pays = q('SELECT p.*, (SELECT reference_no FROM payment_transactions t WHERE t.payment_id=p.id ORDER BY t.id DESC LIMIT 1) AS ref FROM payments p WHERE occupant_id=? ORDER BY due_date DESC', [$oid])->fetchAll();
    $bal = array_sum(array_map(fn($p) => $p['status'] === 'paid' ? 0 : $p['amount_due'] - $p['amount_paid'], $pays)); ?>
<div class="kpis"><div class="kpi"><b><?= peso($occ['monthly_rent']) ?></b><span>Monthly rent</span></div><div class="kpi"><b><?= peso($bal) ?></b><span>Outstanding balance</span></div><div class="kpi"><b><?= (int)$occ['due_day'] ?></b><span>Due day of the month</span></div></div>
<div class="table-wrap"><table><thead><tr><th>Month</th><th>Due date</th><th>Amount</th><th>Status</th><th>Reference</th><th></th></tr></thead><tbody>
<?php foreach ($pays as $p): ?><tr><td><?= e(date('F Y', strtotime($p['period_month']))) ?></td><td><?= e($p['due_date']) ?></td><td><?= peso($p['amount_due']) ?></td><td><?= status_chip($p['status']) ?></td><td><?= e($p['ref'] ?? '') ?></td>
<td><?php if ($p['status'] !== 'paid'): ?><form method="post" action="<?= e(url('tenant/pay.php')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-glow btn-sm">Pay online</button></form><?php else: ?><a class="btn btn-white btn-sm" href="<?= e(url('receipt.php?id=' . (int)$p['id'])) ?>" target="_blank">Receipt</a><?php endif; ?></td></tr>
<?php endforeach; if (!$pays) echo '<tr><td colspan="6" class="muted">No bills yet. Your owner creates monthly bills.</td></tr>'; ?></tbody></table></div>
<p class="hint mt">Payments are confirmed by PayMongo. A bill is marked Paid only after PayMongo's verified confirmation reaches the system, which can take a few moments. Card details are entered on PayMongo's page and never stored here.</p>
<?php } elseif ($tab === 'info') { ?>
<div class="card white"><h3>Rental information</h3><ul class="factor-list"><li><span>Assigned room</span><span><?= e($occ['room_number']) ?></span></li><li><span>Move-in date</span><span><?= e($occ['move_in_date']) ?></span></li><li><span>Duration of stay</span><span><?= (int)$occ['stay_months'] ?> month(s)<?= $occ['end_date'] ? ', until ' . e($occ['end_date']) : '' ?></span></li><li><span>Monthly rent</span><span><?= peso($occ['monthly_rent']) ?></span></li><li><span>Deposit paid</span><span><?= $occ['deposit_paid'] !== null ? peso($occ['deposit_paid']) : 'Not recorded' ?></span></li><li><span>Emergency contact</span><span><?= e(trim(($occ['emergency_contact_name'] ?? '') . ' ' . ($occ['emergency_contact_phone'] ?? '')) ?: 'Not provided') ?></span></li></ul>
<p class="mt"><strong>Agreement terms</strong></p><p class="muted"><?= nl2br(e($occ['terms'] ?: 'The owner has not added agreement terms. Ask your owner for the written agreement.')) ?></p></div>
<?php } elseif ($tab === 'announcements') {
    $an = q("SELECT a.*, u.full_name FROM announcements a JOIN users u ON u.id=a.author_id WHERE a.property_id=? AND a.status='published' ORDER BY a.created_at DESC LIMIT 50", [$pid])->fetchAll();
    foreach ($an as $a) echo '<div class="card white"><h3>' . e($a['title']) . '</h3><p class="muted">' . e(substr($a['created_at'], 0, 16)) . ' &middot; ' . e($a['full_name']) . '</p><p class="mt">' . nl2br(e($a['body'])) . '</p></div>';
    if (!$an) echo '<p class="muted">No announcements yet.</p>';
} elseif ($tab === 'maintenance') {
    $mr = q('SELECT * FROM maintenance_requests WHERE occupant_id=? ORDER BY created_at DESC', [$oid])->fetchAll(); ?>
<form method="post" enctype="multipart/form-data" class="card white"><?= csrf_field() ?><input type="hidden" name="action" value="maintenance"><h3>Report a problem in your room</h3>
<div class="cols-2"><div class="field"><label>Category</label><select class="input" name="category"><?php foreach (['plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'facility' => 'Damaged facility', 'cleaning' => 'Cleaning', 'other' => 'Other'] as $k => $v) echo "<option value=\"$k\">$v</option>"; ?></select></div>
<div class="field"><label>Urgency</label><select class="input" name="priority"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div></div>
<div class="field"><label>Describe the problem</label><textarea class="input" name="description" rows="3" required></textarea></div><div class="field"><label>Photo (optional)</label><input class="input" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
<div class="form-actions"><button class="btn btn-glow">Submit request</button></div></form>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Status</th></tr></thead><tbody><?php foreach ($mr as $r): $ups = q('SELECT note, created_at FROM maintenance_updates WHERE request_id=? ORDER BY created_at DESC LIMIT 2', [$r['id']])->fetchAll(); ?><tr><td><?= e(substr($r['created_at'], 0, 10)) ?></td><td><?= e(ucfirst($r['category'])) ?></td><td style="white-space:normal"><?= e($r['description']) ?><?php foreach ($ups as $x) echo '<br><span class="muted">Update: ' . e($x['note']) . '</span>'; ?></td><td><?= status_chip($r['status']) ?></td></tr>
<?php endforeach; if (!$mr) echo '<tr><td colspan="4" class="muted">No requests yet.</td></tr>'; ?></tbody></table></div>
<?php } else { $rv = q('SELECT * FROM reviews WHERE property_id=? AND tenant_id=?', [$pid, $uid])->fetch(); ?>
<form method="post" class="card white" style="max-width:560px"><?= csrf_field() ?><input type="hidden" name="action" value="review"><h3>Review <?= e($occ['pname']) ?></h3><p class="muted">You can review because you rent here.</p>
<div class="field"><label>Rating</label><select class="input" name="rating"><?php for ($i = 5; $i >= 1; $i--) echo '<option value="' . $i . '"' . (($rv['rating'] ?? 0) == $i ? ' selected' : '') . '>' . $i . ' star' . ($i > 1 ? 's' : '') . '</option>'; ?></select></div>
<div class="field"><label>Your experience</label><textarea class="input" name="comment" rows="4"><?= e($rv['comment'] ?? '') ?></textarea></div><div class="form-actions"><button class="btn btn-glow"><?= $rv ? 'Update review' : 'Post review' ?></button></div></form>
<?php } dash_footer();
