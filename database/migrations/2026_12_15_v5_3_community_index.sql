-- ============================================================
-- Green Air v5.3 — Migration Aditiva e Idempotente
-- Cria índice composto idx_community_cat_status em community_suggestions (category, status)
-- Acelera a filtragem de propostas pendentes de espécies (IA) na Central de Moderação
-- Portável para XAMPP local e phpMyAdmin InfinityFree (usa DATABASE())
-- ============================================================

SET @idx_comm_cat_status := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'community_suggestions'
      AND index_name = 'idx_community_cat_status'
);
SET @sql_comm_cat_status := IF(
    @idx_comm_cat_status = 0,
    'CREATE INDEX idx_community_cat_status ON community_suggestions (category, status)',
    'SELECT "idx_community_cat_status already exists" AS status'
);
PREPARE stmt FROM @sql_comm_cat_status;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
