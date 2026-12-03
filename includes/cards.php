<?php
require_once __DIR__ . '/functions.php';

function render_card(array $p, ?array $u, ?array $dest = null, array $cmp = [], array $fav = []): void {
    $score = score_for($p, $u, $dest); $d = dist_to($p, $dest); $isT = $u && $u['role'] === 'tenant'; $pid = (int)$p['id'];
    $style = $p['photo'] ? ' style="background-image:url(' . e(url($p['photo'])) . ')"' : '';
    echo '<article class="lcard"><a class="photo" href="' . e(url('property.php?id=' . $pid)) . '"' . $style . '>' . ($p['photo'] ? '' : '<i data-lucide="home"></i>') . '</a><div class="body">';
    echo '<div class="row between"><h3><a href="' . e(url('property.php?id=' . $pid)) . '">' . e($p['name']) . '</a></h3>' . ($score && $score['score'] !== null ? '<span class="score-badge" title="Suitability match">' . (int)$score['score'] . '%</span>' : '') . '</div>';
    echo '<div class="meta"><span>' . e(PROPERTY_TYPES[$p['accommodation_type']]) . '</span><span>Brgy. ' . e($p['barangay']) . '</span>' . ($p['is_sample_data'] ? '<span class="sample-tag">Sample data</span>' : '') . '</div>';
    echo '<div class="price">' . ($p['min_price'] !== null ? peso($p['min_price']) . ' <small>per month, from</small>' : '<small>No room available now</small>') . '</div>';
    echo '<div class="meta"><span>' . (int)$p['free_slots'] . ' space(s) available</span>' . ($p['review_count'] ? '<span class="stars">&#9733;</span><span>' . number_format((float)$p['avg_rating'], 1) . ' (' . (int)$p['review_count'] . ')</span>' : '<span>No reviews yet</span>') . ($d ? '<span>' . $d['km'] . ' km, about ' . $d['min'] . ' min</span>' : '') . '</div>';
    echo '<div class="actions"><a class="btn btn-outline btn-sm" href="' . e(url('property.php?id=' . $pid)) . '">View details</a>';
    if ($isT) {
        $c = in_array($pid, $cmp, true); $f = in_array($pid, $fav, true);
        echo '<button type="button" class="btn btn-white btn-sm' . ($c ? ' on' : '') . '" data-toggle="compare" data-id="' . $pid . '" data-on-label="Selected" data-off-label="Compare"><i data-lucide="columns-2"></i><span>' . ($c ? 'Selected' : 'Compare') . '</span></button>';
        echo '<button type="button" class="btn btn-white btn-sm' . ($f ? ' on' : '') . '" data-toggle="favorite" data-id="' . $pid . '" data-on-label="Saved" data-off-label="Save"><i data-lucide="heart"></i><span>' . ($f ? 'Saved' : 'Save') . '</span></button>';
    }
    echo '</div></div></article>';
}
function compare_bar(?array $u): void {
    if (!$u || $u['role'] !== 'tenant') return; $n = count(compare_ids((int)$u['id']));
    echo '<div class="compare-bar" style="display:' . ($n ? 'flex' : 'none') . '"><span><strong class="cmp-count">' . $n . '</strong> of 4 selected</span>'
       . '<a class="btn btn-glow btn-sm cmp-go' . ($n < 2 ? ' disabled' : '') . '"' . ($n >= 2 ? ' href="' . e(url('tenant/compare.php')) . '"' : '') . '>Compare selected</a>'
       . '<button type="button" class="btn btn-white btn-sm" data-toggle="clear_compare">Clear</button></div>';
}
function render_map(array $points, int $height = 320): void {
    $key = GOOGLE_MAPS_API_KEY; $pts = array_values(array_filter($points, fn($p) => $p['lat'] !== null));
    if (!$pts) { echo '<div class="map">No map pin has been set for this listing yet.</div>'; return; }
    if ($key === '') {
        echo '<div class="map" style="height:' . $height . 'px"><div><p>The interactive map needs a Google Maps API key (set GOOGLE_MAPS_API_KEY in config/config.php).</p>';
        foreach ($pts as $p) echo '<p><a class="btn btn-white btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=' . e($p['lat'] . ',' . $p['lng']) . '">Open ' . e($p['title']) . ' in Google Maps</a></p>';
        echo '</div></div>'; return;
    }
    $id = 'map' . bin2hex(random_bytes(3));
    echo '<div id="' . $id . '" class="map" style="height:' . $height . 'px"></div><script>function init' . $id . '(){var P=' . json_encode($pts, JSON_HEX_TAG | JSON_HEX_AMP) . ';var m=new google.maps.Map(document.getElementById("' . $id . '"),{center:{lat:P[0].lat,lng:P[0].lng},zoom:15});var b=new google.maps.LatLngBounds();P.forEach(function(p){var mk=new google.maps.Marker({position:{lat:p.lat,lng:p.lng},map:m,title:p.title,label:p.main?"":undefined,opacity:p.main?1:.7});b.extend(mk.getPosition());});if(P.length>1)m.fitBounds(b);}</script>';
    static $loaded = false; if (!$loaded) { $loaded = true; echo '<script async src="https://maps.googleapis.com/maps/api/js?key=' . e($key) . '&callback=init' . $id . '"></script>'; }
    else echo '<script>init' . $id . '();</script>';
}
