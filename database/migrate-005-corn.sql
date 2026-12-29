-- Corn as a second crop. Adds columns only: every crop already saved stays palay, and no record is changed or deleted.
-- The app runs this by itself on the first visit after the update (see app/lib/upgrade.php), so importing it is optional.
-- Corn field checks:
ALTER TABLE growth_logs ADD COLUMN leaves DECIMAL(5,2) NULL;
ALTER TABLE growth_logs ADD COLUMN ears DECIMAL(7,2) NULL;
ALTER TABLE growth_logs ADD COLUMN black_pct DECIMAL(5,2) NULL;
ALTER TABLE growth_logs ADD COLUMN grain_moisture DECIMAL(5,2) NULL;
-- The app looks for this column, so keep it last.
ALTER TABLE crop_cycles ADD COLUMN crop VARCHAR(20) NOT NULL DEFAULT 'palay' AFTER parcel_id;
