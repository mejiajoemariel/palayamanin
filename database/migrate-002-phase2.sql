-- Run this only if you imported schema.sql before Phase 2 (adds the crop calendar and Key Checks tables).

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
