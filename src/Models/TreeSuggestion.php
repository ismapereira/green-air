<?php
namespace GreenAir\Models;

use PDO;

/**
 * Model TreeSuggestion — Sugestões colaborativas de atualização de árvores existentes
 * Utiliza a tabela `tree_suggestions` já presente no schema green_air
 *
 * @package GreenAir\Models
 */
class TreeSuggestion extends Model
{
    protected string $table = 'tree_suggestions';

    /**
     * Cria uma sugestão de atualização vinculada a uma árvore
     */
    public function createSuggestion(int $userId, int $treeId, string $suggestion): int|false
    {
        $sql = "INSERT INTO tree_suggestions (user_id, tree_id, suggestion)
                VALUES (:uid, :tid, :suggestion)";
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'uid'        => $userId,
            'tid'        => $treeId,
            'suggestion' => $suggestion,
        ]);

        return $ok ? (int) $this->db->lastInsertId() : false;
    }

    /**
     * Retorna sugestões recentes de uma árvore específica (para exibição na ficha)
     */
    public function getForTree(int $treeId, int $limit = 10): array
    {
        $sql = "SELECT ts.*, u.name AS user_name, r.name AS reviewer_name
                FROM tree_suggestions ts
                JOIN users u ON ts.user_id = u.id
                LEFT JOIN users r ON ts.reviewed_by = r.id
                WHERE ts.tree_id = :tid
                ORDER BY ts.created_at DESC
                LIMIT :lim";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('tid', $treeId, PDO::PARAM_INT);
        $stmt->bindValue('lim', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Conta total de sugestões de atualização feitas por um usuário (para gamificação)
     */
    public function countUserSuggestions(int $userId): int
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM tree_suggestions WHERE user_id = :uid",
            ['uid' => $userId]
        );
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Conta total de sugestões de atualização pendentes para o painel admin
     */
    public function countPending(): int
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM tree_suggestions WHERE status = 'pending'"
        );
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Lista sugestões de atualização de árvores para moderação administrativa
     */
    public function listForAdmin(string $status = 'all', int $limit = 50): array
    {
        $where = '';
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where = 'WHERE ts.status = :status';
            $params['status'] = $status;
        }

        $sql = "SELECT ts.*, u.name AS user_name, u.email AS user_email,
                    r.name AS reviewer_name,
                    sp.name AS species_name, t.address AS tree_address
                FROM tree_suggestions ts
                JOIN users u ON ts.user_id = u.id
                JOIN trees t ON ts.tree_id = t.id
                JOIN tree_species sp ON t.species_id = sp.id
                LEFT JOIN users r ON ts.reviewed_by = r.id
                {$where}
                ORDER BY CASE ts.status WHEN 'pending' THEN 0 ELSE 1 END, ts.created_at DESC
                LIMIT :lim";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('lim', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Aprova ou rejeita uma sugestão de atualização de árvore
     */
    public function review(int $id, string $status, int $reviewerId): bool
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return false;
        }

        return $this->execute(
            "UPDATE tree_suggestions
             SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW()
             WHERE id = :id",
            [
                'status'   => $status,
                'reviewer' => $reviewerId,
                'id'       => $id,
            ]
        );
    }
}
