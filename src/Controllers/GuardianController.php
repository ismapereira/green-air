<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\Badge;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeFollower;
use GreenAir\Models\User;
use Database;

/**
 * GuardianController — Perfil Público Compartilhável de Guardião (/guardiao/{id})
 * Exibe impacto ecológico individual, conquistas, árvores catalogadas e apadrinhadas
 * (Nunca expõe e-mail nem dados privados do usuário)
 *
 * @package GreenAir\Controllers
 */
class GuardianController extends Controller
{
    public function show(Request $request, string $id): void
    {
        $userId = (int) $id;
        $userModel = new User();
        $guardian = $userModel->findWithLevel($userId);

        if (!$guardian) {
            http_response_code(404);
            $this->view('errors.404', [
                'pageTitle' => 'Guardião não encontrado — Green Air',
            ]);
            return;
        }

        // Sanitiza payload público removendo campos privados (e-mail/senha)
        $publicProfile = [
            'id'         => (int) $guardian['id'],
            'name'       => (string) $guardian['name'],
            'photo'      => $guardian['photo'] ?? null,
            'points'     => (int) ($guardian['points'] ?? 0),
            'level_name' => (string) ($guardian['level_name'] ?? 'Bronze'),
            'role'       => (string) ($guardian['role'] ?? 'user'),
            'created_at' => (string) ($guardian['created_at'] ?? ''),
        ];

        $trees = $userModel->getUserTrees($userId, 24, 0);
        $totalTrees = $userModel->countTrees($userId);
        $badges = (new Badge())->getUserBadges($userId);
        $followedTrees = (new TreeFollower())->getFollowedTreesByUser($userId, 6);

        // Calcula impacto ecológico estimado das árvores catalogadas por este guardião
        $impact = $this->calculateGuardianImpact($userId);

        $metaDescription = "{$publicProfile['name']} ({$publicProfile['level_name']}) — {$totalTrees} árvore(s) catalogada(s) e {$impact['co2PerYearKg']} kg de CO₂/ano estimados no Green Air.";

        $this->view('guardian.show', [
            'pageTitle'       => $publicProfile['name'] . ' — Guardião Green Air',
            'metaDescription' => $metaDescription,
            'canonicalUrl'    => url('guardiao/' . $publicProfile['id']),
            'guardian'        => $publicProfile,
            'totalTrees'      => $totalTrees,
            'trees'           => $trees,
            'badges'          => $badges,
            'followedTrees'   => $followedTrees,
            'impact'          => $impact,
        ]);
    }

    /**
     * Calcula CO₂ anual, área de copa e diversidade de espécies do contribuidor
     */
    private function calculateGuardianImpact(int $userId): array
    {
        $db = Database::getConnection();
        $active = (new Tree())->activeClause('');

        $stmt = $db->prepare(
            "SELECT COALESCE(NULLIF(TRIM(size), ''), 'Não informado') AS size_label, COUNT(*) AS total
             FROM trees
             WHERE user_id = :u AND {$active}
             GROUP BY size_label"
        );
        $stmt->execute(['u' => $userId]);
        $rows = $stmt->fetchAll();

        $co2 = 0;
        $shade = 0;
        foreach ($rows as $r) {
            $count = (int) $r['total'];
            $label = mb_strtolower((string) $r['size_label']);
            if (str_contains($label, 'grande')) {
                $co2 += $count * 38;
                $shade += $count * 45;
            } elseif (str_contains($label, 'méd') || str_contains($label, 'med')) {
                $co2 += $count * 22;
                $shade += $count * 24;
            } elseif (str_contains($label, 'peq')) {
                $co2 += $count * 10;
                $shade += $count * 9;
            } else {
                $co2 += $count * 18;
                $shade += $count * 18;
            }
        }

        $spStmt = $db->prepare("SELECT COUNT(DISTINCT species_id) FROM trees WHERE user_id = :u AND {$active}");
        $spStmt->execute(['u' => $userId]);
        $distinctSpecies = (int) $spStmt->fetchColumn();

        return [
            'co2PerYearKg'    => $co2,
            'canopyShadeM2'   => $shade,
            'distinctSpecies' => $distinctSpecies,
        ];
    }
}
