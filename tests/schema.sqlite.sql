-- Equivalente SQLite de database/schema.sql, solo para los tests.
CREATE TABLE email_suppressions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email_hash CHAR(64) NOT NULL,
  brand VARCHAR(32) NOT NULL DEFAULT 'all',
  reason TEXT NOT NULL CHECK (reason IN ('link','one_click','mailbox','manual','spam_complaint','hard_bounce')),
  source_campaign VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (email_hash, brand)
);
CREATE TABLE suppression_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  channel TEXT NOT NULL CHECK (channel IN ('link','one_click','mailbox','manual','api')),
  event_key CHAR(64) NULL UNIQUE,
  event_type VARCHAR(40) NOT NULL,
  email_hash CHAR(64) NULL,
  brand VARCHAR(32) NULL,
  reason VARCHAR(32) NULL,
  source_campaign VARCHAR(100) NULL,
  result TEXT NOT NULL CHECK (result IN ('added','duplicate','ignored','invalid','error')),
  detail VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE cron_runs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  job VARCHAR(40) NOT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  status TEXT NOT NULL DEFAULT 'running',
  processed INTEGER NOT NULL DEFAULT 0,
  errors INTEGER NOT NULL DEFAULT 0,
  message VARCHAR(500) NULL
);
CREATE TABLE rate_limits (
  bucket CHAR(64) NOT NULL,
  window_start INTEGER NOT NULL,
  hits INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, window_start)
);
CREATE TABLE admin_users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  totp_secret VARCHAR(255) NULL,
  totp_enabled INTEGER NOT NULL DEFAULT 0,
  totp_last_step INTEGER NULL,
  failed_attempts INTEGER NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  password_changed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE admin_audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_user_id INTEGER NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NULL,
  ip_hash CHAR(64) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
