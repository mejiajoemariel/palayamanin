-- Palay Farm Diary, Phase 1 schema (MySQL 8 / MariaDB 10.4+)
-- Import this once in Hostinger hPanel > Databases > phpMyAdmin > Import.

SET NAMES utf8mb4;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE farms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  location VARCHAR(255) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE parcels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  area_ha DECIMAL(8,4) NOT NULL,
  soil_type VARCHAR(80) NULL,
  irrigation VARCHAR(40) NULL,          -- Irrigated (NIA), Pump / STW, Rainfed, Other
  location VARCHAR(255) NULL,
  notes TEXT NULL,
  FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE crop_cycles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parcel_id INT UNSIGNED NOT NULL,
  season ENUM('Wet','Dry') NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  variety VARCHAR(80) NULL,
  seed_source VARCHAR(120) NULL,         -- e.g. RCEF free seeds, certified, own seeds
  planting_method VARCHAR(30) NOT NULL DEFAULT 'Transplanted',
  sowing_date DATE NULL,                 -- seedbed sowing (transplanted crops only)
  planting_date DATE NULL,               -- transplanting day, or seeding day for direct-seeded crops
  maturity_days SMALLINT UNSIGNED NULL,
  area_ha DECIMAL(8,4) NOT NULL,
  palay_price_per_kg DECIMAL(10,2) NULL, -- current farmgate price, used to value worker shares and unsold palay
  status ENUM('Active','Harvested','Closed') NOT NULL DEFAULT 'Active',
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (parcel_id) REFERENCES parcels(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One bill (expense) can be split across several crop cycles (and so across parcels).
CREATE TABLE expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  expense_date DATE NOT NULL,
  stage VARCHAR(40) NOT NULL,
  category VARCHAR(60) NOT NULL,
  item VARCHAR(160) NOT NULL,
  qty DECIMAL(12,3) NULL,
  unit VARCHAR(30) NULL,
  unit_price DECIMAL(12,2) NULL,
  total DECIMAL(12,2) NOT NULL,
  supplier VARCHAR(120) NULL,
  receipt_file VARCHAR(120) NULL,        -- file name inside storage/uploads (outside the public folder)
  remarks TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (expense_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE expense_allocations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  expense_id INT UNSIGNED NOT NULL,
  cycle_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE CASCADE,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE RESTRICT,
  UNIQUE (expense_id, cycle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE workers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NULL,
  notes TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Share of GROSS harvest (before any deduction), set per worker per cycle.
CREATE TABLE cycle_workers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  worker_id INT UNSIGNED NOT NULL,
  share_pct DECIMAL(6,3) NOT NULL,
  role VARCHAR(80) NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE RESTRICT,
  UNIQUE (cycle_id, worker_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cash advances (bale) during the season, deducted from the share at harvest.
CREATE TABLE cash_advances (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  worker_id INT UNSIGNED NOT NULL,
  advance_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  notes VARCHAR(255) NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE harvests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  harvest_date DATE NOT NULL,
  area_harvested_ha DECIMAL(8,4) NULL,
  cavans DECIMAL(10,2) NOT NULL,
  kg_per_cavan DECIMAL(6,2) NOT NULL DEFAULT 50,
  moisture_pct DECIMAL(5,2) NULL,
  notes VARCHAR(255) NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- What was handed over to a worker at settlement: palay (kg) and/or cash.
CREATE TABLE worker_payouts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  worker_id INT UNSIGNED NOT NULL,
  payout_date DATE NOT NULL,
  palay_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
  cash_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  notes VARCHAR(255) NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sales (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  sale_date DATE NOT NULL,
  buyer VARCHAR(120) NOT NULL,
  cavans DECIMAL(10,2) NOT NULL,
  kg_per_cavan DECIMAL(6,2) NOT NULL DEFAULT 50,
  price_per_kg DECIMAL(10,2) NOT NULL,
  notes VARCHAR(255) NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id INT UNSIGNED NOT NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method VARCHAR(40) NULL,              -- Cash, GCash, Bank, Check
  notes VARCHAR(255) NULL,
  FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Phase 2: crop calendar tasks and PalayCheck Key Checks
CREATE TABLE cycle_tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  code VARCHAR(40) NULL,                 -- template code; NULL for tasks you add yourself
  stage VARCHAR(40) NOT NULL,
  title VARCHAR(255) NOT NULL,
  details TEXT NULL,
  key_check TINYINT UNSIGNED NULL,
  source VARCHAR(60) NULL,
  due_start DATE NOT NULL,
  due_end DATE NOT NULL,
  status ENUM('pending','done','skipped') NOT NULL DEFAULT 'pending',
  done_on DATE NULL,
  notes VARCHAR(500) NULL,
  sort SMALLINT NOT NULL DEFAULT 0,
  reminded_on DATE NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  INDEX (status, due_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE key_check_results (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  key_check TINYINT UNSIGNED NOT NULL,
  result ENUM('met','not_met') NULL,
  measured VARCHAR(120) NULL,
  checked_on DATE NULL,
  notes VARCHAR(500) NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  UNIQUE (cycle_id, key_check)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Remembers which expenses were already sent, so a resend over weak signal is not recorded twice.
CREATE TABLE IF NOT EXISTS saved_forms (
  client_uuid CHAR(32) PRIMARY KEY,
  expense_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
