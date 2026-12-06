<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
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
            'topContributors'     => $stats->getTopContributors(8),
            'latestTrees'         => $stats->getLatestTrees(6),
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
                'summary' => $stats->getSummary(),
                'impact'  => $stats->getEcologicalImpact(),
                'species' => $stats->getSpeciesDistribution(),
                'status'  => $stats->getStatusDistribution(),
                'sizes'   => $stats->getSizeDistribution(),
                'growth'  => $stats->getMonthlyGrowth(),
            ],
        ]);
    }
}
