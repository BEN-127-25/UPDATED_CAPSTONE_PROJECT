<?php
// PayMongo webhook endpoint. Register https://YOUR-DOMAIN/minglanilla-rentals/webhooks/paymongo.php for event checkout_session.payment.paid
require_once __DIR__ . '/../includes/functions.php';
$raw = file_get_contents('php://input'); http_response_code(400);
if (PAYMONGO_WEBHOOK_SECRET === '') { http_response_code(503); exit('Webhook secret not configured.'); }
$sig = $_SERVER['HTTP_PAYMONGO_SIGNATURE'] ?? ''; $parts = []; foreach (explode(',', $sig) as $kv) { $x = explode('=', $kv, 2); if (count($x) === 2) $parts[trim($x[0])] = trim($x[1]); }
$expected = hash_hmac('sha256', ($parts['t'] ?? '') . '.' . $raw, PAYMONGO_WEBHOOK_SECRET);
$ok = isset($parts['t']) && ((isset($parts['te']) && $parts['te'] !== '' && hash_equals($expected, $parts['te'])) || (isset($parts['li']) && $parts['li'] !== '' && hash_equals($expected, $parts['li'])));
if (!$ok) { log_activity(null, 'webhook_bad_signature'); http_response_code(401); exit('Invalid signature.'); }
$ev = json_decode($raw, true); $eid = $ev['data']['id'] ?? null; $type = $ev['data']['attributes']['type'] ?? '';
if ($type !== 'checkout_session.payment.paid' || !$eid) { http_response_code(200); exit('Ignored.'); }
$cs = $ev['data']['attributes']['data'] ?? []; $sid = $cs['id'] ?? null; $pay = $cs['attributes']['payments'][0] ?? null;
$paidCentavos = (int)($pay['attributes']['amount'] ?? 0); $provPayId = $pay['id'] ?? null;
$t = $sid ? q('SELECT * FROM payment_transactions WHERE checkout_session_id=?', [$sid])->fetch() : null;
if (!$t) { http_response_code(200); exit('Unknown session.'); }
if ($t['status'] === 'paid') { http_response_code(200); exit('Already processed.'); }
if ($paidCentavos !== (int)round($t['amount'] * 100)) { log_activity(null, 'webhook_amount_mismatch', 'tx ' . $t['id']); http_response_code(200); exit('Amount mismatch.'); }
db()->beginTransaction();
try {
    q("UPDATE payment_transactions SET status='paid', webhook_verified=1, raw_event_id=?, provider_payment_id=? WHERE id=? AND status<>'paid'", [$eid, $provPayId, $t['id']]);
    q("UPDATE payments SET amount_paid=LEAST(amount_due, amount_paid+?) WHERE id=?", [$t['amount'], $t['payment_id']]);
    q("UPDATE payments SET method='paymongo', paid_at=NOW(), status=IF(amount_paid>=amount_due,'paid','pending') WHERE id=?", [$t['payment_id']]);
    $info = q('SELECT o.tenant_id, pr.owner_id, pr.name FROM payments p JOIN room_occupants o ON o.id=p.occupant_id JOIN rooms r ON r.id=o.room_id JOIN properties pr ON pr.id=r.property_id WHERE p.id=?', [$t['payment_id']])->fetch();
    notify((int)$info['tenant_id'], 'Payment of ' . peso($t['amount']) . ' confirmed. Reference ' . $t['reference_no'] . '.', 'tenant/stay.php?tab=payments');
    notify((int)$info['owner_id'], 'Online rent payment received at ' . $info['name'] . ': ' . peso($t['amount']) . '.', 'manage/payments.php');
    db()->commit(); http_response_code(200); echo 'OK';
} catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); log_activity(null, 'webhook_error', substr($e->getMessage(), 0, 200)); http_response_code(500); echo 'Error'; }
