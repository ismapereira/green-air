<?php
namespace GreenAir\Services;

use Database;
use PDO;

/**
 * MigrationService — Engine centralizada e idempotente de migrations aditivas
 * Reutilizada pelo runner CLI (database/migrate.php) e pelo painel /admin/sistema (sem SSH)
 *
 * @package GreenAir\Services
 */
class MigrationService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Inspeciona o estado atual de todas as estruturas aditivas do banco
     *
     * @return array<string, array{label: string, applied: bool}>
     */
    public function getStatus(): array
    {
        return [
            'idx_trees_lat_lng' => [
                'label'   => 'Índice geográfico trees(latitude, longitude)',
                'applied' => $this->indexExists('trees', 'idx_trees_lat_lng'),
            ],
            'trees_deleted_at' => [
                'label'   => 'Soft-delete em trees (deleted_at + deleted_by)',
                'applied' => $this->columnExists('trees', 'deleted_at') && $this->columnExists('trees', 'deleted_by'),
            ],
            'idx_trees_deleted_at' => [
                'label'   => 'Índice trees(deleted_at)',
                'applied' => $this->indexExists('trees', 'idx_trees_deleted_at'),
            ],
            'tree_history' => [
                'label'   => 'Tabela tree_history (Prontuário Fitossanitário)',
                'applied' => $this->tableExists('tree_history'),
            ],
            'audit_logs' => [
                'label'   => 'Tabela audit_logs (Trilha de Auditoria)',
                'applied' => $this->tableExists('audit_logs'),
            ],
            'tree_followers' => [
                'label'   => 'Tabela tree_followers (Apadrinhar / Acompanhar Árvore)',
                'applied' => $this->tableExists('tree_followers'),
            ],
            'users_google_oauth' => [
                'label'   => 'Coluna users.google_id (Login Social Google OAuth 2.0)',
                'applied' => $this->columnExists('users', 'google_id'),
            ],
            'users_email_verified' => [
                'label'   => 'Coluna users.email_verified_at + tabela email_verifications',
                'applied' => $this->columnExists('users', 'email_verified_at') && $this->tableExists('email_verifications'),
            ],
            'idx_community_cat_status' => [
                'label'   => 'Índice composto community_suggestions(category, status)',
                'applied' => $this->indexExists('community_suggestions', 'idx_community_cat_status'),
            ],
        ];
    }

    /**
     * Executa todas as migrations pendentes de forma 100% segura e idempotente
     *
     * @return array<string, string> Mapa [chave => resultado]
     */
    public function runAll(): array
    {
        $results = [];

        $results['idx_trees_lat_lng'] = $this->indexExists('trees', 'idx_trees_lat_lng')
            ? 'já existe'
            : $this->execStep('CREATE INDEX idx_trees_lat_lng ON trees (latitude, longitude)', 'criado');

        $results['trees.deleted_at'] = $this->columnExists('trees', 'deleted_at')
            ? 'já existe'
            : $this->execStep('ALTER TABLE trees ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL', 'adicionada');

        $results['trees.deleted_by'] = $this->columnExists('trees', 'deleted_by')
            ? 'já existe'
            : $this->execStep('ALTER TABLE trees ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL', 'adicionada');

        $results['idx_trees_deleted_at'] = $this->indexExists('trees', 'idx_trees_deleted_at')
            ? 'já existe'
            : $this->execStep('CREATE INDEX idx_trees_deleted_at ON trees (deleted_at)', 'criado');

        $results['table tree_history'] = $this->execStep(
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'ok'
        );

        $results['table audit_logs'] = $this->execStep(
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'ok'
        );

        $results['table tree_followers'] = $this->execStep(
            "CREATE TABLE IF NOT EXISTS tree_followers (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                tree_id INT UNSIGNED NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uk_follower_tree (user_id, tree_id),
                INDEX idx_tree_followers_tree (tree_id),
                INDEX idx_tree_followers_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'ok'
        );

        $results['users.google_id'] = $this->columnExists('users', 'google_id')
            ? 'já existe'
            : $this->execStep('ALTER TABLE users ADD COLUMN google_id VARCHAR(64) NULL DEFAULT NULL AFTER email', 'adicionada');

        $results['uk_users_google_id'] = $this->indexExists('users', 'uk_users_google_id')
            ? 'já existe'
            : $this->execStep('CREATE UNIQUE INDEX uk_users_google_id ON users (google_id)', 'criado');

        if ($this->columnExists('users', 'email_verified_at')) {
            $results['users.email_verified_at'] = 'já existe';
        } else {
            $this->db->exec('ALTER TABLE users ADD COLUMN email_verified_at TIMESTAMP NULL DEFAULT NULL AFTER google_id');
            // Backfill de contas pré-existentes para manter acesso imediato após o upgrade
            $this->db->exec('UPDATE users SET email_verified_at = COALESCE(created_at, NOW()) WHERE email_verified_at IS NULL');
            $results['users.email_verified_at'] = 'adicionada (contas legadas verificadas)';
        }

        $results['table email_verifications'] = $this->execStep(
            "CREATE TABLE IF NOT EXISTS email_verifications (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                token_hash VARCHAR(64) NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_email_verif_user (user_id),
                INDEX idx_email_verif_token (token_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'ok'
        );

        $results['idx_community_cat_status'] = $this->indexExists('community_suggestions', 'idx_community_cat_status')
            ? 'já existe'
            : $this->execStep('CREATE INDEX idx_community_cat_status ON community_suggestions (category, status)', 'criado');

        return $results;
    }

    private function execStep(string $sql, string $okLabel): string
    {
        $this->db->exec($sql);
        return $okLabel;
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = :t"
        );
        $stmt->execute(['t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c"
        );
        $stmt->execute(['t' => $table, 'c' => $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = :t AND index_name = :i"
        );
        $stmt->execute(['t' => $table, 'i' => $index]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
