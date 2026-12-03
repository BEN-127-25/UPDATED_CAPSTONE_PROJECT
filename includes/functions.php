<?php
require_once __DIR__ . '/layout.php';

const PROPERTY_TYPES = ['boarding_house' => 'Boarding house', 'dormitory' => 'Dormitory', 'apartment' => 'Apartment', 'bed_space' => 'Bed space', 'boarding_room' => 'Boarding room', 'house_for_rent' => 'House for rent', 'other' => 'Other residential'];
const ROOM_TYPES = ['single' => 'Single room', 'double' => 'Double room', 'shared' => 'Shared room', 'bed_space' => 'Bed space', 'whole_unit' => 'Whole unit'];
const ARRANGEMENTS = ['included' => 'Included in rent', 'submetered' => 'Own sub-meter', 'shared_split' => 'Split among tenants', 'extra' => 'Extra charge', 'none' => 'Not offered', 'not_recorded' => 'Not recorded'];
const PERMS = ['can_approve_reservations' => 'Approve or reject reservations', 'can_assign_rooms' => 'Assign rooms', 'can_record_cash_payments' => 'Record cash payments', 'can_edit_tenants' => 'Edit tenants and record move-outs', 'can_edit_rooms' => 'Edit rooms and availability', 'can_update_maintenance' => 'Update maintenance requests', 'can_post_announcements' => 'Post announcements'];
// Free slots in a room = capacity - active occupants - pending reservations.
const FREE_SLOTS_SQL = "(r.capacity - (SELECT COUNT(*) FROM room_occupants o WHERE o.room_id=r.id AND o.status='active') - (SELECT COUNT(*) FROM reservations x WHERE x.room_id=r.id AND x.status='pending'))";

function q(string $sql, array $args = []): PDOStatement { $st = db()->prepare($sql); $st->execute($args); return $st; }
function in_clause(array $ids): string { return $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL'; }
function num($v): ?float { $v = trim((string)$v); return ($v === '' || !is_numeric($v)) ? null : (float)$v; }
function status_chip(string $s): string {
    $m = ['paid' => 'ok', 'approved' => 'ok', 'active' => 'ok', 'resolved' => 'ok', 'available' => 'ok', 'done' => 'ok', 'published' => 'ok',
          'pending' => 'warn', 'in_progress' => 'warn', 'acknowledged' => 'warn', 'maintenance' => 'warn', 'pending_approval' => 'warn', 'todo' => 'warn', 'submitted' => 'warn',
          'overdue' => 'bad', 'failed' => 'bad', 'rejected' => 'bad', 'cancelled' => 'bad', 'unavailable' => 'bad', 'moved_out' => ''];
    return '<span class="chip ' . ($m[$s] ?? '') . '">' . e(ucwords(str_replace('_', ' ', $s))) . '</span>';
}
function notify(int $uid, string $msg, ?string $link = null): void { q('INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)', [$uid, $msg, $link]); }
function refresh_overdue(): void { db()->exec("UPDATE payments SET status='overdue' WHERE status='pending' AND due_date < CURDATE()"); }

// ---------- Access scope ----------
function managed_property_ids(array $u): array {
    if ($u['role'] === 'owner') return array_map('intval', q('SELECT id FROM properties WHERE owner_id=?', [$u['id']])->fetchAll(PDO::FETCH_COLUMN));
    if ($u['role'] === 'staff') return array_map('intval', q('SELECT property_id FROM property_staff WHERE staff_user_id=?', [$u['id']])->fetchAll(PDO::FETCH_COLUMN));
    return [];
}
function require_property_access(array $u, int $pid): void {
    if (!in_array($pid, managed_property_ids($u), true)) { http_response_code(403); exit('You do not have access to this property.'); }
}
// Owners can do everything on their own properties. Staff only what the owner granted on that property.
function can_do(array $u, int $pid, string $perm): bool {
    if (!in_array($pid, managed_property_ids($u), true)) return false;
    if ($u['role'] === 'owner') return true;
    if ($u['role'] !== 'staff' || !isset(PERMS[$perm])) return false;
    $st = q("SELECT sp.$perm FROM property_staff ps JOIN staff_permissions sp ON sp.property_staff_id=ps.id WHERE ps.staff_user_id=? AND ps.property_id=?", [$u['id'], $pid]);
    return (bool)$st->fetchColumn();
}
function require_perm(array $u, int $pid, string $perm): void { if (!can_do($u, $pid, $perm)) { http_response_code(403); exit('You do not have permission for this action.'); } }

// ---------- Uploads (images only, re-checked by content, random names) ----------
function upload_image(array $f, string $sub): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $f['size'] > 4 * 1024 * 1024) return null;
    $info = @getimagesize($f['tmp_name']); if (!$info) return null;
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null; if (!$ext) return null;
    $dir = __DIR__ . '/../uploads/' . $sub; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], "$dir/$name") ? "uploads/$sub/$name" : null;
}

// ---------- Distance ----------
function haversine(float $la1, float $lo1, float $la2, float $lo2): float {
    $r = 6371; $dla = deg2rad($la2 - $la1); $dlo = deg2rad($lo2 - $lo1);
    $a = sin($dla / 2) ** 2 + cos(deg2rad($la1)) * cos(deg2rad($la2)) * sin($dlo / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}
// Straight-line distance x 1.3 road factor. Travel time assumes about 20 km/h for tricycle/jeepney; it is an estimate.
function road_km(float $straight): float { return round($straight * 1.3, 1); }
function travel_min(float $roadKm): int { return max(1, (int)round($roadKm / 20 * 60)); }
function dist_to(array $p, ?array $dest): ?array {
    if (!$dest || $p['latitude'] === null) return null;
    $km = road_km(haversine((float)$p['latitude'], (float)$p['longitude'], (float)$dest['latitude'], (float)$dest['longitude']));
    return ['km' => $km, 'min' => travel_min($km)];
}

// ---------- Listings ----------
function listing_select(): string {
    return "SELECT p.*, u.full_name AS owner_name, u.phone AS owner_phone,
      (SELECT MIN(r.monthly_price) FROM rooms r WHERE r.property_id=p.id AND r.status='available') AS min_price,
      (SELECT COALESCE(SUM(GREATEST(" . FREE_SLOTS_SQL . ",0)),0) FROM rooms r WHERE r.property_id=p.id AND r.status='available') AS free_slots,
      (SELECT AVG(v.rating) FROM reviews v WHERE v.property_id=p.id) AS avg_rating,
      (SELECT COUNT(*) FROM reviews v WHERE v.property_id=p.id) AS review_count,
      (SELECT file_path FROM property_photos ph WHERE ph.property_id=p.id ORDER BY sort_order, id LIMIT 1) AS photo
      FROM properties p JOIN users u ON u.id=p.owner_id";
}
function property_amenity_ids(int $pid): array { return array_map('intval', q('SELECT amenity_id FROM property_amenities WHERE property_id=?', [$pid])->fetchAll(PDO::FETCH_COLUMN)); }
function property_rooms(int $pid): array { return q('SELECT r.*, ' . FREE_SLOTS_SQL . ' AS free_slots FROM rooms r WHERE r.property_id=? ORDER BY r.room_number', [$pid])->fetchAll(); }
function all_amenities(): array { return q('SELECT id, name FROM amenities ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR); }
function tenant_prefs(int $uid): array {
    $p = q('SELECT * FROM tenant_preferences WHERE user_id=?', [$uid])->fetch();
    return $p ?: ['budget_min' => null, 'budget_max' => null, 'preferred_barangay' => null, 'room_type' => null, 'occupants' => null, 'stay_months' => null, 'amenity_ids' => '', 'visitors_needed' => 0, 'has_pet' => 0, 'accepts_curfew' => 1, 'destination_id' => null];
}

// ---------- Suitability score (transparent weighted match; no randomness) ----------
const SCORE_WEIGHTS = ['budget' => 25, 'location' => 20, 'amenities' => 20, 'room_type' => 10, 'rules' => 10, 'stay' => 5, 'capacity' => 10];
function suitability(array $p, array $rooms, array $amenityIds, array $pref, ?array $dist, array $amenityNames): array {
    $f = []; $avail = array_values(array_filter($rooms, fn($r) => $r['status'] === 'available' && $r['free_slots'] > 0));
    $label = fn($s) => $s >= .999 ? 'Matches' : ($s > 0 ? 'Partly matches' : 'Does not match');
    // Budget
    if ($pref['budget_max'] !== null && $p['min_price'] !== null) {
        $max = (float)$pref['budget_max']; $price = (float)$p['min_price'];
        $s = $price <= $max ? 1 : max(0, 1 - ($price - $max) / $max);
        $f['budget'] = [$s, $price <= $max ? 'Lowest available rent ' . peso($price) . ' is within your ' . peso($max) . ' budget.' : 'Lowest available rent ' . peso($price) . ' is above your ' . peso($max) . ' budget.'];
    }
    // Location: destination distance if chosen, else preferred barangay
    if ($dist) { $k = $dist['km']; $s = $k <= 1 ? 1 : ($k <= 3 ? .75 : ($k <= 5 ? .4 : .1)); $f['location'] = [$s, "About {$k} km from your chosen destination."]; }
    elseif (!empty($pref['preferred_barangay'])) { $s = $p['barangay'] === $pref['preferred_barangay'] ? 1 : 0; $f['location'] = [$s, $s ? 'In your preferred barangay.' : 'Not in your preferred barangay (' . $pref['preferred_barangay'] . ').']; }
    // Amenities
    $want = array_filter(array_map('intval', explode(',', (string)$pref['amenity_ids'])));
    if ($want) { $have = array_intersect($want, $amenityIds); $s = count($have) / count($want);
        $miss = array_map(fn($id) => $amenityNames[$id] ?? '', array_diff($want, $amenityIds));
        $f['amenities'] = [$s, $s >= 1 ? 'Offers all the amenities you selected.' : 'Missing: ' . implode(', ', array_filter($miss)) . '.']; }
    // Room type
    if (!empty($pref['room_type'])) { $has = array_filter($avail, fn($r) => $r['room_type'] === $pref['room_type']);
        $f['room_type'] = [$has ? 1 : 0, $has ? ROOM_TYPES[$pref['room_type']] . ' available.' : ROOM_TYPES[$pref['room_type']] . ' not currently available.']; }
    // Rules
    $names = array_map(fn($id) => $amenityNames[$id] ?? '', $amenityIds); $s = 1; $why = [];
    if ($pref['visitors_needed'] && !in_array('Visitors allowed', $names, true)) { $s -= .5; $why[] = 'visitors are not listed as allowed'; }
    if ($pref['has_pet'] && !in_array('Pets allowed', $names, true)) { $s -= .5; $why[] = 'pets are not listed as allowed'; }
    if (!$pref['accepts_curfew'] && in_array('Curfew', $names, true)) { $s -= .5; $why[] = 'there is a curfew'; }
    if ($pref['visitors_needed'] || $pref['has_pet'] || !$pref['accepts_curfew']) $f['rules'] = [max(0, $s), $why ? 'Conflicts: ' . implode(', ', $why) . '.' : 'No conflict with your rules preferences.'];
    // Stay
    if ($pref['stay_months'] !== null) { $min = $p['min_stay_months']; $s = ($min === null || $min <= $pref['stay_months']) ? 1 : 0;
        $f['stay'] = [$s, $min === null ? 'No minimum stay is set.' : ($s ? "Minimum stay of $min months fits your plan." : "Minimum stay is $min months, longer than your plan.")]; }
    // Capacity
    if ($pref['occupants'] !== null) { $has = array_filter($avail, fn($r) => $r['capacity'] >= $pref['occupants'] || $r['free_slots'] >= $pref['occupants']);
        $f['capacity'] = [$has ? 1 : 0, $has ? 'A room fits ' . $pref['occupants'] . ' occupant(s).' : 'No available room fits ' . $pref['occupants'] . ' occupant(s).']; }
    if (!$f) return ['score' => null, 'factors' => [], 'summary' => 'Set your preferences to see how well this fits you.'];
    $tw = 0; $sum = 0; $out = [];
    foreach ($f as $k => [$s, $why]) { $tw += SCORE_WEIGHTS[$k]; $sum += SCORE_WEIGHTS[$k] * $s; $out[$k] = ['s' => $s, 'label' => $label($s), 'why' => $why, 'w' => SCORE_WEIGHTS[$k]]; }
    $score = (int)round($sum / $tw * 100);
    $good = array_keys(array_filter($out, fn($x) => $x['s'] >= .999)); $bad = array_filter($out, fn($x) => $x['s'] < .999);
    $names = ['budget' => 'budget', 'location' => 'location', 'amenities' => 'amenities', 'room_type' => 'room type', 'rules' => 'rules', 'stay' => 'length of stay', 'capacity' => 'room capacity'];
    $sm = $good ? 'This is a ' . ($score >= 75 ? 'good' : 'partial') . ' match because it fits your ' . implode(', ', array_map(fn($k) => $names[$k], $good)) . '.' : 'This listing does not match your stated preferences well.';
    if ($bad) $sm .= ' However: ' . implode(' ', array_map(fn($x) => $x['why'], $bad));
    return ['score' => $score, 'factors' => $out, 'summary' => $sm];
}
function score_for(array $p, ?array $user, ?array $dest = null): ?array {
    if (!$user || $user['role'] !== 'tenant') return null;
    static $names = null; $names ??= all_amenities();
    return suitability($p, property_rooms((int)$p['id']), property_amenity_ids((int)$p['id']), tenant_prefs((int)$user['id']), dist_to($p, $dest), $names);
}

// ---------- Budget math ----------
// Missing values are never treated as zero silently: they are listed in 'unconfirmed' and excluded from the total.
function budget_for(array $p, ?float $rent, array $est, ?float $budget): array {
    $lines = ['Monthly rent' => ['v' => $rent, 'src' => 'Listing']];
    foreach (['electricity' => ['Electricity', 'electricity_estimate', 'electricity_arrangement'], 'water' => ['Water', 'water_estimate', 'water_arrangement'], 'internet' => ['Internet', 'internet_estimate', 'internet_arrangement']] as $k => [$lbl, $estCol, $arrCol]) {
        $mine = $est[$k] ?? null; $listing = $p[$estCol] ?? null; $arr = $p[$arrCol] ?? 'not_recorded';
        if ($mine !== null) $lines[$lbl] = ['v' => (float)$mine, 'src' => 'Your estimate'];
        elseif ($arr === 'included' || $arr === 'none') $lines[$lbl] = ['v' => 0.0, 'src' => $arr === 'included' ? 'Included in rent' : 'Not offered'];
        elseif ($listing !== null) $lines[$lbl] = ['v' => (float)$listing, 'src' => 'Owner estimate'];
        else $lines[$lbl] = ['v' => null, 'src' => 'Unconfirmed'];
    }
    foreach (['transportation' => 'Transportation', 'other_expenses' => 'Other expenses'] as $k => $lbl) $lines[$lbl] = ['v' => isset($est[$k]) ? (float)$est[$k] : null, 'src' => isset($est[$k]) ? 'Your estimate' : 'Unconfirmed'];
    $total = 0.0; $missing = [];
    foreach ($lines as $lbl => $l) { if ($l['v'] === null) $missing[] = $lbl; else $total += $l['v']; }
    $remaining = $budget !== null ? $budget - $total : null; $usage = ($budget !== null && $budget > 0) ? $total / $budget * 100 : null;
    $state = $budget === null ? null : ($total > $budget ? 'exceeded' : (abs($total - $budget) < 0.005 ? 'full' : 'within'));
    // Initial move-in cost from recorded requirements only
    $mi = []; if ($rent !== null) $mi['First month rent'] = $rent;
    if ($p['advance_months'] !== null && $rent !== null) $mi['Advance (' . $p['advance_months'] . ' mo.)'] = $p['advance_months'] * $rent;
    if ($p['deposit_amount'] !== null) $mi['Deposit'] = (float)$p['deposit_amount'];
    if (isset($est['initial_utilities'])) $mi['Initial utilities (your estimate)'] = (float)$est['initial_utilities'];
    $notRec = []; if ($p['advance_months'] === null) $notRec[] = 'Advance'; if ($p['deposit_amount'] === null) $notRec[] = 'Deposit';
    return ['lines' => $lines, 'total' => $total, 'missing' => $missing, 'remaining' => $remaining, 'usage' => $usage, 'state' => $state, 'movein' => $mi, 'movein_total' => array_sum($mi), 'movein_unrecorded' => $notRec];
}

// ---------- Compare list ----------
function compare_ids(int $uid): array { return array_map('intval', q('SELECT property_id FROM comparison_selections WHERE user_id=? ORDER BY added_at', [$uid])->fetchAll(PDO::FETCH_COLUMN)); }
function favorite_ids(int $uid): array { return array_map('intval', q('SELECT property_id FROM favorites WHERE user_id=?', [$uid])->fetchAll(PDO::FETCH_COLUMN)); }

function csv_download(string $name, array $header, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $name . '"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, $header); foreach ($rows as $r) fputcsv($o, $r); fclose($o); exit;
}

// ---------- Owner/staff helpers ----------
function manage_user(): array { return require_role('owner', 'staff'); }
function scope_properties(array $u): array { $ids = managed_property_ids($u); return $ids ? q('SELECT id, name FROM properties WHERE id IN (' . in_clause($ids) . ') ORDER BY name', $ids)->fetchAll(PDO::FETCH_KEY_PAIR) : []; }
function prop_picker(array $props, int $cur, string $page): void {
    if (count($props) < 2) return; echo '<form method="get" class="toolbar"><select class="input" name="pid" style="max-width:320px" onchange="this.form.submit()">';
    foreach ($props as $id => $n) echo '<option value="' . (int)$id . '"' . ($id === $cur ? ' selected' : '') . '>' . e($n) . '</option>'; echo '</select><noscript><button class="btn btn-white btn-sm">Go</button></noscript></form>';
}
function no_properties_notice(): void { echo '<div class="card white"><p class="muted">There are no properties here yet.</p></div>'; }
function sync_room_status(int $roomId): void {   // occupied when full; available again when a slot frees up (never overrides maintenance/unavailable)
    $r = q('SELECT capacity, status FROM rooms WHERE id=?', [$roomId])->fetch(); if (!$r || !in_array($r['status'], ['available', 'occupied'], true)) return;
    $n = (int)q("SELECT COUNT(*) FROM room_occupants WHERE room_id=? AND status='active'", [$roomId])->fetchColumn();
    q('UPDATE rooms SET status=? WHERE id=?', [$n >= (int)$r['capacity'] ? 'occupied' : 'available', $roomId]);
}
