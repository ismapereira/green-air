<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Core\Validator;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeFollower;
use GreenAir\Models\TreeHistory;
use GreenAir\Models\TreeSpecies;
use GreenAir\Models\TreeStatus;
use GreenAir\Models\TreeSuggestion;
use GreenAir\Services\BadgeService;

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

        $tree['photo_url'] = tree_photo_url((string) $tree['photo']);
        $tree['code'] = specimen_code((int) $tree['id']);
        $tree['status_meta'] = tree_status_meta((string) $tree['status_name']);

        $currentUser = $this->auth();
        $isOwner = $currentUser && ((int) $currentUser['id'] === (int) $tree['user_id']);
        $isAdmin = $currentUser && (($currentUser['role'] ?? '') === 'admin');

        $suggestions = (new TreeSuggestion())->getForTree($treeId, 8);
        $history = (new TreeHistory())->getForTree($treeId, 20);
        $followerModel = new TreeFollower();
        $followersCount = $followerModel->countForTree($treeId);
        $isFollowing = $currentUser ? $followerModel->isFollowing((int) $currentUser['id'], $treeId) : false;

        // Para árvores anteriores à v5.0 sem registros na tree_history, sintetiza o marco inicial
        if (empty($history)) {
            $history = [[
                'id'                   => 0,
                'event_type'           => 'created',
                'user_name'            => $tree['user_name'],
                'previous_status_name' => null,
                'new_status_name'      => $tree['status_name'],
                'notes'                => $tree['observations'] ?: 'Espécime catalogado inicialmente no atlas.',
                'photo'                => $tree['photo'],
                'created_at'           => $tree['created_at'],
            ]];
        }

        // Metadados ricos Open Graph + JSON-LD territorial para compartilhamento e SEO
        $sciPart = !empty($tree['scientific_name']) ? " ({$tree['scientific_name']})" : '';
        $addrPart = !empty($tree['address']) ? " — {$tree['address']}" : '';
        $metaDescription = "{$tree['species_name']}{$sciPart}, estado {$tree['status_name']}{$addrPart}. Espécime {$tree['code']} catalogado no atlas aberto Green Air.";

        $jsonLd = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Place',
            'name'        => $tree['species_name'] . ' ' . $tree['code'],
            'description' => $metaDescription,
            'image'       => $tree['photo_url'],
            'url'         => url('arvore/' . $tree['id']),
            'geo'         => [
                '@type'     => 'GeoCoordinates',
                'latitude'  => (float) $tree['latitude'],
                'longitude' => (float) $tree['longitude'],
            ],
            'address'     => $tree['address'] ?: null,
        ];

        $this->view('tree.show', [
            'pageTitle'       => $tree['species_name'] . ' ' . $tree['code'] . ' — Green Air',
            'metaDescription' => $metaDescription,
            'ogImage'         => $tree['photo_url'],
            'ogType'          => 'article',
            'canonicalUrl'    => url('arvore/' . $tree['id']),
            'jsonLd'          => $jsonLd,
            'tree'            => $tree,
            'isOwner'         => $isOwner,
            'canEdit'         => $isOwner || $isAdmin,
            'suggestions'     => $suggestions,
            'history'         => $history,
            'followersCount'  => $followersCount,
            'isFollowing'     => $isFollowing,
        ]);
    }

    /**
     * Estúdio de Placa Botânica com QR Code para impressão (/arvore/{id}/placa)
     */
    public function plate(Request $request, string $id): void
    {
        $treeId = (int) $id;
        $tree = (new Tree())->findWithDetails($treeId);

        if (!$tree) {
            http_response_code(404);
            $this->view('errors.404', [
                'pageTitle' => 'Árvore não encontrada — Green Air',
            ]);
            return;
        }

        $tree['code'] = specimen_code((int) $tree['id']);
        $tree['photo_url'] = tree_photo_url((string) $tree['photo']);
        $tree['status_meta'] = tree_status_meta((string) $tree['status_name']);

        $this->view('tree.plate', [
            'pageTitle' => 'Placa Botânica ' . $tree['code'] . ' — ' . $tree['species_name'] . ' — Green Air',
            'tree'      => $tree,
            'treeUrl'   => url('arvore/' . $tree['id']),
        ]);
    }

    /**
     * API JSON — Alterna acompanhamento / apadrinhamento de uma árvore
     * POST /api/arvore/{id}/acompanhar (autenticado + CSRF + rate limit)
     */
    public function toggleFollow(Request $request, string $id): void
    {
        $user = $this->auth();
        if (!$user) {
            $this->json(['success' => false, 'message' => 'Faça login para acompanhar esta árvore.'], 401);
        }

        $treeId = (int) $id;
        $tree = (new Tree())->findWithDetails($treeId);
        if (!$tree) {
            $this->json(['success' => false, 'message' => 'Árvore não encontrada.'], 404);
        }

        $followerModel = new TreeFollower();
        if (!$followerModel->isAvailable()) {
            $this->json([
                'success' => false,
                'message' => 'Execute as migrations no painel /admin/sistema para ativar o acompanhamento de árvores.',
            ], 503);
        }

        $res = $followerModel->toggle((int) $user['id'], $treeId);

        $this->json([
            'success'   => true,
            'following' => $res['following'],
            'count'     => $res['count'],
            'message'   => $res['following']
                ? 'Você agora acompanha ' . specimen_code($treeId) . ' e será notificado sobre atualizações!'
                : 'Você deixou de acompanhar ' . specimen_code($treeId) . '.',
        ]);
    }

    /**
     * API JSON — Registra sugestão colaborativa de atualização em uma árvore existente
     * POST /api/arvore/{id}/sugestao (autenticado + CSRF + RateLimitMiddleware)
     */
    public function storeSuggestion(Request $request, string $id): void
    {
        $user = $this->auth();
        if (!$user) {
            $this->json(['success' => false, 'message' => 'Faça login para enviar uma sugestão.'], 401);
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
