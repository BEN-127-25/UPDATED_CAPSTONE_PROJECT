<?php
require_once __DIR__ . '/../includes/cards.php';
$u = require_role('tenant'); $uid = (int)$u['id'];
$rows = q(listing_select() . " JOIN favorites f ON f.property_id=p.id AND f.user_id=? WHERE p.status='active' ORDER BY f.created_at DESC", [$uid])->fetchAll();
$cmp = compare_ids($uid); $fav = favorite_ids($uid);
dash_header($u, 'Favorites', 'tenant/favorites.php'); ?>
<p class="muted" style="margin-bottom:1rem">Use <strong>Compare</strong> to add a saved rental to your comparison list. Removing it from the list does not remove it from your favorites.</p>
<div class="listing-grid"><?php foreach ($rows as $p) render_card($p, $u, null, $cmp, $fav); if (!$rows) echo '<p class="muted">You have not saved any rentals yet. <a href="' . e(url('browse.php')) . '" style="text-decoration:underline">Find rentals</a></p>'; ?></div>
<?php compare_bar($u); dash_footer();
