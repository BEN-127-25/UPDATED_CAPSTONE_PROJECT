<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_role('tenant'); $uid = (int)$u['id']; $am = all_amenities(); $dests = q('SELECT id, name FROM destinations ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $err = [];
    $bmin = num($_POST['budget_min'] ?? ''); $bmax = num($_POST['budget_max'] ?? ''); $brgy = $_POST['preferred_barangay'] ?? ''; $rt = $_POST['room_type'] ?? '';
    $occ = ($_POST['occupants'] ?? '') === '' ? null : (int)$_POST['occupants']; $stay = ($_POST['stay_months'] ?? '') === '' ? null : (int)$_POST['stay_months'];
    $dest = (int)($_POST['destination_id'] ?? 0); $ids = array_values(array_intersect(array_map('intval', (array)($_POST['amenities'] ?? [])), array_keys($am)));
    if ($bmin !== null && $bmax !== null && $bmin > $bmax) $err[] = 'Minimum budget cannot be higher than maximum budget.';
    if (($bmin !== null && $bmin < 0) || ($bmax !== null && $bmax < 0)) $err[] = 'Budget cannot be negative.';
    if ($brgy !== '' && !in_array($brgy, BARANGAYS, true)) $err[] = 'Choose a barangay from the list.';
    if ($rt !== '' && !isset(ROOM_TYPES[$rt])) $err[] = 'Choose a valid room type.';
    if ($occ !== null && ($occ < 1 || $occ > 10)) $err[] = 'Occupants must be between 1 and 10.';
    if ($stay !== null && ($stay < 1 || $stay > 60)) $err[] = 'Length of stay must be between 1 and 60 months.';
    if ($err) foreach ($err as $m) flash('error', $m);
    else {
        q('REPLACE INTO tenant_preferences (user_id,budget_min,budget_max,preferred_barangay,room_type,occupants,stay_months,amenity_ids,visitors_needed,has_pet,accepts_curfew,destination_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
          [$uid, $bmin, $bmax, $brgy ?: null, $rt ?: null, $occ, $stay, implode(',', $ids), !empty($_POST['visitors_needed']) ? 1 : 0, !empty($_POST['has_pet']) ? 1 : 0, !empty($_POST['accepts_curfew']) ? 1 : 0, isset($dests[$dest]) ? $dest : null]);
        flash('success', 'Preferences saved. Scores now reflect them.'); redirect('tenant/preferences.php');
    }
}
$p = tenant_prefs($uid); $sel = array_filter(array_map('intval', explode(',', (string)$p['amenity_ids'])));
dash_header($u, 'Preferences', 'tenant/preferences.php'); ?>
<p class="muted" style="margin-bottom:1rem">Your suitability score uses only what you fill in here. Leave a field blank to leave that factor out.</p>
<form method="post" class="card white"><?= csrf_field() ?>
<div class="cols-3"><div class="field"><label>Budget from (monthly)</label><input class="input" type="number" min="0" name="budget_min" value="<?= e($p['budget_min']) ?>"></div>
<div class="field"><label>Budget up to (monthly)</label><input class="input" type="number" min="0" name="budget_max" value="<?= e($p['budget_max']) ?>"></div>
<div class="field"><label>Preferred barangay</label><select class="input" name="preferred_barangay"><option value="">No preference</option><?php foreach (BARANGAYS as $b): ?><option <?= $p['preferred_barangay'] === $b ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Room type</label><select class="input" name="room_type"><option value="">No preference</option><?php foreach (ROOM_TYPES as $k => $v): ?><option value="<?= $k ?>" <?= $p['room_type'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Number of occupants</label><input class="input" type="number" min="1" max="10" name="occupants" value="<?= e($p['occupants']) ?>"></div>
<div class="field"><label>Planned stay (months)</label><input class="input" type="number" min="1" max="60" name="stay_months" value="<?= e($p['stay_months']) ?>"></div>
<div class="field"><label>Important destination</label><select class="input" name="destination_id"><option value="0">None</option><?php foreach ($dests as $id => $n): ?><option value="<?= $id ?>" <?= (int)$p['destination_id'] === $id ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select><p class="hint">When set, location is scored by distance to it.</p></div></div>
<div class="field"><label>Amenities you want</label><div class="checks"><?php foreach ($am as $id => $n): ?><label><input type="checkbox" name="amenities[]" value="<?= $id ?>" <?= in_array($id, $sel, true) ? 'checked' : '' ?>><?= e($n) ?></label><?php endforeach; ?></div></div>
<div class="field"><label>Rules</label><div class="checks"><label><input type="checkbox" name="visitors_needed" value="1" <?= $p['visitors_needed'] ? 'checked' : '' ?>>I need visitors allowed</label><label><input type="checkbox" name="has_pet" value="1" <?= $p['has_pet'] ? 'checked' : '' ?>>I have a pet</label><label><input type="checkbox" name="accepts_curfew" value="1" <?= $p['accepts_curfew'] ? 'checked' : '' ?>>I accept a curfew</label></div></div>
<div class="form-actions"><button class="btn btn-glow">Save preferences</button></div></form>
<div class="card white"><h3>How the score is calculated</h3><p>Each factor is rated from 0 to 100% and weighted: <?php echo implode(', ', array_map(fn($k, $w) => str_replace('_', ' ', $k) . " $w", array_keys(SCORE_WEIGHTS), SCORE_WEIGHTS)); ?>. Factors you leave blank are dropped and the rest are re-weighted, so the score is the weighted average of what you care about. The same inputs always give the same score.</p></div>
<?php dash_footer();
