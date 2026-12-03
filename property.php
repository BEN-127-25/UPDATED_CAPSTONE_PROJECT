<?php
require_once __DIR__ . '/includes/cards.php';
$id = (int)($_GET['id'] ?? 0);
$p = q(listing_select() . " WHERE p.id=? AND p.status='active'", [$id])->fetch();
if (!$p) { http_response_code(404); exit('This listing was not found or is no longer active.'); }
$u = shell_header($p['name'], 'browse.php'); $isT = $u && $u['role'] === 'tenant';
$am = all_amenities(); $mine = property_amenity_ids($id); $rooms = property_rooms($id);
$photos = q('SELECT file_path FROM property_photos WHERE property_id=? ORDER BY sort_order, id', [$id])->fetchAll(PDO::FETCH_COLUMN);
$reviews = q('SELECT v.rating, v.comment, v.created_at, u.full_name FROM reviews v JOIN users u ON u.id=v.tenant_id WHERE v.property_id=? ORDER BY v.created_at DESC LIMIT 20', [$id])->fetchAll();
$dests = q('SELECT * FROM destinations ORDER BY name')->fetchAll();
$pref = $isT ? tenant_prefs((int)$u['id']) : null; $sc = $isT ? score_for($p, $u, null) : null;
$cmp = $isT ? compare_ids((int)$u['id']) : []; $fav = $isT ? favorite_ids((int)$u['id']) : [];
?>
<div class="row between" style="margin-bottom:1rem"><div class="meta"><span><?= e(PROPERTY_TYPES[$p['accommodation_type']]) ?></span><span>Brgy. <?= e($p['barangay']) ?>, Minglanilla</span><?php if ($p['is_sample_data']): ?><span class="sample-tag">Demonstration data</span><?php endif; ?></div>
  <?php if ($isT): ?><div class="row"><button type="button" class="btn btn-white btn-sm<?= in_array($id, $cmp, true) ? ' on' : '' ?>" data-toggle="compare" data-id="<?= $id ?>" data-on-label="Selected" data-off-label="Compare"><i data-lucide="columns-2"></i><span><?= in_array($id, $cmp, true) ? 'Selected' : 'Compare' ?></span></button>
  <button type="button" class="btn btn-white btn-sm<?= in_array($id, $fav, true) ? ' on' : '' ?>" data-toggle="favorite" data-id="<?= $id ?>" data-on-label="Saved" data-off-label="Save"><i data-lucide="heart"></i><span><?= in_array($id, $fav, true) ? 'Saved' : 'Save' ?></span></button></div><?php endif; ?></div>
<div class="cols-2" style="align-items:start">
<div>
  <?php if ($photos): ?><div class="cols-3" style="margin-bottom:1rem"><?php foreach (array_slice($photos, 0, 6) as $ph): ?><img src="<?= e(url($ph)) ?>" alt="<?= e($p['name']) ?>" style="border-radius:14px;aspect-ratio:4/3;object-fit:cover"><?php endforeach; ?></div>
  <?php else: ?><div class="map" style="height:200px;margin-bottom:1rem">No photos uploaded yet.</div><?php endif; ?>
  <div class="card white"><h3>About this place</h3><p><?= nl2br(e($p['description'] ?: 'The owner has not added a description.')) ?></p></div>
  <div class="card white"><h3>Rooms and availability</h3><div class="table-wrap"><table><thead><tr><th>Room</th><th>Type</th><th>Capacity</th><th>Monthly</th><th>Status</th><?php if ($isT): ?><th></th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($rooms as $r): $free = $r['status'] === 'available' && $r['free_slots'] > 0; ?><tr><td><?= e($r['room_number']) ?></td><td><?= e(ROOM_TYPES[$r['room_type']]) ?></td><td><?= (int)$r['capacity'] ?></td><td><?= peso($r['monthly_price']) ?></td>
    <td><?= $free ? status_chip('available') . ' <span class="muted">' . (int)$r['free_slots'] . ' left</span>' : status_chip($r['status'] === 'available' ? 'occupied' : $r['status']) ?></td>
    <?php if ($isT): ?><td><?= $free ? '<a class="btn btn-glow btn-sm" href="' . e(url('tenant/reserve.php?room=' . (int)$r['id'])) . '">Reserve</a>' : '' ?></td><?php endif; ?></tr>
  <?php endforeach; if (!$rooms) echo '<tr><td colspan="6" class="muted">No rooms have been added yet.</td></tr>'; ?></tbody></table></div>
  <?php if (!$isT): ?><p class="hint mt"><a href="<?= url('login.php') ?>" style="text-decoration:underline">Sign in as a tenant</a> to reserve a room.</p><?php endif; ?></div>
  <div class="card white"><h3>Costs and charges</h3><div class="table-wrap"><table><tbody>
    <tr><th>Deposit</th><td><?= $p['deposit_amount'] !== null ? peso($p['deposit_amount']) : 'Not recorded' ?></td></tr>
    <tr><th>Advance payment</th><td><?= $p['advance_months'] !== null ? (int)$p['advance_months'] . ' month(s)' : 'Not recorded' ?></td></tr>
    <tr><th>Electricity</th><td><?= e(ARRANGEMENTS[$p['electricity_arrangement']]) ?><?= $p['electricity_estimate'] !== null ? ', about ' . peso($p['electricity_estimate']) . ' per month' : '' ?></td></tr>
    <tr><th>Water</th><td><?= e(ARRANGEMENTS[$p['water_arrangement']]) ?><?= $p['water_estimate'] !== null ? ', about ' . peso($p['water_estimate']) . ' per month' : '' ?></td></tr>
    <tr><th>Internet</th><td><?= e(ARRANGEMENTS[$p['internet_arrangement']]) ?><?= $p['internet_estimate'] !== null ? ', about ' . peso($p['internet_estimate']) . ' per month' : '' ?></td></tr>
    <tr><th>Other charges</th><td><?= e($p['other_charges_note'] ?: 'None recorded') ?></td></tr></tbody></table></div></div>
  <div class="card white"><h3>Rules and restrictions</h3><p><?= nl2br(e($p['rules'] ?: 'No rules recorded.')) ?></p><?php if ($p['min_stay_months']): ?><p class="mt">Minimum stay: <?= (int)$p['min_stay_months'] ?> month(s).</p><?php endif; ?></div>
</div>
<div>
  <div class="card white"><div class="price"><?= $p['min_price'] !== null ? peso($p['min_price']) . ' <small>per month, from</small>' : '<small>No room available now</small>' ?></div>
    <div class="meta mt"><span><?= (int)$p['free_slots'] ?> space(s) available</span><?= $p['review_count'] ? '<span class="stars">&#9733;</span><span>' . number_format((float)$p['avg_rating'], 1) . ' (' . (int)$p['review_count'] . ' reviews)</span>' : '<span>No reviews yet</span>' ?></div>
    <p class="mt"><strong>Owner:</strong> <?= e($p['owner_name']) ?><?= $p['owner_phone'] ? ' &middot; ' . e($p['owner_phone']) : '' ?></p></div>
  <?php if ($isT && $sc): ?><div class="card white"><div class="row between"><h3>Your suitability match</h3><?php if ($sc['score'] !== null): ?><div class="score"><?= (int)$sc['score'] ?>%</div><?php endif; ?></div>
    <p><?= e($sc['summary']) ?></p><?php if ($sc['factors']): ?><ul class="factor-list mt"><?php foreach ($sc['factors'] as $k => $x): ?><li><span><strong><?= e(ucwords(str_replace('_', ' ', $k))) ?></strong> (weight <?= (int)$x['w'] ?>)<br><span class="muted"><?= e($x['why']) ?></span></span><span><?= e($x['label']) ?></span></li><?php endforeach; ?></ul>
    <p class="hint">Score = weighted average of the factors you have set preferences for. <a href="<?= url('tenant/preferences.php') ?>" style="text-decoration:underline">Update preferences</a></p><?php endif; ?></div><?php endif; ?>
  <div class="card white"><h3>Amenities</h3><div class="meta" style="font-size:.85rem"><?php foreach ($mine as $a) echo '<span class="chip">' . e($am[$a] ?? '') . '</span>'; if (!$mine) echo 'No amenities recorded.'; ?></div></div>
  <div class="card white"><h3>Location</h3><?php render_map([['lat' => $p['latitude'] !== null ? (float)$p['latitude'] : null, 'lng' => (float)$p['longitude'], 'title' => $p['name'], 'main' => true]], 280); ?>
    <p class="hint mt">Pin is approximate<?= $p['is_sample_data'] ? ' (demonstration listing)' : '' ?>. Do not rely on it as an exact address.</p>
    <?php if ($p['latitude'] !== null): ?><div class="table-wrap mt"><table><thead><tr><th>Nearby destination</th><th>Distance</th><th>Est. travel</th></tr></thead><tbody><?php $nd = []; foreach ($dests as $d) { $x = dist_to($p, $d); $nd[] = [$d, $x]; } usort($nd, fn($a, $b) => $a[1]['km'] <=> $b[1]['km']); foreach ($nd as [$d, $x]): ?><tr><td><?= e($d['name']) ?></td><td><?= $x['km'] ?> km</td><td>~<?= $x['min'] ?> min</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
  <div class="card white"><h3>Reviews</h3><?php foreach ($reviews as $r): ?><div style="padding:.6rem 0;border-bottom:1px solid var(--line)"><span class="stars"><?= str_repeat('&#9733;', (int)$r['rating']) . str_repeat('&#9734;', 5 - (int)$r['rating']) ?></span> <strong><?= e($r['full_name']) ?></strong> <span class="muted"><?= e(substr($r['created_at'], 0, 10)) ?></span><p><?= e($r['comment']) ?></p></div>
    <?php endforeach; if (!$reviews) echo '<p class="muted">No reviews yet. Only tenants who have stayed here can leave one.</p>'; ?></div>
</div></div>
<?php compare_bar($u); shell_footer();
