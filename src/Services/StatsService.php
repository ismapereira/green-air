<?php
namespace GreenAir\Services;

use GreenAir\Models\Tree;
use Database;
use PDO;

/**
 * StatsService — Cálculos agregados, métricas ecológicas e rankings
 *
 * @package GreenAir\Services
 */
class StatsService
{
    private Tree $treeModel;

    public function __construct()
    {
        $this->treeModel = new Tree();
    }

    /**
     * Retorna resumo geral da plataforma (compatível com camelCase e snake_case)
     */
    public function getSummary(): array
    {
        $db = Database::getConnection();

        $totalTrees = $this->treeModel->count();
        $totalSpecies = $this->treeModel->countDistinctSpecies();
        $totalContributors = (int) $db->query("SELECT COUNT(DISTINCT user_id) FROM trees")->fetchColumn();

        return [
            'totalTrees'         => $totalTrees,
            'totalSpecies'       => $totalSpecies,
            'totalContributors'  => $totalContributors,
            'total_trees'        => $totalTrees,
            'total_species'      => $totalSpecies,
            'total_contributors' => $totalContributors,
        ];
    }

    /**
     * Distribuição de árvores por espécie
     */
    public function getSpeciesDistribution(): array
    {
        $rows = $this->treeModel->countBySpecies();
        return [
            'labels' => array_column($rows, 'species_name'),
            'data'   => array_map('intval', array_column($rows, 'total')),
            'items'  => $rows,
        ];
    }

    /**
     * Distribuição de árvores por status de preservação
     */
    public function getStatusDistribution(): array
    {
        $rows = $this->treeModel->countByStatus();
        return [
            'labels' => array_column($rows, 'status_name'),
            'data'   => array_map('intval', array_column($rows, 'total')),
            'items'  => $rows,
        ];
    }

    /**
     * Distribuição de árvores por porte (Pequeno, Médio, Grande, Não informado)
     */
    public function getSizeDistribution(): array
    {
        $rows = $this->treeModel->countBySize();
        return [
            'labels' => array_column($rows, 'size_label'),
            'data'   => array_map('intval', array_column($rows, 'total')),
            'items'  => $rows,
        ];
    }

    /**
     * Crescimento temporal (cadastros por mês nos últimos 12 meses)
     */
    public function getMonthlyGrowth(): array
    {
        $rows = $this->treeModel->countByMonth();

        $monthNames = [
            '01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Abr',
            '05' => 'Mai', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
            '09' => 'Set', '10' => 'Out', '11' => 'Nov', '12' => 'Dez',
        ];

        $labels = [];
        foreach ($rows as $row) {
            $parts = explode('-', $row['month']);
            $labels[] = ($monthNames[$parts[1]] ?? $parts[1]) . '/' . substr($parts[0], 2);
        }

        return [
            'labels' => $labels,
            'data'   => array_map('intval', array_column($rows, 'total')),
        ];
    }

    /**
     * Calcula estimativas de impacto ecológico baseadas no porte e saúde das árvores catalogadas
     * Referência aproximada de arborização urbana: ~10 kg/ano (pequena), ~22 kg/ano (média), ~38 kg/ano (grande)
     */
    public function getEcologicalImpact(): array
    {
        $sizes = $this->treeModel->countBySize();
        $statuses = $this->treeModel->countByStatus();

        $co2PerYearKg = 0;
        $canopyShadeM2 = 0;
        $totalTrees = 0;

        foreach ($sizes as $row) {
            $count = (int) $row['total'];
            $totalTrees += $count;
            $label = mb_strtolower($row['size_label']);

            if (str_contains($label, 'grande')) {
                $co2PerYearKg += $count * 38;
                $canopyShadeM2 += $count * 45;
            } elseif (str_contains($label, 'méd') || str_contains($label, 'med')) {
                $co2PerYearKg += $count * 22;
                $canopyShadeM2 += $count * 24;
            } elseif (str_contains($label, 'peq')) {
                $co2PerYearKg += $count * 10;
                $canopyShadeM2 += $count * 9;
            } else {
                $co2PerYearKg += $count * 18;
                $canopyShadeM2 += $count * 18;
            }
        }

        $healthyTrees = 0;
        $attentionTrees = 0;
        foreach ($statuses as $row) {
            $count = (int) $row['total'];
            $name = mb_strtolower($row['status_name']);
            if (str_contains($name, 'saud')) {
                $healthyTrees += $count;
            } else {
                $attentionTrees += $count;
            }
        }

        $healthRate = $totalTrees > 0 ? round(($healthyTrees / $totalTrees) * 100, 1) : 0.0;

        return [
            'co2PerYearKg'   => $co2PerYearKg,
            'canopyShadeM2'  => $canopyShadeM2,
            'healthRate'     => $healthRate,
            'healthyTrees'   => $healthyTrees,
            'attentionTrees' => $attentionTrees,
        ];
    }

    /**
     * Top contribuidores (dados públicos seguros — nunca expõe e-mail)
     */
    public function getTopContributors(int $limit = 10): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT u.id, u.name, u.photo, u.points, ul.name AS level_name, COUNT(t.id) AS total_trees
             FROM users u
             JOIN user_levels ul ON u.level_id = ul.id
             LEFT JOIN trees t ON u.id = t.user_id
             WHERE u.points > 0 OR EXISTS (SELECT 1 FROM trees t2 WHERE t2.user_id = u.id)
             GROUP BY u.id, u.name, u.photo, u.points, ul.name
             ORDER BY u.points DESC, total_trees DESC
             LIMIT :limit"
        );
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Últimas árvores cadastradas
     */
    public function getLatestTrees(int $limit = 6): array
    {
        return $this->treeModel->latest($limit);
    }
}
