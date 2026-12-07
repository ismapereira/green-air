-- ============================================================
-- Green Air v5.0 — Migration Aditiva e Idempotente
-- Adiciona:
--   1) Soft-delete em trees (deleted_at, deleted_by + índice)
--   2) Histórico fitossanitário de árvores (tree_history)
--   3) Trilha de auditoria administrativa (audit_logs)
-- Totalmente segura para o banco green_air existente (zero perda de dados)
-- ============================================================

-- Selecione o banco de destino antes de importar (ex.: green_air local ou if0_xxx na InfinityFree)
-- Todas as checagens utilizam DATABASE() para máxima portabilidade entre ambientes

-- 1. Coluna trees.deleted_at (idempotente)
SET @col_deleted_at := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'trees'
      AND column_name = 'deleted_at'
);
SET @sql_deleted_at := IF(
    @col_deleted_at = 0,
    'ALTER TABLE trees ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at',
    'SELECT "trees.deleted_at already exists" AS status'
);
PREPARE stmt FROM @sql_deleted_at;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Coluna trees.deleted_by (idempotente)
SET @col_deleted_by := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'trees'
      AND column_name = 'deleted_by'
);
SET @sql_deleted_by := IF(
    @col_deleted_by = 0,
    'ALTER TABLE trees ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at',
    'SELECT "trees.deleted_by already exists" AS status'
);
PREPARE stmt FROM @sql_deleted_by;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Índice trees.idx_trees_deleted_at (idempotente)
SET @idx_deleted := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'trees'
      AND index_name = 'idx_trees_deleted_at'
);
SET @sql_idx_deleted := IF(
    @idx_deleted = 0,
    'CREATE INDEX idx_trees_deleted_at ON trees (deleted_at)',
    'SELECT "idx_trees_deleted_at already exists" AS status'
);
PREPARE stmt FROM @sql_idx_deleted;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4. Tabela de Histórico Fitossanitário e Fotos Comparativas
CREATE TABLE IF NOT EXISTS tree_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tree_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    event_type VARCHAR(40) NOT NULL DEFAULT 'updated',
    previous_status_id INT UNSIGNED NULL,
    new_status_id INT UNSIGNED NULL,
    notes TEXT NULL,
    photo VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tree_history_tree (tree_id, created_at),
    INDEX idx_tree_history_event (event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabela de Trilha de Auditoria Administrativa e Operacional
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT UNSIGNED NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_entity (entity_type, entity_id),
    INDEX idx_audit_action (action),
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
