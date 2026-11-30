-- StudyHub update v2. Run this ONCE on a database you already created with the first schema.sql.
-- (New installs do not need it: the updated schema.sql already includes these changes.)
-- phpMyAdmin: select the studyhub database, open the SQL tab, paste this file, press Go.
-- If it says "Duplicate column name", the update was already applied. That is fine.

ALTER TABLE users
  ADD COLUMN show_active_status TINYINT(1) NOT NULL DEFAULT 1 AFTER theme_preference,
  ADD COLUMN last_active_at DATETIME NULL DEFAULT NULL AFTER last_login_at;

CREATE TABLE IF NOT EXISTS problem_reports (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  category     VARCHAR(60) NOT NULL,
  subject      VARCHAR(120) NOT NULL,
  description  TEXT NOT NULL,
  page_url     VARCHAR(255) NULL DEFAULT NULL,
  status       ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  admin_note   VARCHAR(500) NULL DEFAULT NULL,
  handled_by   INT UNSIGNED NULL DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_problem_status (status, created_at),
  KEY idx_problem_user (user_id),
  CONSTRAINT fk_problem_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_problem_admin FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
