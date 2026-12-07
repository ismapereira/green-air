<?php
namespace GreenAir\Models;

use PDO;

/**
 * TreeFollower — Sistema de Acompanhar / Apadrinhar Árvores (tabela tree_followers)
 * Permite que cidadãos acompanhem espécimes específicos e recebam notificações automáticas
 * quando houver mudança fitossanitária, foto comparativa ou atualização aprovada
 *
 * @package GreenAir\Models
 */
class TreeFollower extends Model
{
    protected string $table = 'tree_followers';
    protected array $fillable = ['user_id', 'tree_id'];

    private static ?bool $tableAvailable = null;

    /**
     * Verifica (com cache por requisição) se a tabela tree_followers já foi migrada
     */
    public function isAvailable(): bool
    {
        if (self::$tableAvailable !== null) {
            return self::$tableAvailable;
        }
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'tree_followers'");
            self::$tableAvailable = (bool) $stmt->fetchColumn();
        } catch (\Throwable) {
            self::$tableAvailable = false;
        }
        return self::$tableAvailable;
    }

    /**
     * Verifica se o usuário já acompanha determinada árvore
     */
    public function isFollowing(int $userId, int $treeId): bool
    {
        if (!$this->isAvailable() || $userId <= 0 || $treeId <= 0) {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT id FROM tree_followers WHERE user_id = :u AND tree_id = :t LIMIT 1",
            ['u' => $userId, 't' => $treeId]
        );
        return $row !== null;
    }

    /**
     * Conta quantos guardiões acompanham uma árvore
     */
    public function countForTree(int $treeId): int
    {
        if (!$this->isAvailable() || $treeId <= 0) {
            return 0;
        }
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM tree_followers WHERE tree_id = :t",
            ['t' => $treeId]
        );
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Alterna (seguir / deixar de seguir) de forma segura e retorna o novo estado + contador
     *
     * @return array{following: bool, count: int}
     */
    public function toggle(int $userId, int $treeId): array
    {
        if (!$this->isAvailable()) {
            return ['following' => false, 'count' => 0];
        }

        if ($this->isFollowing($userId, $treeId)) {
            $this->execute(
                "DELETE FROM tree_followers WHERE user_id = :u AND tree_id = :t",
                ['u' => $userId, 't' => $treeId]
            );
            $following = false;
        } else {
            $this->execute(
                "INSERT IGNORE INTO tree_followers (user_id, tree_id) VALUES (:u, :t)",
                ['u' => $userId, 't' => $treeId]
            );
            $following = true;
        }

        return [
            'following' => $following,
            'count'     => $this->countForTree($treeId),
        ];
    }

    /**
     * Lista árvores acompanhadas/apadrinhadas por um usuário
     */
    public function getFollowedTreesByUser(int $userId, int $limit = 12): array
    {
        if (!$this->isAvailable() || $userId <= 0) {
            return [];
        }

        $active = (new Tree())->activeClause('t');
        $sql = "SELECT t.id, t.photo, t.address, t.size, t.created_at,
                       ts.name AS species_name, ts.scientific_name,
                       tst.name AS status_name,
                       tf.created_at AS followed_at
                FROM tree_followers tf
                JOIN trees t ON tf.tree_id = t.id
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                WHERE tf.user_id = :u AND {$active}
                ORDER BY tf.created_at DESC
                LIMIT :lim";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('u', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Notifica todos os guardiões que acompanham a árvore sobre um novo evento
     */
    public function notifyFollowers(
        int $treeId,
        string $title,
        string $message,
        ?int $excludeUserId = null
    ): int {
        if (!$this->isAvailable() || $treeId <= 0) {
            return 0;
        }

        $rows = $this->fetchAll(
            "SELECT user_id FROM tree_followers WHERE tree_id = :t",
            ['t' => $treeId]
        );
        if (empty($rows)) {
            return 0;
        }

        $notifModel = new Notification();
        $sent = 0;

        foreach ($rows as $r) {
            $uid = (int) $r['user_id'];
            if ($excludeUserId !== null && $uid === $excludeUserId) {
                continue;
            }
            $notifModel->create($uid, 'tree_follow', $title, $message, 'arvore/' . $treeId);
            $sent++;
        }

        return $sent;
    }
}
