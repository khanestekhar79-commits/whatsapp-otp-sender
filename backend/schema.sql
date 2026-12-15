CREATE TABLE otp_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(20) NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  otp_ciphertext TEXT NOT NULL,
  status ENUM('pending','sent','verified','expired','cancelled') NOT NULL DEFAULT 'pending',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  verified_at DATETIME NULL,
  request_ip VARCHAR(45) NULL,
  INDEX idx_phone_created (phone, created_at),
  INDEX idx_status_created (status, created_at),
  INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
