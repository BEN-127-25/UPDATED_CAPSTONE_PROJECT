<?php
// Server-side settings. Secret keys stay here - never in HTML or JavaScript.
define('APP_NAME', 'Minglanilla Rentals');
define('BASE_URL', '/minglanilla-rentals');   // folder name inside C:\xampp\htdocs\
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'minglanilla_rentals_v2');
define('DB_USER', 'root');
define('DB_PASS', '');                         // XAMPP default is empty
define('SESSION_TIMEOUT', 1800);               // seconds of inactivity before logout
define('GOOGLE_MAPS_API_KEY', '');             // restrict by HTTP referrer in Google Cloud
define('PAYMONGO_SECRET_KEY', '');             // sk_test_...
define('PAYMONGO_WEBHOOK_SECRET', '');         // from PayMongo dashboard > Webhooks
// Verify this list against the official barangay list / Google Maps before final use.
const BARANGAYS = ['Cadulawan','Calajoan','Camp 7','Cansomoroy','Guindaruhan','Linao','Manduang','Pakigne','Poblacion Ward I','Poblacion Ward II','Poblacion Ward III','Poblacion Ward IV','Tubod','Tulay','Tunghaan','Turo','Vito'];
