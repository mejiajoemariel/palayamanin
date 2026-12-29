-- Remembers which expenses were already sent, so a resend over weak signal is not recorded twice.
-- The app also creates this table by itself the first time it is needed, so running this file is optional.
CREATE TABLE IF NOT EXISTS saved_forms (
  client_uuid CHAR(32) PRIMARY KEY,
  expense_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
