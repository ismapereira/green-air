<?php
namespace GreenAir\Models;

use PDO;

/**
 * Model de Sugestões da Comunidade
 * Sugestões gerais de melhorias, espécies, features
 * 
 * @package GreenAir\Models
 */
class CommunitySuggestion extends Model
{
    protected string $table = 'community_suggestions';

    /**
     * Retorna sugestões de um usuário
     */
    public function getUserSuggestions(int $userId, int $limit = 20): array
    {
        $sql = "SELECT * FROM community_suggestions 
                WHERE user_id = :uid 
                ORDER BY created_at DESC 
                LIMIT :lim";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Cria uma nova sugestão
     */
    public function createSuggestion(int $userId, string $category, string $title, string $description): int|false
    {
        $sql = "INSERT INTO community_suggestions (user_id, category, title, description)
                VALUES (:uid, :cat, :title, :desc)";
        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            'uid'   => $userId,
            'cat'   => $category,
            'title' => $title,
            'desc'  => $description,
        ]);
        return $success ? (int) $this->db->lastInsertId() : false;
    }

    /**
     * Conta sugestões de um usuário
     */
    public function countUserSuggestions(int $userId): int
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM community_suggestions WHERE user_id = :uid",
            ['uid' => $userId]
        );
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Retorna as últimas sugestões públicas (aceitas/implementadas)
     */
    public function getPublicSuggestions(int $limit = 10): array
    {
        $sql = "SELECT cs.*, u.name AS user_name
                FROM community_suggestions cs
                JOIN users u ON cs.user_id = u.id
                WHERE cs.status IN ('accepted', 'implemented')
                ORDER BY cs.created_at DESC
                LIMIT :lim";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
