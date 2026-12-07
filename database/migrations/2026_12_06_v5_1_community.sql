-- ============================================================
-- Green Air v5.1 — Migration Aditiva e Idempotente
-- Adiciona a tabela tree_followers (Acompanhar / Apadrinhar Árvore)
-- e garante o índice geográfico idx_trees_lat_lng
-- Portável para XAMPP local e phpMyAdmin InfinityFree (usa DATABASE())
-- ============================================================

CREATE TABLE IF NOT EXISTS tree_followers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    tree_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_follower_tree (user_id, tree_id),
    INDEX idx_tree_followers_tree (tree_id),
    INDEX idx_tree_followers_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @idx_geo_exists := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'trees'
      AND index_name = 'idx_trees_lat_lng'
);
SET @ddl_geo := IF(
    @idx_geo_exists = 0,
    'CREATE INDEX idx_trees_lat_lng ON trees (latitude, longitude)',
    'SELECT "idx_trees_lat_lng already exists" AS status'
);
PREPARE stmt FROM @ddl_geo;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
