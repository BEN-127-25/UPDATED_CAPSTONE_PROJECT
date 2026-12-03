<?php
require_once __DIR__ . '/includes/cards.php';
$u = shell_header('Find rentals', 'browse.php'); $isT = $u && $u['role'] === 'tenant';
$am = all_amenities(); $dests = q('SELECT * FROM destinations ORDER BY name')->fetchAll();
$f = ['q' => trim($_GET['q'] ?? ''), 'barangay' => $_GET['barangay'] ?? '', 'type' => $_GET['type'] ?? '', 'room_type' => $_GET['room_type'] ?? '',
      'pmin' => num($_GET['pmin'] ?? ''), 'pmax' => num($_GET['pmax'] ?? ''), 'occ' => (int)($_GET['occ'] ?? 0), 'stay' => (int)($_GET['stay'] ?? 0),
      'avail' => !empty($_GET['avail']), 'amen' => array_map('intval', (array)($_GET['amen'] ?? [])), 'dest' => (int)($_GET['dest'] ?? 0), 'sort' => $_GET['sort'] ?? ''];
$pref = $isT ? tenant_prefs((int)$u['id']) : null;
if ($isT && !$f['dest'] && !isset($_GET['dest']) && $pref['destination_id']) $f['dest'] = (int)$pref['destination_id'];
$dest = null; foreach ($dests as $d) if ((int)$d['id'] === $f['dest']) $dest = $d;
$rows = q(listing_select() . " WHERE p.status='active' ORDER BY p.created_at DESC")->fetchAll(); $out = [];
foreach ($rows as $p) {
    $pid = (int)$p['id'];
    if ($f['q'] !== '' && stripos($p['name'] . ' ' . $p['barangay'], $f['q']) === false) continue;
    if ($f['barangay'] !== '' && $p['barangay'] !== $f['barangay']) continue;
    if ($f['type'] !== '' && $p['accommodation_type'] !== $f['type']) continue;
    if ($f['pmin'] !== null && ($p['min_price'] === null || $p['min_price'] < $f['pmin'])) continue;
    if ($f['pmax'] !== null && ($p['min_price'] === null || $p['min_price'] > $f['pmax'])) continue;
    if ($f['avail'] && $p['free_slots'] < 1) continue;
    if ($f['stay'] && $p['min_stay_months'] !== null && $p['min_stay_months'] > $f['stay']) continue;
    if ($f['amen'] && array_diff($f['amen'], property_amenity_ids($pid))) continue;
    if ($f['room_type'] !== '' || $f['occ']) {
        $ok = false; foreach (property_rooms($pid) as $r) { if ($r['status'] !== 'available' || $r['free_slots'] < 1) continue;
            if (($f['room_type'] === '' || $r['room_type'] === $f['room_type']) && (!$f['occ'] || $r['capacity'] >= $f['occ'])) $ok = true; }
        if (!$ok) continue;
    }
    $sc = score_for($p, $u, $dest); $p['_score'] = $sc['score'] ?? null; $p['_dist'] = dist_to($p, $dest)['km'] ?? null; $out[] = $p;
}
$sort = $f['sort'] ?: ($dest ? 'distance' : ($isT ? 'score' : 'newest'));
usort($out, function ($a, $b) use ($sort) {
    return match ($sort) { 'price' => ($a['min_price'] ?? 1e9) <=> ($b['min_price'] ?? 1e9), 'distance' => ($a['_dist'] ?? 1e9) <=> ($b['_dist'] ?? 1e9),
        'rating' => ($b['avg_rating'] ?? 0) <=> ($a['avg_rating'] ?? 0), 'score' => ($b['_score'] ?? -1) <=> ($a['_score'] ?? -1), default => 0 };
});
$cmp = $isT ? compare_ids((int)$u['id']) : []; $fav = $isT ? favorite_ids((int)$u['id']) : [];
?>
<form class="filters" method="get">
  <div class="grid">
    <div class="field"><label>Search</label><input class="input" name="q" value="<?= e($f['q']) ?>" placeholder="Name or barangay"></div>
    <div class="field"><label>Barangay</label><select class="input" name="barangay"><option value="">All of Minglanilla</option><?php foreach (BARANGAYS as $b): ?><option <?= $f['barangay'] === $b ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Accommodation type</label><select class="input" name="type"><option value="">Any</option><?php foreach (PROPERTY_TYPES as $k => $v): ?><option value="<?= $k ?>" <?= $f['type'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Room type</label><select class="input" name="room_type"><option value="">Any</option><?php foreach (ROOM_TYPES as $k => $v): ?><option value="<?= $k ?>" <?= $f['room_type'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Min monthly price</label><input class="input" type="number" min="0" name="pmin" value="<?= e($f['pmin'] ?? '') ?>"></div>
    <div class="field"><label>Max monthly price</label><input class="input" type="number" min="0" name="pmax" value="<?= e($f['pmax'] ?? '') ?>"></div>
    <div class="field"><label>Occupants</label><input class="input" type="number" min="1" max="10" name="occ" value="<?= $f['occ'] ?: '' ?>"></div>
    <div class="field"><label>Length of stay (months)</label><input class="input" type="number" min="1" max="60" name="stay" value="<?= $f['stay'] ?: '' ?>"></div>
    <div class="field"><label>Near destination</label><select class="input" name="dest"><option value="0">No destination</option><?php foreach ($dests as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $f['dest'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Sort by</label><select class="input" name="sort"><?php foreach (['' => 'Best fit', 'price' => 'Lowest price', 'distance' => 'Nearest to destination', 'rating' => 'Highest rating'] as $k => $v): ?><option value="<?= $k ?>" <?= ($_GET['sort'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="checks"><label><input type="checkbox" name="avail" value="1" <?= $f['avail'] ? 'checked' : '' ?>>Available now only</label>
    <?php foreach ($am as $id => $name): ?><label><input type="checkbox" name="amen[]" value="<?= $id ?>" <?= in_array($id, $f['amen'], true) ? 'checked' : '' ?>><?= e($name) ?></label><?php endforeach; ?></div>
  <div class="form-actions"><button class="btn btn-glow">Apply filters</button><a class="btn btn-white" href="<?= url('browse.php?dest=0') ?>">Reset</a><span class="muted"><?= count($out) ?> rental(s) found</span></div>
</form>
<?php if ($dest): ?><p class="muted" style="margin-bottom:1rem">Distances are measured to <strong><?= e($dest['name']) ?></strong>: straight-line distance with a road allowance, and travel time estimated at about 20 km/h.<?= $dest['coords_verified'] ? '' : ' This destination\'s map position is approximate.' ?></p><?php endif; ?>
<?php if ($isT && !array_filter([$pref['budget_max'], $pref['preferred_barangay'], $pref['room_type'], $pref['amenity_ids']])): ?><div class="flash info">Set your <a href="<?= url('tenant/preferences.php') ?>" style="text-decoration:underline">preferences</a> to see a suitability score on every listing.</div><?php endif; ?>
<?php if (!$isT): ?><div class="flash info"><a href="<?= url('register.php') ?>" style="text-decoration:underline">Create a tenant account</a> to see suitability scores, save rentals and compare them.</div><?php endif; ?>
<div class="listing-grid"><?php foreach ($out as $p) render_card($p, $u, $dest, $cmp, $fav); if (!$out) echo '<p class="muted">No rentals match these filters. Try widening your price range or removing an amenity.</p>'; ?></div>
<?php compare_bar($u); shell_footer();
