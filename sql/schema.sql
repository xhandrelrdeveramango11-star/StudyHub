-- StudyHub database schema (v3)
-- Works on MySQL 5.7+ / MariaDB 10.x (XAMPP and InfinityFree).
-- HOW TO USE: create an empty database in phpMyAdmin, SELECT it, then Import this file.
-- (No CREATE DATABASE here because InfinityFree does not allow it.)

-- 1. USERS (students, teachers, admins) -------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  public_id             VARCHAR(12) NULL DEFAULT NULL,         -- permanent StudyHub ID, e.g. SH-7K3Q9X (members only)
  email                 VARCHAR(100) NOT NULL,                 -- must be name@gmail.com (checked in PHP)
  password_hash         VARCHAR(255) NOT NULL,                 -- password_hash() result, never plain text
  nickname              VARCHAR(30)  NOT NULL,                 -- public name shown on posts/comments
  nickname_changed_at   DATETIME NULL DEFAULT NULL,            -- used for the 30-day nickname rule
  real_name             VARCHAR(100) NOT NULL,
  real_name_visibility  ENUM('private','public') NOT NULL DEFAULT 'private',
  age                   TINYINT UNSIGNED NULL DEFAULT NULL,    -- required for members (PHP), NULL for admin
  age_visibility        ENUM('private','public') NOT NULL DEFAULT 'private',
  user_type             ENUM('student','teacher') NULL DEFAULT NULL,  -- NULL for admin
  is_college            TINYINT(1) NOT NULL DEFAULT 0,         -- 1 = college student (course is asked)
  course                VARCHAR(100) NULL DEFAULT NULL,        -- chosen course or the "Other" text
  profile_picture       VARCHAR(255) NULL DEFAULT NULL,        -- relative path, NULL = default avatar
  bio                   VARCHAR(300) NULL DEFAULT NULL,
  theme_preference      ENUM('light','dark') NOT NULL DEFAULT 'light',
  show_active_status    TINYINT(1) NOT NULL DEFAULT 1,         -- privacy: show "Active now" on profile
  followers_visibility  ENUM('public','private') NOT NULL DEFAULT 'public',   -- who can see my followers list
  following_visibility  ENUM('public','private') NOT NULL DEFAULT 'public',   -- who can see who I follow
  account_status        ENUM('active','deactivated') NOT NULL DEFAULT 'active',
  role                  ENUM('member','admin') NOT NULL DEFAULT 'member',
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at         DATETIME NULL DEFAULT NULL,
  last_active_at        DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_public_id (public_id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_nickname (nickname),
  KEY idx_users_status (account_status),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TERMS ACCEPTANCE ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS terms_acceptance (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  terms_version  VARCHAR(10) NOT NULL,
  accepted_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_terms_user (user_id),
  CONSTRAINT fk_terms_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. SUBJECT TAGS ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subject_tags (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(60) NOT NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subject_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. ROOMS (public or private discussion rooms) ----------------------------------
-- visibility is chosen at creation and does not change afterwards.
CREATE TABLE IF NOT EXISTS rooms (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_id     INT UNSIGNED NOT NULL,
  name         VARCHAR(80) NOT NULL,
  description  VARCHAR(300) NULL DEFAULT NULL,
  visibility   ENUM('public','private') NOT NULL DEFAULT 'public',
  status       ENUM('active','hidden','deleted') NOT NULL DEFAULT 'active',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rooms_owner (owner_id),
  KEY idx_rooms_visibility (visibility, status),
  CONSTRAINT fk_rooms_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. ROOM MEMBERS (the owner is also stored here as member_role = 'owner') ------
CREATE TABLE IF NOT EXISTS room_members (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id      INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  member_role  ENUM('owner','member') NOT NULL DEFAULT 'member',
  added_by     INT UNSIGNED NULL DEFAULT NULL,   -- owner who added them (NULL if they joined a public room)
  joined_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_room_user (room_id, user_id),
  KEY idx_members_user (user_id),
  CONSTRAINT fk_members_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  CONSTRAINT fk_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_members_added_by FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. POSTS (Feynman-style study posts; room_id NULL = general public feed) -------
CREATE TABLE IF NOT EXISTS posts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  room_id      INT UNSIGNED NULL DEFAULT NULL,
  subject_id   INT UNSIGNED NOT NULL,
  title        VARCHAR(150) NOT NULL,
  explanation  TEXT NOT NULL,                    -- "Explain It Simply"
  questions    TEXT NOT NULL,                    -- "What I Don't Understand"
  image_path   VARCHAR(255) NULL DEFAULT NULL,   -- one optional image (relative path)
  status       ENUM('published','hidden','deleted') NOT NULL DEFAULT 'published',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_posts_feed (room_id, status, created_at),
  KEY idx_posts_user (user_id),
  KEY idx_posts_subject (subject_id),
  CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_posts_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_posts_subject FOREIGN KEY (subject_id) REFERENCES subject_tags(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. COMMENTS -----------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  post_id     INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  body        TEXT NOT NULL,
  status      ENUM('visible','hidden','deleted') NOT NULL DEFAULT 'visible',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_comments_post (post_id, status, created_at),
  KEY idx_comments_user (user_id),
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. FAVORITES (UNIQUE key prevents duplicates) ---------------------------------------
CREATE TABLE IF NOT EXISTS favorites (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  post_id     INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_favorite (user_id, post_id),
  CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. READING HISTORY (one row per user+post; reopening only updates the time) -------------
CREATE TABLE IF NOT EXISTS reading_history (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NOT NULL,
  post_id         INT UNSIGNED NOT NULL,
  last_viewed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_history (user_id, post_id),
  KEY idx_history_time (user_id, last_viewed_at),
  CONSTRAINT fk_hist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. STUDY SESSIONS (duration stored in seconds) --------------------------------------------
CREATE TABLE IF NOT EXISTS study_sessions (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED NOT NULL,
  subject           VARCHAR(100) NOT NULL,
  study_date        DATE NOT NULL,                 -- date the session STARTED
  start_time        TIME NULL DEFAULT NULL,        -- NULL for manual entries
  end_time          TIME NULL DEFAULT NULL,
  duration_seconds  INT UNSIGNED NOT NULL,
  notes             VARCHAR(500) NULL DEFAULT NULL,
  source            ENUM('timer','manual') NOT NULL DEFAULT 'timer',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_study_user_date (user_id, study_date),
  CONSTRAINT fk_study_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. REPORTS ----------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reports (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reporter_id   INT UNSIGNED NOT NULL,
  content_type  ENUM('post','comment') NOT NULL,
  post_id       INT UNSIGNED NULL DEFAULT NULL,
  comment_id    INT UNSIGNED NULL DEFAULT NULL,
  reason        VARCHAR(60) NOT NULL,
  description   VARCHAR(500) NULL DEFAULT NULL,
  status        ENUM('pending','resolved','dismissed') NOT NULL DEFAULT 'pending',
  reviewed_by   INT UNSIGNED NULL DEFAULT NULL,
  reviewed_at   DATETIME NULL DEFAULT NULL,
  admin_note    VARCHAR(500) NULL DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reports_status (status, created_at),
  CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reports_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reports_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reports_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. WARNINGS (monthly count is calculated from created_at, never stored) ---------------------
CREATE TABLE IF NOT EXISTS warnings (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id               INT UNSIGNED NOT NULL,
  issued_by             INT UNSIGNED NOT NULL,
  violation_category    VARCHAR(60) NOT NULL,
  reason                TEXT NOT NULL,                -- required: admin cannot warn without a reason
  related_post_id       INT UNSIGNED NULL DEFAULT NULL,
  related_comment_id    INT UNSIGNED NULL DEFAULT NULL,
  related_report_id     INT UNSIGNED NULL DEFAULT NULL,
  is_final              TINYINT(1) NOT NULL DEFAULT 0,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_warnings_user_date (user_id, created_at),
  CONSTRAINT fk_warn_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_warn_admin FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_warn_post FOREIGN KEY (related_post_id) REFERENCES posts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_warn_comment FOREIGN KEY (related_comment_id) REFERENCES comments(id) ON DELETE RESTRICT,
  CONSTRAINT fk_warn_report FOREIGN KEY (related_report_id) REFERENCES reports(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. ACCOUNT DEACTIVATIONS ------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS account_deactivations (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id              INT UNSIGNED NOT NULL,
  deactivated_by       INT UNSIGNED NOT NULL,
  violation_category   VARCHAR(60) NOT NULL,
  reason               TEXT NOT NULL,
  warnings_in_month    INT UNSIGNED NOT NULL DEFAULT 0,   -- snapshot at the time of deactivation
  severe_override      TINYINT(1) NOT NULL DEFAULT 0,     -- 1 = deactivated without 3 warnings (needs justification in reason)
  deactivated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reactivated_at       DATETIME NULL DEFAULT NULL,
  reactivated_by       INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_deact_user (user_id),
  CONSTRAINT fk_deact_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_deact_admin FOREIGN KEY (deactivated_by) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_deact_react FOREIGN KEY (reactivated_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. APPEALS (UNIQUE deactivation_id = only one appeal per deactivation case) ---------------------
CREATE TABLE IF NOT EXISTS appeals (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  deactivation_id  INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  reason           VARCHAR(150) NOT NULL,
  statement        TEXT NOT NULL,
  status           ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  decided_by       INT UNSIGNED NULL DEFAULT NULL,
  decision_note    TEXT NULL DEFAULT NULL,
  submitted_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at       DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_appeal_per_case (deactivation_id),
  KEY idx_appeals_status (status, submitted_at),
  CONSTRAINT fk_appeal_deact FOREIGN KEY (deactivation_id) REFERENCES account_deactivations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_appeal_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_appeal_admin FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. NOTIFICATIONS ---------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  type        VARCHAR(40) NOT NULL,            -- warning, final_warning, deactivated, appeal_received, room_added ...
  message     VARCHAR(255) NOT NULL,
  link        VARCHAR(255) NULL DEFAULT NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. MODERATION LOGS ---------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS moderation_logs (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id        INT UNSIGNED NOT NULL,
  action          VARCHAR(50) NOT NULL,            -- issue_warning, deactivate, reactivate, hide_post ...
  target_user_id  INT UNSIGNED NULL DEFAULT NULL,
  target_type     VARCHAR(20) NULL DEFAULT NULL,   -- user, post, comment, room, appeal, report
  target_id       INT UNSIGNED NULL DEFAULT NULL,
  reason          TEXT NULL DEFAULT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_date (created_at),
  KEY idx_logs_target (target_user_id),
  CONSTRAINT fk_logs_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_logs_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. PROBLEM REPORTS (Settings > Report a Problem) -----------------------------------------------------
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

-- 18. FOLLOWS (who follows whom; the UNIQUE key prevents following twice) --------------------------------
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
