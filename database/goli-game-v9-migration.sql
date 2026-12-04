-- GOLI GAME v9 migration for MariaDB 10.4+ / MySQL 8+
-- Make a database backup before running this file.

-- Store settings (the table already exists in the v8 database).
INSERT INTO settings (setting_key, setting_value) VALUES
('store_name', 'GOLI GAME'),
('store_tagline', 'فروشگاه تخصصی دنیای گیمینگ'),
('support_phone', ''),
('support_email', ''),
('store_address', ''),
('payment_card_number', '6219861884572339'),
('payment_card_holder', 'سوسن کامرانی'),
('payment_instructions', 'پس از واریز، تصویر رسید را در صفحه سفارش بارگذاری کنید. سفارش پس از بررسی مدیر تأیید می‌شود.'),
('shipping_fee', '0'),
('free_shipping_threshold', '0'),
('maintenance_mode', '0')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Customer account fields. Existing customer rows are preserved.
ALTER TABLE users
  ADD COLUMN password_hash VARCHAR(255) NULL,
  ADD COLUMN security_question_1 VARCHAR(180) NULL,
  ADD COLUMN security_answer_1_hash VARCHAR(255) NULL,
  ADD COLUMN security_question_2 VARCHAR(180) NULL,
  ADD COLUMN security_answer_2_hash VARCHAR(255) NULL,
  ADD COLUMN account_status VARCHAR(30) NOT NULL DEFAULT 'active';

-- Payment receipt review data. Receipt paths must be generated server-side,
-- not taken from a user-supplied filename.
ALTER TABLE orders
  ADD COLUMN payment_method VARCHAR(40) NOT NULL DEFAULT 'manual_card',
  ADD COLUMN receipt_path VARCHAR(255) NULL,
  ADD COLUMN payment_submitted_at DATETIME NULL,
  ADD COLUMN payment_reviewed_at DATETIME NULL,
  ADD COLUMN payment_reviewed_by INT NULL,
  ADD COLUMN admin_note TEXT NULL;

CREATE TABLE IF NOT EXISTS password_recovery_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  phone VARCHAR(30) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  verification_note VARCHAR(500) NULL,
  recovery_code_hash VARCHAR(255) NULL,
  code_expires_at DATETIME NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  issued_by INT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_recovery_user (user_id),
  KEY idx_recovery_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id BIGINT NULL,
  details TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_admin_log_admin (admin_id),
  KEY idx_admin_log_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
