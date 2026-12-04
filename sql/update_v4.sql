-- StudyHub update v4 (permanent StudyHub ID for every member).
-- Run ONCE on a database that already has update_v2 and update_v3 applied.
-- New installs do not need it: the updated schema.sql already includes this.
-- phpMyAdmin: select the studyhub database, open the SQL tab, paste this file, press Go.
-- Do this on BOTH databases: your local XAMPP one and the InfinityFree one.
-- If it says "Duplicate column name", the update was already applied. That is fine.

ALTER TABLE users
  ADD COLUMN public_id VARCHAR(12) NULL DEFAULT NULL AFTER id,
  ADD UNIQUE KEY uq_users_public_id (public_id);

-- Give every existing member an ID right now (new members get theirs when they register).
-- Example result: SH-3F9A1C. In the very unlikely case of "Duplicate entry", just run this UPDATE again.
UPDATE users
SET public_id = CONCAT('SH-', UPPER(SUBSTRING(MD5(CONCAT(id, '-', RAND(), '-', created_at)), 1, 6)))
WHERE role = 'member' AND public_id IS NULL;
