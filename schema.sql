-- Taka Safi Nakuru: database schema and starter data
CREATE DATABASE IF NOT EXISTS taka_safi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE taka_safi;

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  contact VARCHAR(120) NOT NULL UNIQUE,          -- email or phone
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('resident','admin') NOT NULL DEFAULT 'resident',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS locations (
  location_id INT AUTO_INCREMENT PRIMARY KEY,
  location_name VARCHAR(80) NOT NULL UNIQUE,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS schedules (
  schedule_id INT AUTO_INCREMENT PRIMARY KEY,
  location_id INT NOT NULL,
  collection_day ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  frequency VARCHAR(40) NOT NULL DEFAULT 'Weekly',
  notes VARCHAR(255) NULL,
  updated_by INT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (location_id) REFERENCES locations(location_id),
  FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reports (
  report_id INT AUTO_INCREMENT PRIMARY KEY,
  reference_code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  location_id INT NOT NULL,
  category VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  submitted_at DATETIME NOT NULL,
  current_status ENUM('Submitted','Under Review','Assigned','Resolved','Closed') NOT NULL DEFAULT 'Submitted',
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (location_id) REFERENCES locations(location_id),
  INDEX (current_status), INDEX (submitted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS report_status_history (
  history_id INT AUTO_INCREMENT PRIMARY KEY,
  report_id INT NOT NULL,
  status ENUM('Submitted','Under Review','Assigned','Resolved','Closed') NOT NULL,
  action_note VARCHAR(300) NULL,
  updated_by INT NULL,                           -- NULL = resident's own submission
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
  FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO locations (location_name) VALUES ('London'),('Kiamunyi'),('Njoro'),('Langa');

-- Default administrator. Sign in with admin@takasafi.local / Admin@123, then change this password.
INSERT IGNORE INTO users (name, contact, password_hash, role, created_at)
VALUES ('System Administrator','admin@takasafi.local','$2y$10$Utnb1kWHv6kf2CgiSFKmvuIQh2mMwGP3Nr0nWklMUpZb2rwP7GSma','admin',NOW());

-- SAMPLE schedules only. Replace with the verified schedule from the service provider
-- (Admin > Schedules) before real use.
INSERT INTO schedules (location_id, collection_day, frequency, notes, updated_by, updated_at)
SELECT l.location_id, s.d, 'Weekly', 'Sample data: replace with verified schedule', NULL, NOW()
FROM (SELECT 'London' n,'Monday' d UNION ALL SELECT 'Kiamunyi','Wednesday' UNION ALL SELECT 'Njoro','Friday' UNION ALL SELECT 'Langa','Tuesday') s
JOIN locations l ON l.location_name = s.n
WHERE NOT EXISTS (SELECT 1 FROM schedules);
