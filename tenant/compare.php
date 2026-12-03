<?php
require_once __DIR__ . '/../includes/cards.php';
$u = require_role('tenant'); $uid = (int)$u['id'];
$ids = compare_ids($uid); $fields = ['electricity', 'water', 'internet', 'transportation', 'other_expenses', 'initial_utilities'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'remove') { q('DELETE FROM comparison_selections WHERE user_id=? AND property_id=?', [$uid, (int)($_POST['pid'] ?? 0)]); flash('success', 'Removed from comparison. It is still in your favorites if you saved it.'); redirect('tenant/compare.php'); }
    if ($act === 'clear') { q('DELETE FROM comparison_selections WHERE user_id=?', [$uid]); redirect('browse.php'); }
    if ($act === 'budget') {
        $err = []; $b = num($_POST['budget'] ?? ''); if ($b !== null && $b < 0) $err[] = 'Budget cannot be negative.';
        $est = []; foreach ($ids as $pid) foreach ($fields as $fl) { $raw = $_POST['est'][$pid][$fl] ?? ''; $val = num($raw); if (trim((string)$raw) !== '' && ($val === null || $val < 0 || $val > 10000000)) $err[] = 'Enter amounts as positive numbers only.'; $est[$pid][$fl] = $val; }
        if ($err) flash('error', $err[0]);
        else {
            q('REPLACE INTO budget_plans (user_id, monthly_budget) VALUES (?,?)', [$uid, $b]);
            foreach ($ids as $pid) q('REPLACE INTO budget_estimates (user_id,property_id,electricity,water,internet,transportation,other_expenses,initial_utilities) VALUES (?,?,?,?,?,?,?,?)', [$uid, $pid, $est[$pid]['electricity'], $est[$pid]['water'], $est[$pid]['internet'], $est[$pid]['transportation'], $est[$pid]['other_expenses'], $est[$pid]['initial_utilities']]);
            flash('success', 'Budget saved and recalculated.');
        }
        redirect('tenant/compare.php' . (isset($_GET['dest']) ? '?dest=' . (int)$_GET['dest'] : ''));
    }
}
dash_header($u, 'Compare rentals', 'tenant/compare.php');
if (count($ids) < 2) { echo '<div class="card white"><h3>Select at least two rentals</h3><p>Use Compare on a listing or a saved favorite. You have ' . count($ids) . ' selected.</p><p class="mt"><a class="btn btn-glow" href="' . e(url('browse.php')) . '">Find rentals</a> <a class="btn btn-white" href="' . e(url('tenant/favorites.php')) . '">Favorites</a></p></div>'; compare_bar($u); dash_footer(); exit; }
$props = q(listing_select() . ' WHERE p.id IN (' . in_clause($ids) . ') ORDER BY FIELD(p.id,' . implode(',', array_map('intval', $ids)) . ')', $ids)->fetchAll();
$dests = q('SELECT * FROM destinations ORDER BY name')->fetchAll(); $pref = tenant_prefs($uid);
$destId = isset($_GET['dest']) ? (int)$_GET['dest'] : (int)$pref['destination_id']; $dest = null; foreach ($dests as $d) if ((int)$d['id'] === $destId) $dest = $d;
$budget = q('SELECT monthly_budget FROM budget_plans WHERE user_id=?', [$uid])->fetchColumn(); $budget = ($budget === false || $budget === null) ? null : (float)$budget;
$ests = []; foreach (q('SELECT * FROM budget_estimates WHERE user_id=?', [$uid])->fetchAll() as $r) $ests[(int)$r['property_id']] = $r;
$am = all_amenities(); $cols = [];
foreach ($props as $p) {
    $pid = (int)$p['id']; $rooms = property_rooms($pid); $sc = score_for($p, $u, $dest); $bd = budget_for($p, $p['min_price'] !== null ? (float)$p['min_price'] : null, $ests[$pid] ?? [], $budget);
    $types = array_unique(array_map(fn($r) => ROOM_TYPES[$r['room_type']], $rooms)); $caps = array_map(fn($r) => (int)$r['capacity'], $rooms);
    $names = array_map(fn($a) => $am[$a] ?? '', property_amenity_ids($pid)); sort($names); $d = dist_to($p, $dest);
    $cols[] = ['p' => $p, 'sc' => $sc, 'bd' => $bd, 'rows' => [
        'Location' => 'Brgy. ' . $p['barangay'], 'Accommodation type' => PROPERTY_TYPES[$p['accommodation_type']], 'Room types' => implode(', ', $types) ?: 'None listed',
        'Monthly rent (lowest available)' => $p['min_price'] !== null ? peso($p['min_price']) : 'No room available', 'Capacity per room' => $caps ? (min($caps) === max($caps) ? min($caps) : min($caps) . ' to ' . max($caps)) . ' person(s)' : 'Not recorded',
        'Availability' => (int)$p['free_slots'] . ' space(s) available', 'Amenities' => implode(', ', $names) ?: 'None recorded', 'Rules and policies' => trim(($p['rules'] ?: 'None recorded') . ($p['min_stay_months'] ? "\nMinimum stay: " . $p['min_stay_months'] . ' months' : '')),
        'Electricity' => ARRANGEMENTS[$p['electricity_arrangement']] . ($p['electricity_estimate'] !== null ? ', about ' . peso($p['electricity_estimate']) : ''), 'Water' => ARRANGEMENTS[$p['water_arrangement']] . ($p['water_estimate'] !== null ? ', about ' . peso($p['water_estimate']) : ''),
        'Internet' => ARRANGEMENTS[$p['internet_arrangement']] . ($p['internet_estimate'] !== null ? ', about ' . peso($p['internet_estimate']) : ''), 'Deposit' => $p['deposit_amount'] !== null ? peso($p['deposit_amount']) : 'Not recorded',
        'Advance payment' => $p['advance_months'] !== null ? $p['advance_months'] . ' month(s)' : 'Not recorded', 'Other charges' => $p['other_charges_note'] ?: 'None recorded',
        'Distance to destination' => $dest ? ($d ? $d['km'] . ' km, about ' . $d['min'] . ' min' : 'No map pin') : 'Choose a destination below', 'Suitability score' => $sc && $sc['score'] !== null ? $sc['score'] . '%' : 'Set preferences']];
}
$labels = array_keys($cols[0]['rows']);
?>
<form method="get" class="toolbar"><select class="input" name="dest" style="max-width:320px"><option value="0">No destination</option><?php foreach ($dests as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $destId === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select><button class="btn btn-white btn-sm">Show distance</button></form>
<div class="table-wrap"><table class="cmp"><thead><tr><th class="rowh"></th><?php foreach ($cols as $c): ?><th><a href="<?= e(url('property.php?id=' . (int)$c['p']['id'])) ?>"><strong><?= e($c['p']['name']) ?></strong></a><?= $c['p']['is_sample_data'] ? '<br><span class="sample-tag">Sample data</span>' : '' ?>
<form method="post" style="margin-top:.4rem"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="pid" value="<?= (int)$c['p']['id'] ?>"><button class="btn btn-white btn-sm">Remove</button></form></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($labels as $l): $vals = array_map(fn($c) => $c['rows'][$l], $cols); $diff = count(array_unique($vals)) > 1; ?><tr><td class="rowh"><?= e($l) ?></td><?php foreach ($vals as $val): ?><td class="<?= $diff ? 'diff' : '' ?>"><?= nl2br(e($val)) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
<p class="hint">Shaded cells differ between the rentals. Rows marked "Not recorded" mean the owner has not provided that information; it is not the same as zero.</p>

<h2 style="font-size:2rem;margin:2rem 0 1rem">Budget planning</h2>
<form method="post" class="card white"><?= csrf_field() ?><input type="hidden" name="action" value="budget">
  <div class="field" style="max-width:340px"><label>Your maximum monthly budget for rent and related expenses</label><input class="input" type="number" min="0" step="0.01" name="budget" value="<?= $budget !== null ? e($budget) : '' ?>" placeholder="e.g. 6000"></div>
  <p class="hint">Amounts you type are your own estimates and never change the owner's listing. Leave a field blank if you do not know; blank items are shown as unconfirmed and left out of the total.</p>
  <div class="table-wrap mt"><table class="cmp"><thead><tr><th class="rowh">Your monthly estimates</th><?php foreach ($cols as $c) echo '<th>' . e($c['p']['name']) . '</th>'; ?></tr></thead><tbody>
  <?php foreach (['electricity' => 'Electricity', 'water' => 'Water', 'internet' => 'Internet', 'transportation' => 'Transportation', 'other_expenses' => 'Other expenses', 'initial_utilities' => 'Initial utilities (one-time, for move-in)'] as $fl => $lbl): ?>
  <tr><td class="rowh"><?= e($lbl) ?></td><?php foreach ($cols as $c): $pid = (int)$c['p']['id']; $hint = in_array($fl, ['electricity', 'water', 'internet'], true) ? $c['p'][$fl . '_estimate'] : null; ?><td><input class="input" type="number" min="0" step="0.01" name="est[<?= $pid ?>][<?= $fl ?>]" value="<?= isset($ests[$pid][$fl]) ? e($ests[$pid][$fl]) : '' ?>" placeholder="<?= $hint !== null ? 'Owner: ' . e($hint) : '' ?>"></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
  <div class="form-actions"><button class="btn btn-glow">Save and calculate</button></div></form>

<div class="cols-<?= min(3, count($cols)) ?>" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
<?php foreach ($cols as $c): $bd = $c['bd']; ?><div class="card white"><h3><?= e($c['p']['name']) ?></h3>
  <ul class="factor-list"><?php foreach ($bd['lines'] as $lbl => $l): ?><li><span><?= e($lbl) ?><br><span class="src"><?= e($l['src']) ?></span></span><span><?= $l['v'] === null ? '<span class="unc">Unconfirmed</span>' : peso($l['v']) ?></span></li><?php endforeach; ?>
  <li><strong>Estimated monthly total</strong><strong><?= peso($bd['total']) ?></strong></li></ul>
  <?php if ($bd['missing']): ?><p class="unc mt">Not included in the total: <?= e(implode(', ', $bd['missing'])) ?>.</p><?php endif; ?>
  <?php if ($bd['state'] !== null): $over = $bd['state'] === 'exceeded'; ?><div class="meter mt"><i class="<?= $over ? 'over' : '' ?>" style="width:<?= min(100, round($bd['usage'])) ?>%"></i></div>
    <p class="mt"><?= round($bd['usage'], 1) ?>% of budget used &middot; <?= $over ? '<span class="chip bad">Budget exceeded</span> by ' . peso(abs($bd['remaining'])) : ($bd['state'] === 'full' ? '<span class="chip warn">Fully allocated</span>' : '<span class="chip ok">Within budget</span> ' . peso($bd['remaining']) . ' remaining') ?></p>
  <?php else: ?><p class="hint mt">Enter a budget above to see what is left.</p><?php endif; ?>
  <p class="mt"><strong>Estimated initial move-in cost</strong></p>
  <ul class="factor-list"><?php foreach ($bd['movein'] as $lbl => $v): ?><li><span><?= e($lbl) ?></span><span><?= peso($v) ?></span></li><?php endforeach; ?><li><strong>Total</strong><strong><?= peso($bd['movein_total']) ?></strong></li></ul>
  <?php if ($bd['movein_unrecorded']): ?><p class="unc">Not recorded by the owner: <?= e(implode(', ', $bd['movein_unrecorded'])) ?>. Ask the owner before relying on this total.</p><?php endif; ?></div><?php endforeach; ?></div>

<?php
$known = array_filter($cols, fn($c) => $c['p']['min_price'] !== null); $withBud = $budget !== null ? $known : [];
$low = $known ? array_reduce($known, fn($a, $c) => $a === null || $c['bd']['total'] < $a['bd']['total'] ? $c : $a) : null;
$most = $withBud ? array_reduce($withBud, fn($a, $c) => $a === null || $c['bd']['remaining'] > $a['bd']['remaining'] ? $c : $a) : null;
$fit = array_filter($withBud, fn($c) => $c['bd']['state'] !== 'exceeded'); $exc = array_filter($withBud, fn($c) => $c['bd']['state'] === 'exceeded');
$best = null; foreach ($cols as $c) if ($c['sc'] && $c['sc']['score'] !== null && ($best === null || $c['sc']['score'] > $best['sc']['score'])) $best = $c;
$nm = fn($arr) => implode(', ', array_map(fn($c) => $c['p']['name'], $arr)) ?: 'None';
?>
<div class="card white"><h3>Comparison summary</h3><p class="muted">Based on recorded listing data and your own inputs. This is information to support your decision, not a recommendation.</p>
<ul class="factor-list mt">
<li><span>Lowest estimated monthly expenses</span><span><?= $low ? e($low['p']['name']) . ' (' . peso($low['bd']['total']) . ')' : 'No data' ?></span></li>
<li><span>Within your budget</span><span><?= $budget !== null ? e($nm($fit)) : 'Enter a budget' ?></span></li>
<li><span>Largest remaining budget</span><span><?= $most ? e($most['p']['name']) . ' (' . peso($most['bd']['remaining']) . ')' : 'Enter a budget' ?></span></li>
<li><span>Exceeds your budget</span><span><?= $budget !== null ? e($nm($exc)) : 'Enter a budget' ?></span></li>
<li><span>Highest suitability score</span><span><?= $best ? e($best['p']['name']) . ' (' . $best['sc']['score'] . '%)' : 'Set preferences' ?></span></li></ul>
<?php if (array_filter($cols, fn($c) => $c['bd']['missing'])): ?><p class="unc mt">Some rentals have unconfirmed expenses, so their totals may be lower than the real cost. Compare with care.</p><?php endif; ?></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-white btn-sm">Clear all selections</button></form>
<?php compare_bar($u); dash_footer();
