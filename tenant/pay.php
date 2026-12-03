<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('tenant'); $uid = (int)$u['id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('tenant/stay.php?tab=payments');
csrf_check();
$p = q("SELECT p.*, o.room_id FROM payments p JOIN room_occupants o ON o.id=p.occupant_id WHERE p.id=? AND o.tenant_id=? AND p.status IN ('pending','overdue','failed')", [(int)($_POST['payment_id'] ?? 0), $uid])->fetch();
if (!$p) { flash('error', 'That bill cannot be paid.'); redirect('tenant/stay.php?tab=payments'); }
if (PAYMONGO_SECRET_KEY === '') { flash('error', 'Online payment is not set up yet. Ask your owner to pay in cash, or try again later.'); redirect('tenant/stay.php?tab=payments'); }
$amount = round($p['amount_due'] - $p['amount_paid'], 2); if ($amount < 20) { flash('error', 'The amount is below the minimum for online payment.'); redirect('tenant/stay.php?tab=payments'); }
$ref = 'ML-' . $p['id'] . '-' . strtoupper(bin2hex(random_bytes(4)));
$origin = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . BASE_URL;
$body = ['data' => ['attributes' => ['billing' => ['name' => $u['full_name'], 'email' => $u['email']], 'send_email_receipt' => false, 'show_description' => true, 'show_line_items' => true,
    'line_items' => [['currency' => 'PHP', 'amount' => (int)round($amount * 100), 'name' => 'Monthly rent ' . date('F Y', strtotime($p['period_month'])), 'quantity' => 1]],
    'payment_method_types' => ['gcash', 'paymaya', 'card'], 'description' => 'Rent payment ' . $ref, 'reference_number' => $ref,
    'success_url' => $origin . '/tenant/pay_return.php?ref=' . $ref, 'cancel_url' => $origin . '/tenant/pay_return.php?ref=' . $ref . '&cancel=1', 'metadata' => ['payment_id' => (string)$p['id'], 'reference_no' => $ref]]]];
$ch = curl_init('https://api.paymongo.com/v1/checkout_sessions');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Basic ' . base64_encode(PAYMONGO_SECRET_KEY . ':')], CURLOPT_POSTFIELDS => json_encode($body)]);
$res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch); $j = json_decode((string)$res, true);
$sid = $j['data']['id'] ?? null; $link = $j['data']['attributes']['checkout_url'] ?? null;
if ($code >= 300 || !$sid || !$link) { log_activity($uid, 'paymongo_error', 'HTTP ' . $code); flash('error', 'Could not start the payment. Please try again in a moment.'); redirect('tenant/stay.php?tab=payments'); }
q("INSERT INTO payment_transactions (payment_id, checkout_session_id, reference_no, amount, status) VALUES (?,?,?,?, 'pending')", [$p['id'], $sid, $ref, $amount]);
header('Location: ' . $link); exit;
