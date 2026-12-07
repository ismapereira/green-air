<?php
/**
 * Runner Idempotente de Migrations — Green Air v5.0
 * Executa todas as alterações aditivas no banco green_air de forma segura (PHP CLI)
 * Uso: php database/migrate.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';

echo "Green Air — Executor de Migrations Aditivas\n";
echo str_repeat('-', 48) . "\n";

try {
    $db = Database::getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, "[ERRO] Falha ao conectar ao banco MySQL: " . $e->getMessage() . "\n");
    exit(1);
}

/**
 * Verifica se uma coluna existe em uma tabela do banco atual
 */
function columnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c"
    );
    $stmt->execute(['t' => $table, 'c' => $column]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Verifica se um índice existe em uma tabela do banco atual
 */
function indexExists(PDO $db, string $table, string $index): bool
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema = DATABASE() AND table_name = :t AND index_name = :i"
    );
    $stmt->execute(['t' => $table, 'i' => $index]);
    return (int) $stmt->fetchColumn() > 0;
}

$steps = [
    'idx_trees_lat_lng' => function (PDO $db): string {
        if (indexExists($db, 'trees', 'idx_trees_lat_lng')) {
            return 'já existe';
        }
        $db->exec('CREATE INDEX idx_trees_lat_lng ON trees (latitude, longitude)');
        return 'criado';
    },
    'trees.deleted_at' => function (PDO $db): string {
        if (columnExists($db, 'trees', 'deleted_at')) {
            return 'já existe';
        }
        $db->exec('ALTER TABLE trees ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL');
        return 'adicionada';
    },
    'trees.deleted_by' => function (PDO $db): string {
        if (columnExists($db, 'trees', 'deleted_by')) {
            return 'já existe';
        }
        $db->exec('ALTER TABLE trees ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL');
        return 'adicionada';
    },
    'idx_trees_deleted_at' => function (PDO $db): string {
        if (indexExists($db, 'trees', 'idx_trees_deleted_at')) {
            return 'já existe';
        }
        $db->exec('CREATE INDEX idx_trees_deleted_at ON trees (deleted_at)');
        return 'criado';
    },
    'table tree_history' => function (PDO $db): string {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS tree_history (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        return 'ok';
    },
    'table audit_logs' => function (PDO $db): string {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS audit_logs (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        return 'ok';
    },
];

foreach ($steps as $label => $fn) {
    try {
        $status = $fn($db);
        echo "  [OK] {$label}: {$status}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "  [ERRO] {$label}: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo str_repeat('-', 48) . "\n";
echo "Migrations concluídas com sucesso!\n";
