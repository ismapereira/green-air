<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeSpecies;
use GreenAir\Services\ClimateService;
use GreenAir\Services\StatsService;

/**
 * PublicController — Central de Estatísticas Públicas e API de Dados Abertos
 *
 * @package GreenAir\Controllers
 */
class PublicController extends Controller
{
    /**
     * Página de Estatísticas (/estatisticas)
     */
    public function dashboard(Request $request): void
    {
        $stats = new StatsService();

        $this->view('public.dashboard', [
            'pageTitle'           => 'Estatísticas e Dados Abertos — Green Air',
            'summary'             => $stats->getSummary(),
            'impact'              => $stats->getEcologicalImpact(),
            'speciesDistribution' => $stats->getSpeciesDistribution(),
            'statusDistribution'  => $stats->getStatusDistribution(),
            'sizeDistribution'    => $stats->getSizeDistribution(),
            'monthlyGrowth'       => $stats->getMonthlyGrowth(),
            'neighborhoods'       => $stats->getNeighborhoodComparison(12),
            'topContributors'     => $stats->getTopContributors(8),
            'latestTrees'         => $stats->getLatestTrees(6),
        ]);
    }

    /**
     * Boletim Executivo / Relatório Técnico Imprimível (/estatisticas/relatorio)
     * Prioriza árvores em risco de queda, doentes ou necessitando poda para gestão municipal
     */
    public function report(Request $request): void
    {
        $stats = new StatsService();
        $treeModel = new Tree();

        $q = trim((string) $request->query('q', ''));
        $speciesId = (int) $request->query('species_id', 0);
        $onlyPriority = (string) $request->query('only_priority', '1') !== '0';

        $filters = [];
        if ($q !== '') {
            $filters['q'] = mb_substr($q, 0, 120);
        }
        if ($speciesId > 0) {
            $filters['species_id'] = $speciesId;
        }
        if ($onlyPriority) {
            $filters['risk_only'] = true;
        }

        $trees = $treeModel->forMap($filters);

        // Ordena por prioridade de manejo: Risco de Queda → Doente → Poda → Demais
        $urgencyWeight = static function (string $statusName): int {
            $n = mb_strtolower($statusName);
            if (str_contains($n, 'risco') || str_contains($n, 'queda')) return 0;
            if (str_contains($n, 'doent')) return 1;
            if (str_contains($n, 'poda')) return 2;
            return 3;
        };

        usort($trees, static function (array $a, array $b) use ($urgencyWeight): int {
            $wa = $urgencyWeight((string) ($a['status_name'] ?? ''));
            $wb = $urgencyWeight((string) ($b['status_name'] ?? ''));
            if ($wa !== $wb) {
                return $wa <=> $wb;
            }
            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        });

        $climate = null;
        try {
            $snap = (new ClimateService())->getSnapshot();
            if (!empty($snap['available'])) {
                $climate = $snap;
            }
        } catch (\Throwable) {
            $climate = null;
        }

        $this->view('public.report', [
            'pageTitle'           => 'Boletim Técnico de Arborização Urbana — Green Air',
            'summary'             => $stats->getSummary(),
            'impact'              => $stats->getEcologicalImpact(),
            'speciesDistribution' => $stats->getSpeciesDistribution(),
            'statusDistribution'  => $stats->getStatusDistribution(),
            'priorityTrees'       => array_slice($trees, 0, 150),
            'totalMatchedTrees'   => count($trees),
            'speciesList'         => (new TreeSpecies())->allSorted(),
            'climate'             => $climate,
            'filters'             => [
                'q'             => $q,
                'species_id'    => $speciesId,
                'only_priority' => $onlyPriority,
            ],
        ]);
    }

    /**
     * API JSON — Estatísticas agregadas públicas (/api/estatisticas)
     */
    public function apiStats(Request $request): void
    {
        $stats = new StatsService();

        $this->json([
            'success' => true,
            'data'    => [
                'summary'       => $stats->getSummary(),
                'impact'        => $stats->getEcologicalImpact(),
                'neighborhoods' => $stats->getNeighborhoodComparison(12),
                'species' => $stats->getSpeciesDistribution(),
                'status'  => $stats->getStatusDistribution(),
                'sizes'   => $stats->getSizeDistribution(),
                'growth'  => $stats->getMonthlyGrowth(),
            ],
        ]);
    }
}
