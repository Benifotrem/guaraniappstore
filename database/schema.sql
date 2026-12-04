-- ==========================================================================
-- GUARANI APP STORE · Esquema de base de datos (MySQL 5.7+/MariaDB 10.3+)
-- ==========================================================================
-- Todas las fechas se guardan en UTC (la conexión fija time_zone = '+00:00').
-- Ninguna tabla guarda emails en claro de la lista de exclusión.
-- Instalación nueva:  php database/migrate.php   (aplica este archivo)
-- ==========================================================================

SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- Lista de exclusión común a todas las marcas y sociedades del grupo.
-- email_hash = HMAC-SHA256(email normalizado, pepper de config.php), en hex.
-- brand      = marca de origen de la baja ('all' si no se conoce).
-- En modo 'global' cualquier fila excluye de todas las marcas; en modo
-- 'per_brand' excluye de su marca, y las filas 'all', spam_complaint y
-- hard_bounce excluyen siempre de todas. El modo se aplica al consultar,
-- así que cambiarlo no requiere tocar los datos.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_suppressions` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email_hash`      CHAR(64)        NOT NULL,
  `brand`           VARCHAR(32)     NOT NULL DEFAULT 'all',
  `reason`          ENUM('link','one_click','mailbox','brevo_unsubscribe','spam_complaint','hard_bounce','manual') NOT NULL,
  `source_campaign` VARCHAR(100)    NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hash_brand` (`email_hash`, `brand`),
  KEY `idx_created` (`created_at`),
  KEY `idx_brand_created` (`brand`, `created_at`),
  KEY `idx_reason_created` (`reason`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Registro de eventos de baja (enlace, un clic, webhook, buzón, manual, API).
-- event_key garantiza la idempotencia (p. ej. hash del id del evento de
-- Brevo o del Message-ID del correo). Sin emails en claro.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suppression_events` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `channel`         ENUM('link','one_click','webhook','mailbox','manual','api') NOT NULL,
  `event_key`       CHAR(64)        NULL,
  `event_type`      VARCHAR(40)     NOT NULL,
  `email_hash`      CHAR(64)        NULL,
  `brand`           VARCHAR(32)     NULL,
  `reason`          VARCHAR(32)     NULL,
  `source_campaign` VARCHAR(100)    NULL,
  `result`          ENUM('added','duplicate','ignored','invalid','error') NOT NULL,
  `detail`          VARCHAR(255)    NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_event_key` (`event_key`),
  KEY `idx_created` (`created_at`),
  KEY `idx_channel_created` (`channel`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Ejecuciones de tareas programadas (cron IMAP, limpieza).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cron_runs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job`         VARCHAR(40)     NOT NULL,
  `started_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finished_at` DATETIME        NULL,
  `status`      ENUM('running','ok','error') NOT NULL DEFAULT 'running',
  `processed`   INT UNSIGNED    NOT NULL DEFAULT 0,
  `errors`      INT UNSIGNED    NOT NULL DEFAULT 0,
  `message`     VARCHAR(500)    NULL,
  PRIMARY KEY (`id`),
  KEY `idx_job_started` (`job`, `started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Límite de peticiones (ventana fija). bucket = HMAC(ámbito|sujeto).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `bucket`       CHAR(64)     NOT NULL,
  `window_start` INT UNSIGNED NOT NULL,
  `hits`         INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`bucket`, `window_start`),
  KEY `idx_window` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;

-- --------------------------------------------------------------------------
-- Usuarios del panel de administración.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`            VARCHAR(50)  NOT NULL,
  `email`               VARCHAR(190) NULL,
  `password_hash`       VARCHAR(255) NOT NULL,
  `totp_secret`         VARCHAR(64)  NULL,
  `totp_enabled`        TINYINT(1)   NOT NULL DEFAULT 0,
  `totp_last_step`      BIGINT       NULL,
  `failed_attempts`     INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until`        DATETIME     NULL,
  `last_login_at`       DATETIME     NULL,
  `password_changed_at` DATETIME     NULL,
  `created_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Auditoría del panel (accesos, exclusiones manuales, exportaciones).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_audit_log` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` INT UNSIGNED    NULL,
  `action`        VARCHAR(60)     NOT NULL,
  `detail`        VARCHAR(255)    NULL,
  `ip_hash`       CHAR(64)        NULL,
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_user_created` (`admin_user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
