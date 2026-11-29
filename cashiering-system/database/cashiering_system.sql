-- =====================================================================
-- University Cashiering System - Database
-- ITEC 116 Final Project  |  Back-end: Cashiering System
--
-- Separate database from the Registration Portal. The two systems only
-- talk through the JSON REST API (see API.md).
--
-- Import in phpMyAdmin (XAMPP) or run:
--   mysql -u root < cashiering-system/database/cashiering_system.sql
-- It drops and recreates the `cashiering_system` database.
-- =====================================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS cashiering_system;
CREATE DATABASE cashiering_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cashiering_system;

-- Cashier accounts (only cashiers can log in to this system)
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  first_name    VARCHAR(80)  NOT NULL,
  last_name     VARCHAR(80)  NOT NULL,
  role          ENUM('cashier') NOT NULL DEFAULT 'cashier',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Fee rules and API switch (editable on the Settings screen)
CREATE TABLE settings (
  setting_key   VARCHAR(50) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- One fee assessment per submitted enrollment (enrollment_ref is unique,
-- so sending the same enrollment again returns the same assessment).
CREATE TABLE assessments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_no    VARCHAR(30) NULL UNIQUE,      -- e.g. "AS-2026-000001"
  enrollment_ref   VARCHAR(30) NOT NULL UNIQUE,  -- from the Registration Portal
  student_no       VARCHAR(20) NOT NULL,
  student_name     VARCHAR(170) NOT NULL,
  program          VARCHAR(20) NOT NULL,
  year_level       TINYINT UNSIGNED NULL,
  term             VARCHAR(50) NOT NULL,
  total_units      TINYINT UNSIGNED NOT NULL,
  total            DECIMAL(10,2) NOT NULL,
  status           ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  portal_notified  TINYINT(1) NOT NULL DEFAULT 0, -- payment pushed to the portal?
  portal_error     VARCHAR(255) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_student (student_no),
  KEY idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE assessment_items (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id  INT UNSIGNED NOT NULL,
  label          VARCHAR(100) NOT NULL,
  amount         DECIMAL(10,2) NOT NULL,
  sort_order     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_items_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Subjects copied from the enrollment (for display on the cashier screen)
CREATE TABLE assessment_subjects (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id  INT UNSIGNED NOT NULL,
  code           VARCHAR(20) NOT NULL,
  title          VARCHAR(150) NOT NULL,
  units          TINYINT UNSIGNED NOT NULL,
  has_lab        TINYINT(1) NOT NULL DEFAULT 0,
  section        VARCHAR(20) NULL,
  schedule       VARCHAR(60) NULL,
  CONSTRAINT fk_subjects_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- One payment per assessment. amount_paid must be > 0 (Requirement 3).
CREATE TABLE payments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id    INT UNSIGNED NOT NULL UNIQUE,
  or_number        VARCHAR(30) NULL UNIQUE,      -- e.g. "OR-2026-000001"
  amount_paid      DECIMAL(10,2) NOT NULL,
  amount_tendered  DECIMAL(10,2) NOT NULL,
  change_due       DECIMAL(10,2) NOT NULL DEFAULT 0,
  method           ENUM('Cash','GCash','Card') NOT NULL DEFAULT 'Cash',
  reference_no     VARCHAR(50) NULL,             -- GCash / card reference
  cashier_id       INT UNSIGNED NOT NULL,
  paid_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_amount_positive CHECK (amount_paid > 0),
  CONSTRAINT fk_pay_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id),
  CONSTRAINT fk_pay_cashier    FOREIGN KEY (cashier_id)    REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  actor       VARCHAR(40) NOT NULL,              -- cashier name, or "portal-api"
  action      VARCHAR(60) NOT NULL,
  details     VARCHAR(255) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_created (created_at)
) ENGINE=InnoDB;

-- =====================================================================
-- SAMPLE DATA
-- =====================================================================

INSERT INTO settings (setting_key, setting_value) VALUES
  ('tuition_per_unit',  '150.00'),
  ('laboratory_fee',    '1200.00'),   -- charged once if at least one subject has a lab
  ('miscellaneous_fee', '1850.00'),
  ('api_online',        '1');         -- 0 = simulate an outage (API answers 503)

-- Test account:  cashier@ecd.edu.ph / cashier123
INSERT INTO users (id, email, password_hash, first_name, last_name) VALUES
  (1, 'cashier@ecd.edu.ph', '$2y$10$7xrGKe0Mxzo86Gk9W6xU0uUMxvubAc3j8Z33FuC2Edhh/0fc7wz5e', 'Bea', 'Ramos');
