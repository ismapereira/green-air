<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Models\Notification;
use GreenAir\Models\TreeFollower;
use GreenAir\Models\TreeHistory;
use GreenAir\Models\TreeSuggestion;
use GreenAir\Models\User;
use GreenAir\Services\AuditService;
use GreenAir\Services\BadgeService;
use GreenAir\Services\SpeciesCuratorService;
use Database;
use PDO;

/**
 * AdminSuggestionsController — Moderação de sugestões da comunidade e atualizações de árvores
 * Corrige filtro de status via GET query e dispara badges/pontos na aprovação
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminSuggestionsController extends Controller
{
    /**
     * Lista sugestões da comunidade + fila de atualizações de árvores (abas)
     */
    public function index(Request $request): void
    {
        $db = Database::getConnection();
        $tab = (string) $request->query('tab', 'community');
        $statusFilter = (string) $request->query('status', 'all');

        // 1. Sugestões da Comunidade
        $where = '';
        $params = [];
        $validCommunityStatuses = ['pending', 'reviewed', 'accepted', 'implemented', 'rejected'];
        if (in_array($statusFilter, $validCommunityStatuses, true)) {
            $where = 'WHERE cs.status = :status';
            $params['status'] = $statusFilter;
        }

        $sql = "SELECT cs.*, u.name AS user_name, u.email AS user_email, r.name AS reviewer_name
                FROM community_suggestions cs
                JOIN users u ON cs.user_id = u.id
                LEFT JOIN users r ON cs.reviewed_by = r.id
                {$where}
                ORDER BY CASE cs.status WHEN 'pending' THEN 0 ELSE 1 END, cs.created_at DESC
                LIMIT 60";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $suggestions = $stmt->fetchAll();

        // Carrega em 1 única consulta todas as propostas de espécies pendentes/em análise (evita N+1)
        $pendingSpeciesPool = [];
        $hasPendingSpecies = false;
        foreach ($suggestions as $sCheck) {
            if (($sCheck['category'] ?? '') === 'species' && in_array($sCheck['status'] ?? '', ['pending', 'reviewed'], true)) {
                $hasPendingSpecies = true;
                break;
            }
        }
        if ($hasPendingSpecies) {
            $pendingSpeciesPool = $db->query(
                "SELECT id, category, title, description FROM community_suggestions
                 WHERE category = 'species' AND status IN ('pending', 'reviewed')"
            )->fetchAll();
        }

        // Enriquece sugestões da categoria 'species' com metadados parseados + contagem de propostas irmãs
        foreach ($suggestions as &$sugItem) {
            $proposal = SpeciesCuratorService::extractProposalFromSuggestion($sugItem);
            $sugItem['species_proposal'] = $proposal;
            if ($proposal !== null && in_array($sugItem['status'] ?? '', ['pending', 'reviewed'], true)) {
                $siblings = SpeciesCuratorService::filterMatchingSiblings(
                    $pendingSpeciesPool,
                    (int) $sugItem['id'],
                    [$proposal]
                );
                $sugItem['sibling_count'] = count($siblings);
            } else {
                $sugItem['sibling_count'] = 0;
            }
        }
        unset($sugItem);

        $statusCounts = $db->query(
            "SELECT status, COUNT(*) AS total FROM community_suggestions GROUP BY status"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        // 2. Sugestões de Atualização de Árvores (tree_suggestions)
        $treeSugModel = new TreeSuggestion();
        $treeUpdates = $treeSugModel->listForAdmin($tab === 'trees' ? $statusFilter : 'all', 60);
        $pendingTreeUpdates = $treeSugModel->countPending();

        $this->view('admin.suggestions.index', [
            'pageTitle'          => 'Moderação de Sugestões — Admin Green Air',
            'tab'                => $tab === 'trees' ? 'trees' : 'community',
            'suggestions'        => $suggestions,
            'treeUpdates'        => $treeUpdates,
            'pendingTreeUpdates' => $pendingTreeUpdates,
            'statusFilter'       => $statusFilter,
            'statusCounts'       => $statusCounts,
        ], 'admin');
    }

    /**
     * Atualiza status de sugestão da comunidade, notifica autor e avalia conquistas
     */
    public function updateStatus(Request $request, string $id): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $db = Database::getConnection();

        $newStatus = (string) $request->input('status', '');
        $response = trim((string) $request->input('admin_response', ''));

        $validStatuses = ['pending', 'reviewed', 'accepted', 'implemented', 'rejected'];
        if (!in_array($newStatus, $validStatuses, true)) {
            $_SESSION['flash_error'] = 'Status inválido.';
            $this->redirect('admin/sugestoes');
            return;
        }

        $stmt = $db->prepare("SELECT * FROM community_suggestions WHERE id = :id");
        $stmt->execute(['id' => (int) $id]);
        $sug = $stmt->fetch();

        if (!$sug) {
            $_SESSION['flash_error'] = 'Sugestão não encontrada.';
            $this->redirect('admin/sugestoes');
            return;
        }

        $db->prepare(
            "UPDATE community_suggestions
             SET status = :status, admin_response = :response, reviewed_by = :reviewer, reviewed_at = NOW()
             WHERE id = :id"
        )->execute([
            'status'   => $newStatus,
            'response' => $response ?: null,
            'reviewer' => $admin['id'],
            'id'       => (int) $id,
        ]);

        $statusNames = [
            'reviewed'    => 'está sendo analisada pela equipe',
            'accepted'    => 'foi aceita no roadmap',
            'implemented' => 'foi implementada na plataforma',
            'rejected'    => 'não pôde ser aprovada neste momento',
        ];

        if ($newStatus !== 'pending' && $newStatus !== $sug['status']) {
            $notifModel = new Notification();
            $msg = "Sua sugestão \"{$sug['title']}\" {$statusNames[$newStatus]}.";
            if ($response !== '') {
                $msg .= " Resposta da curadoria: {$response}";
            }
            $notifModel->create((int) $sug['user_id'], 'suggestion', 'Atualização na sua sugestão', $msg, 'comunidade/sugestoes');

            if (in_array($newStatus, ['accepted', 'implemented'], true)) {
                (new User())->addPoints((int) $sug['user_id'], POINTS_SUGGESTION_APPROVED);
                (new BadgeService())->checkAndAward((int) $sug['user_id']);
            }
        }

        AuditService::log('suggestion.review', 'suggestion', (int) $id, [
            'from'   => $sug['status'],
            'to'     => $newStatus,
            'title'  => $sug['title'],
        ]);

        $_SESSION['flash_success'] = 'Sugestão moderada e autor notificado com sucesso.';
        $this->redirect('admin/sugestoes');
    }

    /**
     * Aprova uma sugestão de nova espécie em 1 clique:
     * cadastra em `tree_species` (sem duplicatas), re-vincula a árvore de origem e notifica o autor
     */
    public function approveSpeciesProposal(Request $request, string $id): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT * FROM community_suggestions WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => (int) $id]);
        $sug = $stmt->fetch();

        if (!$sug || ($sug['category'] ?? '') !== 'species') {
            $_SESSION['flash_error'] = 'Proposta de espécie não encontrada.';
            $this->redirect('admin/sugestoes');
            return;
        }

        $commonName      = trim((string) $request->input('species_name', ''));
        $scientificName  = trim((string) $request->input('scientific_name', ''));
        $adminNote       = trim((string) $request->input('admin_response', ''));
        $approveSiblings = $request->input('approve_siblings') === '1';

        $result = (new SpeciesCuratorService())->approveAndLinkSpecies(
            $db,
            $sug,
            (int) $admin['id'],
            $commonName,
            $scientificName,
            $adminNote,
            $approveSiblings
        );

        if ($result['success']) {
            $_SESSION['flash_success'] = $result['message'];
        } else {
            $_SESSION['flash_error'] = $result['message'];
        }

        $this->redirect('admin/sugestoes');
    }

    /**
     * Aprova ou rejeita uma sugestão de atualização de árvore (tree_suggestions)
     */
    public function reviewTreeUpdate(Request $request, string $id): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $status = (string) $request->input('status', '');

        $model = new TreeSuggestion();
        $item = $model->findById((int) $id);

        if (!$item || !in_array($status, ['approved', 'rejected'], true)) {
            $_SESSION['flash_error'] = 'Atualização ou status inválido.';
            $this->redirect('admin/sugestoes?tab=trees');
            return;
        }

        $model->review((int) $id, $status, (int) $admin['id']);

        $notifModel = new Notification();
        if ($status === 'approved') {
            (new User())->addPoints((int) $item['user_id'], POINTS_TREE_SUGGESTION);
            (new BadgeService())->checkAndAward((int) $item['user_id']);
            // Registra a atualização aprovada no prontuário fitossanitário da árvore
            (new TreeHistory())->record(
                (int) $item['tree_id'],
                (int) $item['user_id'],
                'suggestion_approved',
                null,
                null,
                (string) $item['suggestion']
            );
            // Notifica guardiões que apadrinham esta árvore sobre a observação aprovada
            (new TreeFollower())->notifyFollowers(
                (int) $item['tree_id'],
                'Nova nota aprovada em ' . specimen_code((int) $item['tree_id']),
                'Uma atualização comunitária foi aprovada para a árvore ' . specimen_code((int) $item['tree_id']) . '.',
                (int) $item['user_id']
            );
            $notifModel->create(
                (int) $item['user_id'],
                'tree_update',
                'Sugestão de árvore aprovada',
                'Sua observação sobre a árvore ' . specimen_code((int) $item['tree_id']) . ' foi aprovada (+' . POINTS_TREE_SUGGESTION . ' pts).',
                'arvore/' . $item['tree_id']
            );
        } else {
            $notifModel->create(
                (int) $item['user_id'],
                'tree_update',
                'Sugestão de árvore revisada',
                'Sua sugestão sobre a árvore ' . specimen_code((int) $item['tree_id']) . ' foi analisada e arquivada.',
                'arvore/' . $item['tree_id']
            );
        }

        AuditService::log('tree_update.review', 'tree', (int) $item['tree_id'], [
            'suggestion_id' => (int) $id,
            'decision'      => $status,
        ]);

        $_SESSION['flash_success'] = 'Sugestão de atualização de árvore moderada com sucesso.';
        $this->redirect('admin/sugestoes?tab=trees');
    }
}
