<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');
$u = current_user();
if (!$u || $u['role'] !== 'tenant') { http_response_code(403); exit(json_encode(['ok' => false, 'error' => 'Sign in as a tenant to use this.'])); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(json_encode(['ok' => false, 'error' => 'POST only.'])); }
start_session();
if (!isset($_POST['csrf'], $_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) { http_response_code(419); exit(json_encode(['ok' => false, 'error' => 'Session expired. Refresh the page.'])); }
$act = $_POST['action'] ?? ''; $pid = (int)($_POST['property_id'] ?? 0); $uid = (int)$u['id'];
$exists = $pid > 0 && q("SELECT 1 FROM properties WHERE id=? AND status='active'", [$pid])->fetchColumn();
$on = false;
if ($act === 'compare' && $exists) {
    if (in_array($pid, compare_ids($uid), true)) q('DELETE FROM comparison_selections WHERE user_id=? AND property_id=?', [$uid, $pid]);
    elseif (count(compare_ids($uid)) >= 4) exit(json_encode(['ok' => false, 'error' => 'You can compare up to 4 rentals. Remove one first.']));
    else { q('INSERT IGNORE INTO comparison_selections (user_id, property_id) VALUES (?,?)', [$uid, $pid]); $on = true; }
} elseif ($act === 'favorite' && $exists) {
    if (in_array($pid, favorite_ids($uid), true)) q('DELETE FROM favorites WHERE user_id=? AND property_id=?', [$uid, $pid]);
    else { q('INSERT IGNORE INTO favorites (user_id, property_id) VALUES (?,?)', [$uid, $pid]); $on = true; }
} elseif ($act === 'clear_compare') { q('DELETE FROM comparison_selections WHERE user_id=?', [$uid]);
} else exit(json_encode(['ok' => false, 'error' => 'Invalid request.']));
echo json_encode(['ok' => true, 'on' => $on, 'compare_count' => count(compare_ids($uid))]);
