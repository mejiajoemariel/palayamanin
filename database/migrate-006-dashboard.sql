-- Phase 4: farm location (for weather), parcel outlines (for the map) and a small weather store.
-- Adds one table and three empty columns. No existing record is changed or deleted.
-- The app runs this by itself on the first visit after the update (see app/lib/upgrade.php), so importing it is optional.
-- Weather by rounded place, shared by everyone near it. Holds no farm or account.
CREATE TABLE IF NOT EXISTS weather_cache (
  place VARCHAR(40) PRIMARY KEY,
  body MEDIUMTEXT NULL,
  fetched_at DATETIME NULL,
  tried_at DATETIME NOT NULL,
  INDEX (tried_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE farms ADD COLUMN lat DECIMAL(9,6) NULL;
ALTER TABLE farms ADD COLUMN lng DECIMAL(9,6) NULL;
-- Corners of the parcel in walking order, one "lat, lng" per line. The app looks for this column, so keep it last.
ALTER TABLE parcels ADD COLUMN outline TEXT NULL;
