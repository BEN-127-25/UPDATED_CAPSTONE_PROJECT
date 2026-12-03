<?php
require_once __DIR__ . '/includes/layout.php';
public_header('Find an affordable room in Minglanilla'); ?>
<section class="hero"><div class="container">
  <span class="pill">Minglanilla, Cebu only</span>
  <h1>Find the room that fits your life.</h1>
  <p class="lead">Search boarding houses, dormitories, apartments and rental rooms. See how well each one matches your budget and needs, compare them side by side, then reserve and manage your stay online.</p>
  <div class="hero-actions"><a class="btn btn-glow" href="<?= url('register.php') ?>">Create a free account</a><a class="btn btn-white" href="#features">See how it works</a></div>
  <div class="hero-card" aria-label="Example of a suitability score">
    <div class="row"><div><strong>Suitability match</strong><div class="muted" style="font-size:.78rem">Example of how a score is explained</div></div><div class="score">88%</div></div>
    <div class="factor"><div class="row"><span>Budget</span><span>Matches</span></div><div class="bar"><i style="width:100%"></i></div></div>
    <div class="factor"><div class="row"><span>Location</span><span>Matches</span></div><div class="bar"><i style="width:100%"></i></div></div>
    <div class="factor"><div class="row"><span>Amenities</span><span>Partly matches</span></div><div class="bar"><i style="width:60%"></i></div></div>
  </div>
</div></section>

<section class="section" id="features"><div class="container">
  <div class="section-head"><span class="pill">Features</span></div>
  <div class="grid-3">
    <div class="card"><div class="ico"><i data-lucide="target"></i></div><h3>Suitability score</h3><p>Every listing is scored against your own budget, location, room type, amenities, rules, length of stay and group size, with a plain explanation of the result.</p></div>
    <div class="card"><div class="ico"><i data-lucide="map-pin"></i></div><h3>Destination search</h3><p>Pick a school, mall, hospital or workplace in Minglanilla and see rentals ordered by distance and travel time.</p></div>
    <div class="card"><div class="ico"><i data-lucide="columns-2"></i></div><h3>Compare and budget</h3><p>Put up to four rentals side by side, add your own estimates for utilities and transport, and see what each one really costs per month.</p></div>
  </div>
</div></section>

<section class="section alt"><div class="container">
  <div class="section-head"><span class="pill">What the system covers</span></div>
  <div class="grid-4">
    <div class="stat"><b>7</b><span>factors in the match score</span></div><div class="stat"><b>4</b><span>rentals compared at once</span></div>
    <div class="stat"><b>4</b><span>account roles</span></div><div class="stat"><b>1</b><span>municipality, Minglanilla</span></div>
  </div>
</div></section>

<section class="section" id="tenants"><div class="container split">
  <div><div class="section-head"><span class="pill">For tenants</span></div>
    <h2>From search to moving in, in one place.</h2>
    <ul class="list-lines mt"><li>Reserve a room or bed space<small>Choose your move-in date and length of stay, then wait for approval.</small></li>
      <li>Your own rental dashboard<small>After approval you see your room, due dates, announcements and receipts.</small></li>
      <li>Pay monthly rent online<small>Through PayMongo, with receipts and a clear payment history.</small></li>
      <li>Report problems<small>Send maintenance requests with photos and follow their progress.</small></li></ul></div>
  <div class="sky-panel"><h3 style="font-size:2rem">Know the full cost before you reserve.</h3><p style="margin-top:.8rem;opacity:.92">Rent, deposit, advance payment and utility arrangements are shown up front. Anything an owner has not recorded is marked as unconfirmed, never counted as zero.</p></div>
</div></section>

<section class="section alt" id="owners"><div class="container split">
  <div class="panel-blue"><h3 style="font-size:2rem">Owners keep control. Staff handle the daily work.</h3><p style="opacity:.9">Owners decide what each staff member can do, from updating rooms to approving reservations.</p></div>
  <div><div class="section-head"><span class="pill">For owners and staff</span></div>
    <h2>Run your rentals without the paperwork.</h2>
    <ul class="list-lines mt"><li>Listings, rooms and occupancy<small>Manage several properties under one account.</small></li>
      <li>Reservations and tenants<small>Approve, assign a room and keep records.</small></li>
      <li>Payments and reports<small>Track collections, balances and overdue rent.</small></li></ul></div>
</div></section>

<section class="section"><div class="container"><div class="cta"><span class="pill">Get started</span><h2>Start looking for a place to stay.</h2>
  <a class="btn btn-white" href="<?= url('register.php') ?>">Create an account</a></div></div></section>
<?php public_footer();
