<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Models\TreeSuggestion;
use GreenAir\Services\StatsService;
use Database;

/**
 * AdminDashboardController — Dashboard administrativo unificado
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminDashboardController extends Controller
{
    /**
     * Visão geral administrativa com métricas, moderação pendente e atividade recente
     */
    public function index(Request $request): void
    {
        $db = Database::getConnection();
        $statsService = new StatsService();

        $summary = $statsService->getSummary();
        $totalUsers = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $pendingSuggestions = (int) $db->query("SELECT COUNT(*) FROM community_suggestions WHERE status = 'pending'")->fetchColumn();
        $pendingTreeUpdates = (new TreeSuggestion())->countPending();
        $recentTrees = $statsService->getLatestTrees(6);

        $recentActivity = $db->query(
            "SELECT cl.*, u.name AS user_name, t.id AS tree_id
             FROM contributions_log cl
             JOIN users u ON cl.user_id = u.id
             LEFT JOIN trees t ON cl.tree_id = t.id
             ORDER BY cl.created_at DESC
             LIMIT 10"
        )->fetchAll();

        $this->view('admin.dashboard', [
            'pageTitle'          => 'Visão Geral — Admin Green Air',
            'summary'            => $summary,
            'impact'             => $statsService->getEcologicalImpact(),
            'totalUsers'         => $totalUsers,
            'pendingSuggestions' => $pendingSuggestions,
            'pendingTreeUpdates' => $pendingTreeUpdates,
            'recentTrees'        => $recentTrees,
            'recentActivity'     => $recentActivity,
        ], 'admin');
    }
}
