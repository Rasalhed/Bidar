-- Run as a database administrator on the selected, backed-up Bidar MariaDB database before deployment.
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
-- The Krystal runtime can create tables, but cannot add columns to existing ones.
ALTER TABLE listings
  ADD COLUMN IF NOT EXISTS website VARCHAR(500) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS contact_phone VARCHAR(32) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS contact_email VARCHAR(254) NOT NULL DEFAULT '';
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS registered_name VARCHAR(200) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS seller_cr_number VARCHAR(20) NOT NULL DEFAULT '';
ALTER TABLE verif_requests ADD COLUMN IF NOT EXISTS cr_number VARCHAR(20) NOT NULL DEFAULT '';
