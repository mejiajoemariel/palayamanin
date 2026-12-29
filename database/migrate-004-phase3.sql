-- Phase 3: crop monitoring, diary, treatments and photos.
-- Only adds new tables. It never changes or deletes existing ones, and running it twice is harmless.
-- The app runs this file by itself on the first visit after the update (see app/lib/upgrade.php), so importing it is optional.

-- One field check. Every measure is optional.
CREATE TABLE IF NOT EXISTS growth_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  obs_date DATE NOT NULL,
  density DECIMAL(7,2) NULL,             -- hills per sqm (transplanted) or plants per sqm (direct seeded)
  tillers DECIMAL(6,2) NULL,             -- per hill
  height_cm DECIMAL(6,2) NULL,
  water_cm DECIMAL(6,2) NULL,            -- negative = below the soil surface (AWD tube)
  lcc_low DECIMAL(4,1) NULL,             -- of 10 leaves, how many read below the critical color
  panicles DECIMAL(7,2) NULL,            -- per sqm
  golden_pct DECIMAL(5,2) NULL,
  counts VARCHAR(500) NULL,              -- the separate counts behind each average
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  INDEX (cycle_id, obs_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Targets that depend on the variety.
CREATE TABLE IF NOT EXISTS crop_targets (
  cycle_id INT UNSIGNED PRIMARY KEY,
  height_cm DECIMAL(6,2) NULL,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS diary_entries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  entry_date DATE NOT NULL,
  problem VARCHAR(40) NULL,              -- code in app/lib/health.php; NULL for general notes
  measure VARCHAR(20) NULL,              -- what was counted
  count_value DECIMAL(8,2) NULL,
  weather VARCHAR(40) NULL,
  temp_c DECIMAL(4,1) NULL,
  rain_mm DECIMAL(6,1) NULL,
  enemies VARCHAR(255) NULL,             -- natural enemies seen
  notes TEXT NULL,
  lat DECIMAL(9,6) NULL,
  lng DECIMAL(9,6) NULL,
  status ENUM('open','resolved') NOT NULL DEFAULT 'resolved',
  resolved_on DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  INDEX (cycle_id, entry_date),
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Follow-up checks on a problem.
CREATE TABLE IF NOT EXISTS diary_checks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  diary_id INT UNSIGNED NOT NULL,
  check_date DATE NOT NULL,
  count_value DECIMAL(8,2) NULL,
  result ENUM('better','same','worse','resolved') NOT NULL,
  notes VARCHAR(500) NULL,
  FOREIGN KEY (diary_id) REFERENCES diary_entries(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS treatments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  diary_id INT UNSIGNED NOT NULL,
  treat_date DATE NOT NULL,
  type VARCHAR(40) NOT NULL,
  product VARCHAR(160) NOT NULL,         -- product, or what was done
  dose VARCHAR(120) NULL,
  area_ha DECIMAL(8,4) NULL,
  phi_days SMALLINT UNSIGNED NULL,       -- pre-harvest interval from the label
  cost DECIMAL(12,2) NULL,
  expense_id INT UNSIGNED NULL,          -- set when the cost was also saved in Expenses
  notes VARCHAR(500) NULL,
  FOREIGN KEY (diary_id) REFERENCES diary_entries(id) ON DELETE CASCADE,
  FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The last table is the one the app looks for, so keep it last.
CREATE TABLE IF NOT EXISTS photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cycle_id INT UNSIGNED NOT NULL,
  diary_id INT UNSIGNED NULL,
  taken_on DATE NOT NULL,
  caption VARCHAR(255) NULL,
  file VARCHAR(120) NOT NULL,            -- inside storage/uploads; the small copy is t_<file>
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cycle_id) REFERENCES crop_cycles(id) ON DELETE CASCADE,
  FOREIGN KEY (diary_id) REFERENCES diary_entries(id) ON DELETE CASCADE,
  INDEX (cycle_id, taken_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
