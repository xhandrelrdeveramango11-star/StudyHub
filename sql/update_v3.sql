-- StudyHub update v3 (follow system). Run ONCE on a database that already has update_v2 applied.
-- New installs do not need it: the updated schema.sql already includes these changes.
-- phpMyAdmin: select the studyhub database, open the SQL tab, paste this file, press Go.
-- If it says "Duplicate column name", the update was already applied. That is fine.

ALTER TABLE users
  ADD COLUMN followers_visibility ENUM('public','private') NOT NULL DEFAULT 'public' AFTER show_active_status,
  ADD COLUMN following_visibility ENUM('public','private') NOT NULL DEFAULT 'public' AFTER followers_visibility;

CREATE TABLE IF NOT EXISTS follows (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  follower_id   INT UNSIGNED NOT NULL,
  following_id  INT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_follow (follower_id, following_id),
  KEY idx_follow_following (following_id),
  CONSTRAINT fk_follow_follower FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_follow_following FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
