<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('tenant'); $uid = (int)$u['id'];
$room = q('SELECT r.*, ' . FREE_SLOTS_SQL . ' AS free_slots FROM rooms r WHERE r.id=?', [(int)($_GET['room'] ?? $_POST['room_id'] ?? 0)])->fetch();
$p = $room ? q("SELECT * FROM properties WHERE id=? AND status='active'", [$room['property_id']])->fetch() : null;
if (!$room || !$p) { http_response_code(404); exit('Room not found.'); }
$v = ['move_in' => $_POST['move_in'] ?? '', 'months' => (int)($_POST['months'] ?? ($p['min_stay_months'] ?: 6)), 'phone' => trim($_POST['phone'] ?? ($u['phone'] ?? '')), 'ec_name' => trim($_POST['ec_name'] ?? ''), 'ec_phone' => trim($_POST['ec_phone'] ?? ''), 'message' => trim($_POST['message'] ?? '')];
$step = 'form'; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $d = DateTime::createFromFormat('Y-m-d', $v['move_in']);
    if (!$d || $d->format('Y-m-d') !== $v['move_in'] || $v['move_in'] < date('Y-m-d')) $err[] = 'Choose a move-in date that is today or later.';
    if ($v['months'] < max(1, (int)$p['min_stay_months']) || $v['months'] > 60) $err[] = 'Length of stay must be at least ' . max(1, (int)$p['min_stay_months']) . ' month(s).';
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $v['phone'])) $err[] = 'Enter a valid mobile number.';
    if ($v['ec_phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $v['ec_phone'])) $err[] = 'Enter a valid emergency contact number.';
    if (mb_strlen($v['message']) > 1000) $err[] = 'Message is too long.';
    if (!$err) {
        $step = ($_POST['step'] ?? '') === 'submit' ? 'submit' : 'review';
        if ($step === 'submit') {
            db()->beginTransaction();
            try {
                $lock = q("SELECT r.status, r.capacity FROM rooms r WHERE r.id=? FOR UPDATE", [$room['id']])->fetch();
                $free = (int)q('SELECT ' . FREE_SLOTS_SQL . ' FROM rooms r WHERE r.id=?', [$room['id']])->fetchColumn();
                $dup = q("SELECT 1 FROM reservations WHERE tenant_id=? AND room_id=? AND status='pending'", [$uid, $room['id']])->fetchColumn();
                $inRoom = q("SELECT 1 FROM room_occupants WHERE tenant_id=? AND room_id=? AND status='active'", [$uid, $room['id']])->fetchColumn();
                if ($lock['status'] !== 'available' || $free < 1) $err[] = 'Sorry, this room was just taken. Please choose another.';
                elseif ($dup || $inRoom) $err[] = 'You already have a pending reservation or stay for this room.';
                else {
                    q('UPDATE users SET phone=? WHERE id=?', [$v['phone'], $uid]);
                    q('INSERT INTO reservations (tenant_id, property_id, room_id, move_in_date, stay_months, occupants, message, emergency_contact_name, emergency_contact_phone) VALUES (?,?,?,?,?,1,?,?,?)',
                      [$uid, $p['id'], $room['id'], $v['move_in'], $v['months'], $v['message'] ?: null, $v['ec_name'] ?: null, $v['ec_phone'] ?: null]);
                    notify((int)$p['owner_id'], 'New reservation request for ' . $p['name'] . ', room ' . $room['room_number'] . '.', 'manage/reservations.php');
                    foreach (q('SELECT staff_user_id FROM property_staff WHERE property_id=?', [$p['id']])->fetchAll(PDO::FETCH_COLUMN) as $sid) notify((int)$sid, 'New reservation request for ' . $p['name'] . '.', 'manage/reservations.php');
                    log_activity($uid, 'reservation_created', 'room ' . $room['id']);
                    db()->commit(); flash('success', 'Reservation submitted. You will be notified when the owner or staff decides.'); redirect('tenant/reservations.php');
                }
                db()->rollBack(); $step = 'form';
            } catch (Throwable $ex) { if (db()->inTransaction()) db()->rollBack(); throw $ex; }
        }
    } else $step = 'form';
}
dash_header($u, 'Reserve ' . $p['name'], 'browse.php');
foreach ($err as $m) echo '<div class="flash error">' . e($m) . '</div>'; ?>
<div class="cols-2" style="align-items:start">
<div class="card white"><h3>Room <?= e($room['room_number']) ?> &middot; <?= e(ROOM_TYPES[$room['room_type']]) ?></h3>
  <p><?= peso($room['monthly_price']) ?> per month &middot; capacity <?= (int)$room['capacity'] ?> &middot; <?= max(0, (int)$room['free_slots']) ?> space(s) left</p>
  <p class="mt"><strong>Before you reserve:</strong></p><ul class="factor-list"><li><span>Deposit</span><span><?= $p['deposit_amount'] !== null ? peso($p['deposit_amount']) : 'Not recorded' ?></span></li><li><span>Advance</span><span><?= $p['advance_months'] !== null ? (int)$p['advance_months'] . ' month(s)' : 'Not recorded' ?></span></li><li><span>Minimum stay</span><span><?= $p['min_stay_months'] ? (int)$p['min_stay_months'] . ' month(s)' : 'None' ?></span></li></ul>
  <p class="mt"><strong>Rules</strong></p><p class="muted"><?= nl2br(e($p['rules'] ?: 'No rules recorded.')) ?></p></div>
<div class="card white">
<?php if ($step === 'review'): ?>
  <h3>Review your request</h3><ul class="factor-list"><li><span>Property</span><span><?= e($p['name']) ?></span></li><li><span>Room</span><span><?= e($room['room_number']) ?></span></li><li><span>Move-in date</span><span><?= e($v['move_in']) ?></span></li><li><span>Length of stay</span><span><?= (int)$v['months'] ?> month(s)</span></li><li><span>Mobile</span><span><?= e($v['phone']) ?></span></li><li><span>Emergency contact</span><span><?= e(trim($v['ec_name'] . ' ' . $v['ec_phone']) ?: 'None given') ?></span></li></ul>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>"><input type="hidden" name="step" value="submit">
  <?php foreach (['move_in', 'months', 'phone', 'ec_name', 'ec_phone', 'message'] as $k) echo '<input type="hidden" name="' . $k . '" value="' . e((string)$v[$k]) . '">'; ?>
  <div class="form-actions"><button class="btn btn-glow">Submit reservation</button><a class="btn btn-white" href="<?= e(url('tenant/reserve.php?room=' . (int)$room['id'])) ?>">Edit details</a></div></form>
<?php else: ?>
  <h3>Your details</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>"><input type="hidden" name="step" value="review">
  <div class="field"><label>Preferred move-in date</label><input class="input" type="date" name="move_in" min="<?= date('Y-m-d') ?>" value="<?= e($v['move_in']) ?>" required></div>
  <div class="field"><label>Length of stay (months)</label><input class="input" type="number" name="months" min="<?= max(1, (int)$p['min_stay_months']) ?>" max="60" value="<?= (int)$v['months'] ?>" required></div>
  <div class="field"><label>Mobile number</label><input class="input" name="phone" value="<?= e($v['phone']) ?>" required></div>
  <div class="cols-2"><div class="field"><label>Emergency contact name</label><input class="input" name="ec_name" value="<?= e($v['ec_name']) ?>"></div><div class="field"><label>Emergency contact number</label><input class="input" name="ec_phone" value="<?= e($v['ec_phone']) ?>"></div></div>
  <div class="field"><label>Message to the owner (optional)</label><textarea class="input" name="message" rows="3"><?= e($v['message']) ?></textarea></div>
  <div class="form-actions"><button class="btn btn-glow">Review reservation</button></div></form>
<?php endif; ?></div></div>
<?php dash_footer();
