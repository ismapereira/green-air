<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Core\Validator;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeSpecies;
use GreenAir\Models\TreeStatus;
use GreenAir\Models\TreeSuggestion;
use GreenAir\Services\BadgeService;
use GreenAir\Services\RateLimitService;

/**
 * TreeController — Catálogo Público (/arvores), Ficha Botânica (/arvore/{id})
 * e Sugestões de Atualização de Árvore
 *
 * @package GreenAir\Controllers
 */
class TreeController extends Controller
{
    /**
     * Catálogo explorável e paginado de todas as árvores cadastradas
     */
    public function catalog(Request $request): void
    {
        $treeModel = new Tree();
        $speciesModel = new TreeSpecies();
        $statusModel = new TreeStatus();

        $filters = [
            'species_id' => $request->query('species_id', ''),
            'status_id'  => $request->query('status_id', ''),
            'size'       => $request->query('size', ''),
            'q'          => trim((string) $request->query('q', '')),
            'sort'       => $request->query('sort', 'recent'),
        ];

        $page = max(1, (int) $request->query('page', 1));
        $result = $treeModel->catalogPaginated($filters, $page, 12);

        $this->view('catalog.index', [
            'pageTitle' => 'Catálogo de Árvores — Green Air',
            'trees'     => $result['data'],
            'meta'      => $result['meta'],
            'filters'   => $filters,
            'species'   => $speciesModel->allSorted(),
            'statuses'  => $statusModel->allSorted(),
        ]);
    }

    /**
     * Exibe a ficha botânica completa de uma árvore
     */
    public function show(Request $request, string $id): void
    {
        $treeId = (int) $id;
        $treeModel = new Tree();
        $tree = $treeModel->findWithDetails($treeId);

        if (!$tree) {
            http_response_code(404);
            $this->view('errors.404', [
                'pageTitle' => 'Árvore não encontrada — Green Air',
            ]);
            return;
        }

        $tree['photo_url'] = url('uploads/trees/' . $tree['photo']);
        $tree['code'] = specimen_code((int) $tree['id']);
        $tree['status_meta'] = tree_status_meta((string) $tree['status_name']);

        $currentUser = $this->auth();
        $isOwner = $currentUser && ((int) $currentUser['id'] === (int) $tree['user_id']);
        $isAdmin = $currentUser && (($currentUser['role'] ?? '') === 'admin');

        $suggestions = (new TreeSuggestion())->getForTree($treeId, 8);

        $this->view('tree.show', [
            'pageTitle'   => $tree['species_name'] . ' ' . $tree['code'] . ' — Green Air',
            'tree'        => $tree,
            'isOwner'     => $isOwner,
            'canEdit'     => $isOwner || $isAdmin,
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * API JSON — Registra sugestão colaborativa de atualização em uma árvore existente
     * POST /api/arvore/{id}/sugestao (autenticado + CSRF)
     */
    public function storeSuggestion(Request $request, string $id): void
    {
        $user = $this->auth();
        if (!$user) {
            $this->json(['success' => false, 'message' => 'Faça login para enviar uma sugestão.'], 401);
        }

        // Proteção anti-spam: máximo de 10 sugestões por usuário por hora
        $limiter = new RateLimitService();
        $userKey = 'user_' . (int) $user['id'];
        if ($limiter->tooManyAttempts('tree_suggestion', $userKey, 10, 3600)) {
            $retryAfter = $limiter->availableIn('tree_suggestion', $userKey, 3600);
            header('Retry-After: ' . $retryAfter);
            $this->json([
                'success' => false,
                'message' => 'Você atingiu o limite horário de sugestões. Aguarde alguns minutos.',
            ], 429);
        }

        $treeId = (int) $id;
        $suggestionText = trim((string) $request->input('suggestion', ''));

        $validator = (new Validator())
            ->existsInTable('tree_id', $treeId, 'trees', 'Árvore não encontrada.')
            ->required('suggestion', $suggestionText, 'Descreva a atualização sugerida.')
            ->minLength('suggestion', $suggestionText, 10, 'A descrição deve ter pelo menos 10 caracteres.')
            ->maxLength('suggestion', $suggestionText, 1000, 'A descrição deve ter no máximo 1000 caracteres.');

        if ($validator->fails()) {
            $errors = $validator->errors();
            $this->json([
                'success' => false,
                'message' => reset($errors) ?: 'Dados inválidos.',
                'errors'  => $errors,
            ], 422);
        }

        $model = new TreeSuggestion();
        $createdId = $model->createSuggestion((int) $user['id'], $treeId, $suggestionText);

        if (!$createdId) {
            $this->json(['success' => false, 'message' => 'Não foi possível salvar sua sugestão.'], 500);
        }

        $limiter->hit('tree_suggestion', $userKey, 3600);

        // Verifica conquista de sugestões de atualização (ex: Olho Vivo)
        $newBadges = (new BadgeService())->checkAndAward((int) $user['id']);

        $this->json([
            'success'    => true,
            'message'    => 'Sugestão de atualização enviada para revisão da equipe.',
            'new_badges' => array_map(fn($b) => $b['name'], $newBadges),
            'item'       => [
                'id'         => $createdId,
                'user_name'  => $user['name'],
                'suggestion' => $suggestionText,
                'status'     => 'pending',
                'created_at' => date('d/m/Y H:i'),
            ],
        ], 201);
    }
}
