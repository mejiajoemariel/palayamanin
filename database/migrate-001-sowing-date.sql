-- Run this only if you imported schema.sql BEFORE Nov 28, 2026 (adds the seedbed sowing date).
ALTER TABLE crop_cycles ADD COLUMN sowing_date DATE NULL AFTER planting_method;
