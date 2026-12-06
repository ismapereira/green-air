<?php
namespace GreenAir\Models;

/**
 * Model de Badges (Conquistas)
 * Gerencia badges do sistema e badges desbloqueados por usuário
 * 
 * @package GreenAir\Models
 */
class Badge extends Model
{
    protected string $table = 'badges';

    /**
     * Retorna todas as badges ordenadas por critério
     */
    public function allSorted(): array
    {
        return $this->fetchAll(
            "SELECT * FROM badges ORDER BY criteria_type, criteria_value ASC"
        );
    }

    /**
     * Retorna badges de um usuário (desbloqueadas)
     * 
     * @param int $userId ID do usuário
     * @return array Lista de badges com data de desbloqueio
     */
    public function getUserBadges(int $userId): array
    {
        return $this->fetchAll(
            "SELECT b.*, ub.unlocked_at
             FROM badges b
             JOIN user_badges ub ON ub.badge_id = b.id
             WHERE ub.user_id = :user_id
             ORDER BY ub.unlocked_at DESC",
            ['user_id' => $userId]
        );
    }

    /**
     * Retorna todas as badges com status de desbloqueio do usuário
     * 
     * @param int $userId ID do usuário
     * @return array Cada badge com campo 'unlocked_at' (null se não desbloqueada)
     */
    public function allWithUserStatus(int $userId): array
    {
        return $this->fetchAll(
            "SELECT b.*, ub.unlocked_at
             FROM badges b
             LEFT JOIN user_badges ub ON ub.badge_id = b.id AND ub.user_id = :user_id
             ORDER BY b.criteria_type, b.criteria_value ASC",
            ['user_id' => $userId]
        );
    }

    /**
     * Verifica se um usuário já possui uma badge
     */
    public function hasUserBadge(int $userId, int $badgeId): bool
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM user_badges WHERE user_id = :uid AND badge_id = :bid",
            ['uid' => $userId, 'bid' => $badgeId]
        );
        return (int) ($result['total'] ?? 0) > 0;
    }

    /**
     * Concede uma badge ao usuário
     * 
     * @param int $userId ID do usuário
     * @param int $badgeId ID da badge
     * @return bool Sucesso
     */
    public function award(int $userId, int $badgeId): bool
    {
        return $this->execute(
            "INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (:uid, :bid)",
            ['uid' => $userId, 'bid' => $badgeId]
        );
    }

    /**
     * Conta badges desbloqueadas de um usuário
     */
    public function countUserBadges(int $userId): int
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM user_badges WHERE user_id = :uid",
            ['uid' => $userId]
        );
        return (int) ($result['total'] ?? 0);
    }
}
