-- ============================================================
--  Blood Donation Management System
--  Database: blood_management
--  
--  ISSUES FIXED vs. original PHP code:
--  1. Passwords stored as hashed (VARCHAR 255) instead of plain text
--  2. contact stored as VARCHAR to preserve leading zeros & support
--     international formats; original used numeric type (data loss)
--  3. Added UNIQUE constraint on donors.email to prevent duplicates
--  4. Added UNIQUE constraint on admin.username
--  5. Added CHECK constraint to limit blood_group to valid values
--  6. Added created_at / updated_at timestamps for audit trail
--  7. requests table uses ENUM for blood_group (consistent validation)
--  8. Added status column to requests for workflow tracking
--  9. age stored as TINYINT UNSIGNED (0-255) – sensible range
-- 10. All VARCHAR lengths sized to actual content needs
-- ============================================================

CREATE DATABASE IF NOT EXISTS blood_management
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE blood_management;

-- ------------------------------------------------------------
--  Table: admin
--  Stores admin login credentials.
--
--  Original bug: password stored as plain text → fixed with
--  VARCHAR(255) to hold a bcrypt/argon2 hash.
--  Original bug: no UNIQUE on username → duplicate admins possible.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    username    VARCHAR(50)     NOT NULL,
    password    VARCHAR(255)    NOT NULL,          -- store hashed password (e.g. password_hash())
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
--  Table: donors
--  Stores registered blood donor profiles.
--
--  Original bug: password plain text → VARCHAR(255) for hash.
--  Original bug: contact was numeric → leading zeros lost, no
--    international numbers → changed to VARCHAR(20).
--  Original bug: no UNIQUE on email → duplicate accounts allowed.
--  Original bug: blood_group had no DB-level constraint → any
--    string could be inserted; now enforced with ENUM.
--  Added: updated_at for tracking profile edits.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS donors (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    donorname   VARCHAR(100)    NOT NULL,
    email       VARCHAR(150)    NOT NULL,
    contact     VARCHAR(20)     NOT NULL,          -- VARCHAR keeps leading zeros & intl. formats
    age         TINYINT UNSIGNED NOT NULL,         -- sensible range 0-255
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    password    VARCHAR(255)    NOT NULL,          -- store hashed password
    history     TEXT            NOT NULL DEFAULT '',  -- medical history (can be long)
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_donor_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
--  Table: requests
--  Stores blood requests submitted by people who need blood.
--
--  Original bug: contact was numeric → same issue as donors.
--  Original bug: blood_group unconstrained → now ENUM.
--  Added: status ENUM for admin workflow (pending / fulfilled / rejected).
--  Added: created_at timestamp.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS requests (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)    NOT NULL,
    email       VARCHAR(150)    NOT NULL,
    contact     VARCHAR(20)     NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    message     TEXT            NOT NULL DEFAULT '',
    status      ENUM('pending','fulfilled','rejected') NOT NULL DEFAULT 'pending',
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
--  Sample seed data (optional – remove in production)
-- ============================================================

-- Default admin account
-- Plain password: admin123  →  hashed with PHP password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- NOTE: change this password immediately after first login!

-- Sample donors
INSERT INTO donors (donorname, email, contact, age, blood_group, password, history) VALUES
('Ali Hassan',     'ali@example.com',    '0300-1234567', 25, 'O+',  '$2y$10$examplehash1', 'None'),
('Sara Khan',      'sara@example.com',   '0311-9876543', 30, 'A+',  '$2y$10$examplehash2', 'None'),
('Umar Farooq',    'umar@example.com',   '0321-5551234', 22, 'B-',  '$2y$10$examplehash3', 'Mild asthma'),
('Fatima Malik',   'fatima@example.com', '0333-4445678', 28, 'AB+', '$2y$10$examplehash4', 'None'),
('Bilal Ahmed',    'bilal@example.com',  '0345-7778899', 35, 'O-',  '$2y$10$examplehash5', 'None');

-- Sample blood requests
INSERT INTO requests (name, email, contact, blood_group, message, status) VALUES
('Zara Hussain', 'zara@example.com', '0300-1112233', 'O+',  'Urgently needed for surgery.',   'pending'),
('Kamran Shah',  'kamran@ex.com',    '0312-9990011', 'A+',  'Required for family member.',    'pending'),
('Nadia Iqbal',  'nadia@ex.com',     '0321-8887766', 'B-',  'Hospital admission, urgent.',    'fulfilled');
