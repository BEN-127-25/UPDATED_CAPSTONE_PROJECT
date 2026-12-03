# Minglanilla Rentals - complete system (PHP 8.1+ / MySQL, XAMPP)

## Install (Windows, XAMPP)
1. Extract this folder to `C:\xampp\htdocs\minglanilla-rentals`.
2. Start **Apache** and **MySQL** in XAMPP.
3. In phpMyAdmin click **Import** and import `database/schema.sql`. It creates a NEW database called `minglanilla_rentals_v2`, so your older database is not touched.
4. Check `config/config.php` (database user/password, `BASE_URL` folder name).
5. Open `http://localhost/minglanilla-rentals/setup.php`, create the administrator, then delete `setup.php`.
6. Sign in as admin. On the admin dashboard click **Load sample data** to create a demo owner, staff, tenant and 5 sample listings (passwords are shown once). Delete `seed.php` afterwards.

## Keys you must add yourself (config/config.php)
- `GOOGLE_MAPS_API_KEY`: enables the interactive map. Without it the site shows "Open in Google Maps" links instead. Restrict the key by HTTP referrer.
- `PAYMONGO_SECRET_KEY` (sk_test_...) and `PAYMONGO_WEBHOOK_SECRET` (whsk_...): enable online payment. In the PayMongo dashboard create a webhook for the event `checkout_session.payment.paid` pointing to `https://YOUR-PUBLIC-URL/minglanilla-rentals/webhooks/paymongo.php`. PayMongo cannot reach `localhost`, so while testing use a tunnel such as ngrok. Without the webhook, payments will stay "waiting for confirmation" by design: the system never marks a bill Paid from the browser redirect.

## What is included
Tenant: browse with filters, destination distance, suitability score with explanation, preferences, favorites, Compare (up to 4) from Browse and Favorites, Rental Comparison and Budget Planning (budget, per-property estimates, remaining budget, usage %, exceeded amount, move-in cost, unconfirmed items flagged), reservation with review step and conflict prevention, my reservations, rental dashboard (room and building layout, calendar, PayMongo payments and receipts, rental info, announcements, maintenance requests with photo, review).
Owner: dashboard with charts, properties (photos, amenities, charges, map coordinates limited to Minglanilla), rooms with occupancy overview, reservations (approve and assign room, reject), tenants and move-out, payments (bills, cash payments with proof, reminders), staff accounts and per-staff permissions, announcements, maintenance, tasks, reports with date filters and CSV export.
Staff: same screens limited to assigned properties and the permissions the owner granted.
Admin: account management only (approve owners, suspend, activate, deactivate), plus a security activity log.

## Security
Prepared statements everywhere, password_hash/password_verify, CSRF tokens on every form and AJAX call, session regeneration at login and 30-minute idle timeout, login rate limiting, server-side role and ownership checks on every page and action, image uploads validated by content and stored under random names with PHP execution blocked in `uploads/`, verified PayMongo webhook signature with amount check and duplicate-event protection.

## Honest limitations
- This code was written without being able to run PHP or MySQL here. Expect a few small bugs on first run; send me the exact error text and I will fix them.
- Distances use straight-line distance x 1.3, and travel time assumes about 20 km/h. They are estimates, not Google Distance Matrix results.
- Destination and sample listing coordinates are APPROXIMATE (marked unverified). Verify destinations in Google Maps and edit the `destinations` table in phpMyAdmin. Sample listings are labeled as demonstration data and are not real businesses.
- The barangay list in `config/config.php` should be checked against the official list.
- Maintenance progress notes are text only (no photos on updates). Monthly bills are created by the owner with one click per month; there is no automatic scheduler or email/SMS sending (in-app notifications only).
