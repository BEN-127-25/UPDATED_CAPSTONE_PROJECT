<?php
// Demonstration data. Admin-only, runs once. Listings are labeled "Sample data" and are NOT real businesses or exact addresses.
require_once __DIR__ . '/includes/functions.php';
$u = require_role('admin');
if (q('SELECT 1 FROM properties WHERE is_sample_data=1 LIMIT 1')->fetchColumn()) { flash('info', 'Sample data already exists.'); redirect('admin/index.php'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { auth_header('Load sample data', 'Adds a demo owner, a demo tenant and sample listings for testing.'); ?>
<p class="muted">This creates demonstration accounts and 5 sample listings spread across Minglanilla barangays. Map pins are approximate. Remove the sample data before real use.</p>
<form method="post" class="form-actions"><?= csrf_field() ?><button class="btn btn-glow">Load sample data</button><a class="btn btn-white" href="<?= url('admin/index.php') ?>">Cancel</a></form><?php auth_footer(); exit; }
csrf_check();
$mk = function (string $role, string $name, string $email, ?int $by = null): array { $pw = bin2hex(random_bytes(5)); q('INSERT INTO users (role, full_name, email, password_hash, status, created_by_owner_id) VALUES (?,?,?,?,\'active\',?)', [$role, $name, $email, password_hash($pw, PASSWORD_DEFAULT), $by]); return [(int)db()->lastInsertId(), $email, $pw]; };
[$ownerId, $oe, $op] = $mk('owner', 'Demo Owner', 'demo.owner@example.test'); [$staffId, $se, $sp] = $mk('staff', 'Demo Staff', 'demo.staff@example.test', $ownerId); [$tenId, $te, $tp] = $mk('tenant', 'Demo Tenant', 'demo.tenant@example.test');
$am = array_flip(all_amenities());
$data = [
 ['Sample Student Boarding House', 'boarding_house', 'Poblacion Ward I', 10.2452, 123.7968, 'Simple rooms for students near the town center. Demonstration listing.', "Visitors allowed until 8 PM.\nNo cooking in rooms.\nQuiet hours after 10 PM.", 6, 1500, 1, 'shared_split', 250, 'shared_split', 100, 'extra', 300, ['Wi-Fi', 'Shared bathroom', 'Study area', 'Visitors allowed', 'Electric fan', 'Curfew'], [['101', 'single', 1, 2500], ['102', 'double', 2, 3600], ['103', 'shared', 4, 1800]]],
 ['Sample Bed Space Dormitory', 'dormitory', 'Tunghaan', 10.2380, 123.7890, 'Affordable bed spaces for workers and students. Demonstration listing.', "Lights out by 11 PM.\nNo pets.\nValid ID required.", 3, 1000, 1, 'included', null, 'included', null, 'none', null, ['Shared bathroom', 'Laundry area', 'CCTV', 'Electric fan'], [['A1', 'bed_space', 6, 1300], ['A2', 'bed_space', 6, 1300]]],
 ['Sample Apartment Units', 'apartment', 'Tubod', 10.2560, 123.8030, 'Small apartment units for individuals or couples. Demonstration listing.', "No loud parties.\nPets allowed with owner approval.", 12, 5000, 2, 'submetered', null, 'submetered', null, 'extra', 500, ['Own bathroom', 'Kitchen access', 'Parking', 'Pets allowed', 'Visitors allowed', 'Water heater'], [['U1', 'whole_unit', 3, 6500], ['U2', 'whole_unit', 3, 6800]]],
 ['Sample Rooms for Rent', 'boarding_room', 'Linao', 10.2290, 123.7850, 'Basic boarding rooms with a shared kitchen. Demonstration listing.', "Visitors in common area only.\nCurfew 10 PM.", 6, 1000, 1, 'shared_split', 200, 'shared_split', 100, 'none', null, ['Wi-Fi', 'Shared bathroom', 'Kitchen access', 'Curfew'], [['R1', 'single', 1, 2200], ['R2', 'single', 1, 2200], ['R3', 'double', 2, 3200]]],
 ['Sample House for Rent', 'house_for_rent', 'Cadulawan', 10.2200, 123.7800, 'Modest family house with two bedrooms. Demonstration listing.', "Pets allowed.\nTenant pays own utilities.", 12, 8000, 2, 'submetered', null, 'submetered', null, 'not_recorded', null, ['Own bathroom', 'Kitchen access', 'Parking', 'Pets allowed', 'Visitors allowed'], [['House', 'whole_unit', 5, 9000]]],
];
foreach ($data as $d) {
    q("INSERT INTO properties (owner_id,name,accommodation_type,barangay,latitude,longitude,description,rules,min_stay_months,deposit_amount,advance_months,electricity_arrangement,electricity_estimate,water_arrangement,water_estimate,internet_arrangement,internet_estimate,is_sample_data,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,'active')", array_merge([$ownerId], array_slice($d, 0, 16)));
    $pid = (int)db()->lastInsertId(); foreach ($d[16] as $a) if (isset($am[$a])) q('INSERT INTO property_amenities VALUES (?,?)', [$pid, $am[$a]]);
    foreach ($d[17] as [$no, $rt, $cap, $pr]) q('INSERT INTO rooms (property_id, room_number, room_type, capacity, monthly_price) VALUES (?,?,?,?,?)', [$pid, $no, $rt, $cap, $pr]);
    if ($d[0] === 'Sample Student Boarding House') { q('INSERT INTO property_staff (property_id, staff_user_id) VALUES (?,?)', [$pid, $staffId]); q('INSERT INTO staff_permissions (property_staff_id, can_edit_rooms, can_update_maintenance, can_post_announcements, can_record_cash_payments) VALUES (?,1,1,1,1)', [(int)db()->lastInsertId()]); }
}
log_activity((int)$u['id'], 'seed_sample_data');
auth_header('Sample data loaded', 'Write these down. Passwords are shown only once.'); ?>
<ul class="factor-list"><li><span>Owner</span><span><?= e($oe) ?><br><?= e($op) ?></span></li><li><span>Staff</span><span><?= e($se) ?><br><?= e($sp) ?></span></li><li><span>Tenant</span><span><?= e($te) ?><br><?= e($tp) ?></span></li></ul>
<p class="hint mt">Sign out and sign in with these to try each role. Delete seed.php when you are done.</p><div class="form-actions"><a class="btn btn-glow" href="<?= url('logout.php') ?>">Sign out</a></div><?php auth_footer();
