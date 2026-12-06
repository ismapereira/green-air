<?php
namespace GreenAir\Services;

use GreenAir\Models\Badge;
use GreenAir\Models\Notification;
use GreenAir\Models\User;
use GreenAir\Models\CommunitySuggestion;
use GreenAir\Models\TreeSuggestion;
use Database;

/**
 * BadgeService — Verificação e desbloqueio automático de todas as conquistas
 * Suporta integralmente os critérios presentes tanto em seeds.sql quanto em badges.sql
 *
 * @package GreenAir\Services
 */
class BadgeService
{
    private Badge $badgeModel;
    private Notification $notifModel;

    public function __construct()
    {
        $this->badgeModel = new Badge();
        $this->notifModel = new Notification();
    }

    /**
     * Verifica e concede todas as badges elegíveis para o usuário
     *
     * @param int $userId ID do usuário
     * @return array Lista de badges recém-desbloqueadas
     */
    public function checkAndAward(int $userId): array
    {
        $userModel = new User();
        $user = $userModel->findById($userId);
        if (!$user) {
            return [];
        }

        $metrics = $this->collectUserMetrics($userId, $user);
        $allBadges = $this->badgeModel->allSorted();
        $newlyUnlocked = [];

        foreach ($allBadges as $badge) {
            if ($this->badgeModel->hasUserBadge($userId, (int) $badge['id'])) {
                continue;
            }

            $value = $metrics[$badge['criteria_type']] ?? 0;
            if ($value >= (int) $badge['criteria_value']) {
                $this->badgeModel->award($userId, (int) $badge['id']);

                $this->notifModel->create(
                    $userId,
                    'badge',
                    'Nova conquista desbloqueada',
                    "Você desbloqueou a conquista \"{$badge['name']}\" — {$badge['description']}.",
                    'badges'
                );

                $newlyUnlocked[] = $badge;
            }
        }

        return $newlyUnlocked;
    }

    /**
     * Retorna todas as badges enriquecidas com o progresso atual do usuário
     * Ideal para renderizar barras de progresso na página /badges
     */
    public function getBadgesWithProgress(int $userId): array
    {
        $userModel = new User();
        $user = $userModel->findById($userId);
        $metrics = $user ? $this->collectUserMetrics($userId, $user) : [];
        $badges = $this->badgeModel->allWithUserStatus($userId);

        foreach ($badges as &$badge) {
            $target = max(1, (int) ($badge['criteria_value'] ?? 1));
            $current = (int) ($metrics[$badge['criteria_type']] ?? 0);
            $badge['current_value'] = min($current, $target);
            $badge['progress_percent'] = !empty($badge['unlocked_at'])
                ? 100
                : (int) min(100, round(($current / $target) * 100));
        }

        return $badges;
    }

    /**
     * Coleta todas as métricas usadas pelos critérios de conquistas
     */
    private function collectUserMetrics(int $userId, array $user): array
    {
        $db = Database::getConnection();
        $userModel = new User();

        $treesCount = $userModel->countTrees($userId);
        $points = (int) ($user['points'] ?? 0);
        $communitySuggestions = (new CommunitySuggestion())->countUserSuggestions($userId);
        $treeSuggestions = (new TreeSuggestion())->countUserSuggestions($userId);

        // Sugestões da comunidade aceitas/implementadas
        $stmtAcc = $db->prepare(
            "SELECT COUNT(*) FROM community_suggestions
             WHERE user_id = :uid AND status IN ('accepted', 'implemented')"
        );
        $stmtAcc->execute(['uid' => $userId]);
        $acceptedSuggestions = (int) $stmtAcc->fetchColumn();

        // Espécies distintas catalogadas pelo usuário
        $stmtSp = $db->prepare(
            "SELECT COUNT(DISTINCT species_id) FROM trees WHERE user_id = :uid"
        );
        $stmtSp->execute(['uid' => $userId]);
        $distinctSpecies = (int) $stmtSp->fetchColumn();

        // Sequência de dias consecutivos com contribuição (streak)
        $streakDays = $this->calculateStreakDays($userId);

        return [
            'trees_count'                 => $treesCount,
            'points'                      => $points,
            'suggestions_count'           => $communitySuggestions,
            'community_suggestions_count' => $communitySuggestions,
            'accepted_suggestions_count'  => $acceptedSuggestions,
            'distinct_species_count'      => $distinctSpecies,
            'tree_suggestions_count'      => $treeSuggestions,
            'streak_days'                 => $streakDays,
        ];
    }

    /**
     * Calcula a maior sequência recente de dias consecutivos com contribuições
     */
    private function calculateStreakDays(int $userId): int
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT DISTINCT DATE(created_at) AS d
             FROM contributions_log
             WHERE user_id = :uid
             ORDER BY d DESC
             LIMIT 30"
        );
        $stmt->execute(['uid' => $userId]);
        $dates = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        if (empty($dates)) {
            return 0;
        }

        $streak = 1;
        for ($i = 0; $i < count($dates) - 1; $i++) {
            $curr = new \DateTimeImmutable($dates[$i]);
            $prev = new \DateTimeImmutable($dates[$i + 1]);
            $diff = (int) $curr->diff($prev)->days;
            if ($diff === 1) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }
}
