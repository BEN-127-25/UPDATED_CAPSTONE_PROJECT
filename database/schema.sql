-- Minglanilla Rentals schema (MySQL 8 / MariaDB 10.4+, XAMPP)
-- Import with phpMyAdmin (Import tab) or: mysql -u root < database/schema.sql
CREATE DATABASE IF NOT EXISTS minglanilla_rentals_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE minglanilla_rentals_v2;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('tenant','owner','staff','admin') NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('pending','active','suspended','deactivated') NOT NULL DEFAULT 'active',
  created_by_owner_id INT UNSIGNED NULL,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (role, status),
  FOREIGN KEY (created_by_owner_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE properties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  accommodation_type ENUM('boarding_house','dormitory','apartment','bed_space','boarding_room','house_for_rent','other') NOT NULL,
  barangay VARCHAR(80) NOT NULL,
  address_note VARCHAR(255) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  description TEXT NULL,
  rules TEXT NULL,
  min_stay_months TINYINT UNSIGNED NULL,
  deposit_amount DECIMAL(10,2) NULL,
  advance_months TINYINT UNSIGNED NULL,
  electricity_arrangement ENUM('included','submetered','shared_split','not_recorded') NOT NULL DEFAULT 'not_recorded',
  electricity_estimate DECIMAL(10,2) NULL,
  water_arrangement ENUM('included','submetered','shared_split','not_recorded') NOT NULL DEFAULT 'not_recorded',
  water_estimate DECIMAL(10,2) NULL,
  internet_arrangement ENUM('included','extra','none','not_recorded') NOT NULL DEFAULT 'not_recorded',
  internet_estimate DECIMAL(10,2) NULL,
  other_charges_note VARCHAR(255) NULL,
  is_sample_data TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','active','inactive') NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (owner_id), INDEX (barangay), INDEX (accommodation_type, status),
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE property_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  sort_order TINYINT UNSIGNED DEFAULT 0,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE amenities (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE property_amenities (
  property_id INT UNSIGNED NOT NULL,
  amenity_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (property_id, amenity_id),
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE property_staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  staff_user_id INT UNSIGNED NOT NULL,
  UNIQUE (property_id, staff_user_id),
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE staff_permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_staff_id INT UNSIGNED NOT NULL UNIQUE,
  can_approve_reservations TINYINT(1) DEFAULT 0,
  can_assign_rooms TINYINT(1) DEFAULT 0,
  can_record_cash_payments TINYINT(1) DEFAULT 0,
  can_edit_tenants TINYINT(1) DEFAULT 0,
  can_edit_rooms TINYINT(1) DEFAULT 1,
  can_update_maintenance TINYINT(1) DEFAULT 1,
  can_post_announcements TINYINT(1) DEFAULT 0,
  announcements_need_approval TINYINT(1) DEFAULT 1,
  FOREIGN KEY (property_staff_id) REFERENCES property_staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  room_number VARCHAR(20) NOT NULL,
  room_type ENUM('single','double','shared','bed_space','whole_unit') NOT NULL,
  capacity TINYINT UNSIGNED NOT NULL DEFAULT 1,
  monthly_price DECIMAL(10,2) NOT NULL,
  status ENUM('available','occupied','maintenance','unavailable') NOT NULL DEFAULT 'available',
  UNIQUE (property_id, room_number), INDEX (status),
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tenant_preferences (
  user_id INT UNSIGNED PRIMARY KEY,
  budget_min DECIMAL(10,2) NULL,
  budget_max DECIMAL(10,2) NULL,
  preferred_barangay VARCHAR(80) NULL,
  room_type ENUM('single','double','shared','bed_space','whole_unit') NULL,
  occupants TINYINT UNSIGNED NULL,
  stay_months TINYINT UNSIGNED NULL,
  amenity_ids VARCHAR(255) NULL,
  visitors_needed TINYINT(1) NOT NULL DEFAULT 0,
  has_pet TINYINT(1) NOT NULL DEFAULT 0,
  accepts_curfew TINYINT(1) NOT NULL DEFAULT 1,
  destination_id INT UNSIGNED NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE destinations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  category ENUM('school','mall','hospital','workplace','market','other') NOT NULL,
  barangay VARCHAR(80) NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  coords_verified TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  move_in_date DATE NOT NULL,
  stay_months TINYINT UNSIGNED NOT NULL,
  occupants TINYINT UNSIGNED NOT NULL DEFAULT 1,
  message TEXT NULL,
  emergency_contact_name VARCHAR(120) NULL,
  emergency_contact_phone VARCHAR(30) NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (tenant_id), INDEX (room_id, status),
  FOREIGN KEY (tenant_id) REFERENCES users(id),
  FOREIGN KEY (property_id) REFERENCES properties(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  FOREIGN KEY (decided_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE room_occupants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  reservation_id INT UNSIGNED NOT NULL,
  move_in_date DATE NOT NULL,
  move_out_date DATE NULL,
  status ENUM('active','moved_out') NOT NULL DEFAULT 'active',
  show_in_building_directory TINYINT(1) NOT NULL DEFAULT 1,
  INDEX (room_id, status), INDEX (tenant_id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  FOREIGN KEY (tenant_id) REFERENCES users(id),
  FOREIGN KEY (reservation_id) REFERENCES reservations(id)
) ENGINE=InnoDB;

CREATE TABLE rental_agreements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  occupant_id INT UNSIGNED NOT NULL,
  monthly_rent DECIMAL(10,2) NOT NULL,
  due_day TINYINT UNSIGNED NOT NULL DEFAULT 5,
  deposit_paid DECIMAL(10,2) NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  terms TEXT NULL,
  FOREIGN KEY (occupant_id) REFERENCES room_occupants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  occupant_id INT UNSIGNED NOT NULL,
  reservation_id INT UNSIGNED NULL,
  period_month DATE NOT NULL,
  amount_due DECIMAL(10,2) NOT NULL,
  amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
  due_date DATE NOT NULL,
  status ENUM('pending','paid','failed','overdue') NOT NULL DEFAULT 'pending',
  method ENUM('paymongo','cash','other') NULL,
  recorded_by INT UNSIGNED NULL,
  proof_path VARCHAR(255) NULL,
  paid_at DATETIME NULL,
  UNIQUE (occupant_id, period_month), INDEX (status, due_date),
  FOREIGN KEY (occupant_id) REFERENCES room_occupants(id),
  FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- A PayMongo payment becomes 'paid' only after a signature-verified webhook.
CREATE TABLE payment_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id INT UNSIGNED NOT NULL,
  provider VARCHAR(20) NOT NULL DEFAULT 'paymongo',
  checkout_session_id VARCHAR(80) NULL,
  provider_payment_id VARCHAR(80) NULL,
  reference_no VARCHAR(60) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('created','pending','paid','failed') NOT NULL DEFAULT 'created',
  webhook_verified TINYINT(1) NOT NULL DEFAULT 0,
  raw_event_id VARCHAR(80) NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (checkout_session_id),
  FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  status ENUM('published','pending_approval','archived') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE maintenance_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  occupant_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  category ENUM('plumbing','electrical','facility','cleaning','other') NOT NULL,
  description TEXT NOT NULL,
  photo_path VARCHAR(255) NULL,
  priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  status ENUM('submitted','acknowledged','in_progress','resolved') NOT NULL DEFAULT 'submitted',
  assigned_staff_id INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (occupant_id) REFERENCES room_occupants(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  FOREIGN KEY (assigned_staff_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE maintenance_updates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED NOT NULL,
  note TEXT NOT NULL,
  new_status ENUM('submitted','acknowledged','in_progress','resolved') NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES maintenance_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  assigned_to INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  details TEXT NULL,
  due_date DATE NULL,
  status ENUM('todo','in_progress','done') NOT NULL DEFAULT 'todo',
  notes TEXT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_to) REFERENCES users(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Only tenants with a room_occupants record for the property may review it (enforced in PHP).
CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (property_id, tenant_id),
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (tenant_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE favorites (
  user_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, property_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Rental Comparison and Budget Planning: private to each tenant, never edits the listing.
CREATE TABLE comparison_selections (
  user_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, property_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE budget_plans (
  user_id INT UNSIGNED PRIMARY KEY,
  monthly_budget DECIMAL(10,2) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE budget_estimates (
  user_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  electricity DECIMAL(10,2) NULL,
  water DECIMAL(10,2) NULL,
  internet DECIMAL(10,2) NULL,
  transportation DECIMAL(10,2) NULL,
  other_expenses DECIMAL(10,2) NULL,
  initial_utilities DECIMAL(10,2) NULL,
  PRIMARY KEY (user_id, property_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, is_read),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  detail VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160),
  ip VARCHAR(45),
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (email, attempted_at), INDEX (ip, attempted_at)
) ENGINE=InnoDB;

INSERT INTO amenities (name) VALUES
('Wi-Fi'),('Own bathroom'),('Shared bathroom'),('Kitchen access'),('Laundry area'),('Study area'),
('Parking'),('CCTV'),('Water heater'),('Electric fan'),('Air conditioning'),('Furnished'),
('Visitors allowed'),('Pets allowed'),('Curfew');

-- Destinations inside Minglanilla. Coordinates are APPROXIMATE (coords_verified=0): verify each in Google Maps and update in phpMyAdmin.
INSERT INTO destinations (name, category, barangay, latitude, longitude, coords_verified) VALUES
('Gaisano Grand Mall Minglanilla','mall',NULL,10.2455000,123.7960000,0),
('Home Builders Centre Minglanilla','mall',NULL,10.2490000,123.7985000,0),
('Minglanilla Municipal Hall','workplace','Poblacion Ward I',10.2447000,123.7961000,0),
('Minglanilla Public Market','market','Poblacion Ward I',10.2440000,123.7955000,0),
('Minglanilla National High School','school',NULL,10.2420000,123.7940000,0);
