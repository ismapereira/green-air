-- ============================================================
-- Green Air v4.1 — Migration Aditiva: Índice Geográfico Composto
-- Acelera consultas por Viewport Bounding Box (?bounds=s,w,n,e)
-- Segura e idempotente para o banco green_air existente
-- ============================================================

USE green_air;

-- Cria o índice composto (latitude, longitude) caso ainda não exista
SET @idx_exists := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'trees'
      AND index_name = 'idx_trees_lat_lng'
);

SET @ddl := IF(
    @idx_exists = 0,
    'CREATE INDEX idx_trees_lat_lng ON trees (latitude, longitude)',
    'SELECT "Index idx_trees_lat_lng already exists" AS status'
);

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
