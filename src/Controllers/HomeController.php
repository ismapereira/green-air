<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Services\StatsService;

/**
 * HomeController — Homepage Editorial e páginas institucionais
 *
 * @package GreenAir\Controllers
 */
class HomeController extends Controller
{
    /**
     * Página inicial — Resumo estatístico, impacto ambiental e espécimes recentes
     */
    public function index(Request $request): void
    {
        $stats = new StatsService();

        $this->view('home.index', [
            'pageTitle'    => 'Green Air — Atlas Colaborativo de Árvores Urbanas',
            'summary'      => $stats->getSummary(),
            'impact'       => $stats->getEcologicalImpact(),
            'latestTrees'  => $stats->getLatestTrees(6),
            'topSpecies'   => array_slice($stats->getSpeciesDistribution()['items'], 0, 5),
        ]);
    }

    /**
     * Termos de Uso
     */
    public function terms(Request $request): void
    {
        $this->view('home.terms', [
            'pageTitle' => 'Termos de Uso — Green Air',
        ]);
    }

    /**
     * Política de Privacidade
     */
    public function privacy(Request $request): void
    {
        $this->view('home.privacy', [
            'pageTitle' => 'Política de Privacidade — Green Air',
        ]);
    }
}
