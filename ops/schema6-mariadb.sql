-- Run as a database administrator on the selected, backed-up MariaDB v5 database.
-- Leave the app grants and migration markers unchanged. Safe to repeat after a partial run.
ALTER TABLE garden_plants
  ADD COLUMN IF NOT EXISTS age_band VARCHAR(12) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS irrigation VARCHAR(12) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS water VARCHAR(12) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS place VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE care_trees ADD COLUMN IF NOT EXISTS plant_id INT NOT NULL DEFAULT 0;
ALTER TABLE diagnoses ADD COLUMN IF NOT EXISTS plant_id INT NOT NULL DEFAULT 0;
ALTER TABLE questions
  ADD COLUMN IF NOT EXISTS plant_id INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS plant_note TEXT;
