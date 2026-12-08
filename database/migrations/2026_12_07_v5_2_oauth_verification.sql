-- ============================================================
-- Green Air v5.2 — Migration Aditiva e Idempotente
-- Adiciona:
--   1) users.google_id (Login Social Google OAuth 2.0 + índice único)
--   2) users.email_verified_at (Verificação de E-mail + backfill de contas legadas)
--   3) Tabela email_verifications (tokens SHA-256 com validade de 24h)
-- Portável para XAMPP local e phpMyAdmin InfinityFree (usa DATABASE())
-- ============================================================

-- 1. Coluna users.google_id
SET @col_google_id := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'google_id'
);
SET @sql_google_id := IF(
    @col_google_id = 0,
    'ALTER TABLE users ADD COLUMN google_id VARCHAR(64) NULL DEFAULT NULL AFTER email',
    'SELECT "users.google_id already exists" AS status'
);
PREPARE stmt FROM @sql_google_id;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Índice único uk_users_google_id
SET @idx_google_id := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'users' AND index_name = 'uk_users_google_id'
);
SET @sql_idx_google := IF(
    @idx_google_id = 0,
    'CREATE UNIQUE INDEX uk_users_google_id ON users (google_id)',
    'SELECT "uk_users_google_id already exists" AS status'
);
PREPARE stmt FROM @sql_idx_google;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Coluna users.email_verified_at (com backfill de contas existentes)
SET @col_verified := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'email_verified_at'
);
SET @sql_verified := IF(
    @col_verified = 0,
    'ALTER TABLE users ADD COLUMN email_verified_at TIMESTAMP NULL DEFAULT NULL AFTER google_id',
    'SELECT "users.email_verified_at already exists" AS status'
);
PREPARE stmt FROM @sql_verified;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Marca contas pré-existentes (antes da v5.2) como verificadas para não travar usuários legados
UPDATE users SET email_verified_at = COALESCE(created_at, NOW())
WHERE @col_verified = 0 AND email_verified_at IS NULL;

-- 4. Tabela email_verifications (tokens hasheados em SHA-256)
CREATE TABLE IF NOT EXISTS email_verifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_verif_user (user_id),
    INDEX idx_email_verif_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
