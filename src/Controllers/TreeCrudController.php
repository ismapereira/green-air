<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Core\Validator;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeFollower;
use GreenAir\Models\TreeHistory;
use GreenAir\Models\TreeSpecies;
use GreenAir\Models\TreeStatus;
use GreenAir\Models\User;
use GreenAir\Services\AuditService;
use GreenAir\Services\UploadService;
use GreenAir\Services\BadgeService;
use GreenAir\Services\AuthService;
use GreenAir\Services\StatsService;
use Database;

/**
 * TreeCrudController — Cadastro, edição e exclusão segura de árvores (usuário autenticado)
 *
 * @package GreenAir\Controllers
 */
class TreeCrudController extends Controller
{
    /**
     * Formulário de cadastro de árvore (Ilha React TreeFormIsland)
     */
    public function create(Request $request): void
    {
        $this->view('tree.create', [
            'pageTitle' => 'Catalogar Árvore — Green Air',
            'species'   => (new TreeSpecies())->allSorted(),
            'statuses'  => (new TreeStatus())->allSorted(),
        ]);
    }

    /**
     * Processa o cadastro da árvore com validação completa e transação
     */
    public function store(Request $request): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $uploadService = new UploadService();

        $data = $this->extractFormData($request);
        $errors = $this->validateTreeData($data);

        // Validar foto obrigatória
        $photoFile = $request->file('photo');
        if (!$photoFile || $photoFile['error'] !== UPLOAD_ERR_OK) {
            $errors['photo'] = 'Envie uma fotografia nítida da árvore.';
        }

        if (!empty($errors)) {
            if ($request->wantsJson()) {
                $this->json([
                    'success' => false,
                    'message' => 'Dados inválidos para cadastro.',
                    'errors'  => $errors,
                ], 422);
            }
            $this->view('tree.create', [
                'pageTitle' => 'Catalogar Árvore — Green Air',
                'species'   => (new TreeSpecies())->allSorted(),
                'statuses'  => (new TreeStatus())->allSorted(),
                'errors'    => $errors,
                'error'     => 'Revise os campos destacados antes de continuar.',
                'old'       => $data,
            ]);
            return;
        }

        // Upload seguro com verificação real de MIME
        $uploadResult = $uploadService->uploadImage($photoFile, UPLOAD_TREES, 'tree');
        if (!$uploadResult['success']) {
            if ($request->wantsJson()) {
                $this->json([
                    'success' => false,
                    'message' => $uploadResult['message'] ?? 'Falha no upload da imagem.',
                ], 422);
            }
            $this->view('tree.create', [
                'pageTitle' => 'Catalogar Árvore — Green Air',
                'species'   => (new TreeSpecies())->allSorted(),
                'statuses'  => (new TreeStatus())->allSorted(),
                'errors'    => ['photo' => $uploadResult['message']],
                'error'     => $uploadResult['message'],
                'old'       => $data,
            ]);
            return;
        }

        // Persistir dentro de transação segura
        $treeId = Database::transaction(function (\PDO $db) use ($user, $data, $uploadResult): int {
            $stmt = $db->prepare(
                "INSERT INTO trees (user_id, species_id, status_id, latitude, longitude, address, size, age_approx, observations, photo)
                 VALUES (:user_id, :species_id, :status_id, :latitude, :longitude, :address, :size, :age_approx, :observations, :photo)"
            );
            $stmt->execute([
                'user_id'      => $user['id'],
                'species_id'   => $data['species_id'],
                'status_id'    => $data['status_id'],
                'latitude'     => $data['latitude'],
                'longitude'    => $data['longitude'],
                'address'      => $data['address'] ?: null,
                'size'         => $data['size'] ?: null,
                'age_approx'   => $data['age_approx'] !== '' && $data['age_approx'] !== null ? (int) $data['age_approx'] : null,
                'observations' => $data['observations'] ?: null,
                'photo'        => $uploadResult['filename'],
            ]);

            $newId = (int) $db->lastInsertId();

            // Pontuação e log de contribuição
            (new User())->addPoints((int) $user['id'], POINTS_NEW_TREE);

            $db->prepare(
                "INSERT INTO contributions_log (user_id, tree_id, action, points_awarded)
                 VALUES (:user_id, :tree_id, 'new_tree', :points)"
            )->execute([
                'user_id' => $user['id'],
                'tree_id' => $newId,
                'points'  => POINTS_NEW_TREE,
            ]);

            return $newId;
        });

        // Registrar marco inicial no prontuário fitossanitário e trilha de auditoria
        (new TreeHistory())->record(
            $treeId,
            (int) $user['id'],
            'created',
            null,
            (int) $data['status_id'],
            $data['observations'] ?: 'Espécime catalogado inicialmente no atlas.',
            $uploadResult['filename']
        );
        AuditService::log('tree.create', 'tree', $treeId, [
            'species_id' => (int) $data['species_id'],
            'status_id'  => (int) $data['status_id'],
        ]);

        // Verificar conquistas, invalidar cache de estatísticas e atualizar sessão
        StatsService::invalidateCache();
        $newBadges = (new BadgeService())->checkAndAward((int) $user['id']);
        (new AuthService())->refreshSession((int) $user['id']);

        $msg = 'Árvore catalogada com sucesso! +' . POINTS_NEW_TREE . ' pontos.';
        if (!empty($newBadges)) {
            $badgeNames = array_map(fn($b) => $b['name'], $newBadges);
            $msg .= ' Nova conquista desbloqueada: ' . implode(', ', $badgeNames) . '.';
        }

        // Suporte a sincronização silenciosa de fila Offline-First (PWA)
        if ($request->wantsJson()) {
            $this->json([
                'success'  => true,
                'tree_id'  => $treeId,
                'code'     => specimen_code($treeId),
                'url'      => url('arvore/' . $treeId),
                'message'  => $msg,
            ], 201);
        }

        $_SESSION['flash_success'] = $msg;

        $this->redirect('arvore/' . $treeId);
    }

    /**
     * Formulário de edição (dono ou administrador)
     */
    public function edit(Request $request, string $id): void
    {
        $user = $this->auth();
        $tree = (new Tree())->findWithDetails((int) $id);

        if (!$tree || !$this->canManageTree($tree, $user)) {
            $_SESSION['flash_error'] = 'Você não tem permissão para editar esta árvore.';
            $this->redirect('painel');
            return;
        }

        $tree['photo_url'] = url('uploads/trees/' . $tree['photo']);

        $this->view('tree.edit', [
            'pageTitle' => 'Editar ' . $tree['species_name'] . ' — Green Air',
            'tree'      => $tree,
            'species'   => (new TreeSpecies())->allSorted(),
            'statuses'  => (new TreeStatus())->allSorted(),
        ]);
    }

    /**
     * Processa a atualização de uma árvore existente
     */
    public function update(Request $request, string $id): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $treeModel = new Tree();
        $tree = $treeModel->findById((int) $id);

        if (!$tree || !$this->canManageTree($tree, $user)) {
            $_SESSION['flash_error'] = 'Você não tem permissão para editar esta árvore.';
            $this->redirect('painel');
            return;
        }

        $data = $this->extractFormData($request);
        $errors = $this->validateTreeData($data);

        if (!empty($errors)) {
            $fullTree = $treeModel->findWithDetails((int) $id);
            $fullTree['photo_url'] = url('uploads/trees/' . $fullTree['photo']);
            $this->view('tree.edit', [
                'pageTitle' => 'Editar Árvore — Green Air',
                'tree'      => array_merge($fullTree, $data),
                'species'   => (new TreeSpecies())->allSorted(),
                'statuses'  => (new TreeStatus())->allSorted(),
                'errors'    => $errors,
                'error'     => 'Revise os campos destacados antes de salvar.',
            ]);
            return;
        }

        // Upload opcional de nova fotografia
        $uploadService = new UploadService();
        $photoFile = $request->file('photo');
        $photoName = $tree['photo'];

        $photoChanged = false;
        $historyModel = new TreeHistory();
        if ($photoFile && $photoFile['error'] === UPLOAD_ERR_OK) {
            $uploadResult = $uploadService->uploadImage($photoFile, UPLOAD_TREES, 'tree');
            if (!$uploadResult['success']) {
                $fullTree = $treeModel->findWithDetails((int) $id);
                $fullTree['photo_url'] = url('uploads/trees/' . $fullTree['photo']);
                $this->view('tree.edit', [
                    'pageTitle' => 'Editar Árvore — Green Air',
                    'tree'      => array_merge($fullTree, $data),
                    'species'   => (new TreeSpecies())->allSorted(),
                    'statuses'  => (new TreeStatus())->allSorted(),
                    'errors'    => ['photo' => $uploadResult['message']],
                    'error'     => $uploadResult['message'],
                ]);
                return;
            }
            // Preserva a foto anterior se a tabela tree_history estiver ativa (fotos comparativas)
            if (!$historyModel->isAvailable()) {
                $uploadService->delete($tree['photo'], UPLOAD_TREES);
            }
            $photoName = $uploadResult['filename'];
            $photoChanged = true;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare(
            "UPDATE trees SET species_id = :species_id, status_id = :status_id,
             latitude = :latitude, longitude = :longitude, address = :address,
             size = :size, age_approx = :age_approx, observations = :observations,
             photo = :photo WHERE id = :id"
        );
        $stmt->execute([
            'species_id'   => $data['species_id'],
            'status_id'    => $data['status_id'],
            'latitude'     => $data['latitude'],
            'longitude'    => $data['longitude'],
            'address'      => $data['address'] ?: null,
            'size'         => $data['size'] ?: null,
            'age_approx'   => $data['age_approx'] !== '' && $data['age_approx'] !== null ? (int) $data['age_approx'] : null,
            'observations' => $data['observations'] ?: null,
            'photo'        => $photoName,
            'id'           => (int) $id,
        ]);

        // Registrar log de edição
        $db->prepare(
            "INSERT INTO contributions_log (user_id, tree_id, action, points_awarded)
             VALUES (:user_id, :tree_id, 'edit_tree', 0)"
        )->execute([
            'user_id' => $user['id'],
            'tree_id' => (int) $id,
        ]);

        // Registrar evento no prontuário fitossanitário (mudança de status, foto comparativa ou edição)
        // Para árvores legadas sem marco inicial na tree_history, preserva primeiro a foto anterior
        if (
            $photoChanged
            && $historyModel->isAvailable()
            && !empty($tree['photo'])
            && $tree['photo'] !== 'imported-placeholder'
            && empty($historyModel->getForTree((int) $id, 1))
        ) {
            $historyModel->record(
                (int) $id,
                isset($tree['user_id']) ? (int) $tree['user_id'] : null,
                'created',
                null,
                (int) $tree['status_id'],
                'Registro fotográfico anterior preservado automaticamente para comparação Antes & Depois.',
                (string) $tree['photo']
            );
        }

        $statusChanged = (int) $tree['status_id'] !== (int) $data['status_id'];
        $eventType = $statusChanged ? 'status_change' : ($photoChanged ? 'photo_update' : 'updated');
        $historyNote = $statusChanged
            ? 'Estado fitossanitário atualizado.'
            : ($photoChanged ? 'Nova fotografia comparativa adicionada ao registro.' : 'Dados cadastrais revisados.');
        if ($data['observations'] !== '' && $data['observations'] !== (string) ($tree['observations'] ?? '')) {
            $historyNote .= ' ' . $data['observations'];
        }
        $historyModel->record(
            (int) $id,
            (int) $user['id'],
            $eventType,
            $statusChanged ? (int) $tree['status_id'] : null,
            $statusChanged ? (int) $data['status_id'] : null,
            $historyNote,
            $photoChanged ? $photoName : null
        );
        AuditService::log('tree.update', 'tree', (int) $id, [
            'status_changed' => $statusChanged,
            'photo_changed'  => $photoChanged,
        ]);

        // Notifica guardiões que acompanham/apadrinham esta árvore em caso de mudança relevante
        if ($statusChanged || $photoChanged) {
            (new TreeFollower())->notifyFollowers(
                (int) $id,
                'Atualização na árvore ' . specimen_code((int) $id),
                $statusChanged
                    ? 'O estado fitossanitário da árvore ' . specimen_code((int) $id) . ' foi atualizado.'
                    : 'Uma nova fotografia comparativa foi registrada na árvore ' . specimen_code((int) $id) . '.',
                (int) $user['id']
            );
        }

        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Ficha da árvore atualizada com sucesso!';
        $this->redirect('arvore/' . (int) $id);
    }

    /**
     * Exclui uma árvore (dono ou administrador) e limpa foto em disco
     */
    public function destroy(Request $request, string $id): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $treeModel = new Tree();
        $tree = $treeModel->findById((int) $id);

        if (!$tree || !$this->canManageTree($tree, $user)) {
            $_SESSION['flash_error'] = 'Você não tem permissão para remover esta árvore.';
            $this->redirect('painel');
            return;
        }

        $result = $treeModel->softDelete((int) $id, (int) $user['id']);
        if (!$result['soft_deleted'] && !empty($result['photo'])) {
            (new UploadService())->delete($result['photo'], UPLOAD_TREES);
        }

        AuditService::log($result['soft_deleted'] ? 'tree.soft_delete' : 'tree.force_delete', 'tree', (int) $id);
        StatsService::invalidateCache();
        $_SESSION['flash_success'] = $result['soft_deleted']
            ? 'Registro da árvore arquivado com segurança.'
            : 'Registro da árvore removido permanentemente.';
        $this->redirect('painel');
    }

    /**
     * Verifica se o usuário é o autor da árvore ou administrador
     */
    private function canManageTree(array $tree, ?array $user): bool
    {
        if (!$user) {
            return false;
        }
        return ((int) $tree['user_id'] === (int) $user['id']) || (($user['role'] ?? '') === 'admin');
    }

    /**
     * Extrai e normaliza os campos do formulário
     */
    private function extractFormData(Request $request): array
    {
        return [
            'species_id'   => (int) $request->input('species_id', 0),
            'status_id'    => (int) $request->input('status_id', 0),
            'latitude'     => trim((string) $request->input('latitude', '')),
            'longitude'    => trim((string) $request->input('longitude', '')),
            'address'      => trim((string) $request->input('address', '')),
            'size'         => trim((string) $request->input('size', '')),
            'age_approx'   => trim((string) ($request->input('age_approx') ?? '')),
            'observations' => trim((string) $request->input('observations', '')),
        ];
    }

    /**
     * Validações robustas dos dados da árvore (inclui limites geográficos e integridade FK)
     */
    private function validateTreeData(array $data): array
    {
        $validator = (new Validator())
            ->existsInTable('species_id', $data['species_id'], 'tree_species', 'Selecione uma espécie válida.')
            ->existsInTable('status_id', $data['status_id'], 'tree_status', 'Selecione um status de conservação válido.')
            ->latitude('latitude', $data['latitude'], 'Marque uma localização válida no mapa.')
            ->longitude('longitude', $data['longitude'], 'Marque uma localização válida no mapa.')
            ->in('size', $data['size'], ['Pequeno', 'Médio', 'Grande'], 'Porte informado inválido.')
            ->optionalIntRange('age_approx', $data['age_approx'], 0, 1000, 'Informe uma idade aproximada entre 0 e 1000 anos.')
            ->maxLength('address', $data['address'], 255, 'Endereço deve ter no máximo 255 caracteres.')
            ->maxLength('observations', $data['observations'], 2000, 'Observações devem ter no máximo 2000 caracteres.');

        return $validator->errors();
    }
}
