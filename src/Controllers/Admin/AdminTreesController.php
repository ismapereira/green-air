<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeHistory;
use GreenAir\Services\AuditService;
use GreenAir\Services\StatsService;
use GreenAir\Services\UploadService;
use Database;
use PDO;

/**
 * AdminTreesController — Gestão administrativa de árvores com soft-delete (lixeira),
 * restauração, exclusão definitiva e registro completo em trilha de auditoria
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminTreesController extends Controller
{
    /**
     * Lista árvores ativas ou arquivadas (lixeira) com busca e paginação
     */
    public function index(Request $request): void
    {
        $db = Database::getConnection();
        $treeModel = new Tree();
        $hasSoftDelete = $treeModel->hasSoftDelete();

        $viewTab = (string) $request->query('view', 'active');
        $showTrash = $hasSoftDelete && $viewTab === 'trash';

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        $search = trim((string) $request->query('search', ''));

        $conditions = [];
        $params = [];

        if ($hasSoftDelete) {
            $conditions[] = $showTrash ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL';
        }

        if ($search !== '') {
            $conditions[] = '(ts.name LIKE :q1 OR t.address LIKE :q2 OR u.name LIKE :q3)';
            $params['q1'] = "%{$search}%";
            $params['q2'] = "%{$search}%";
            $params['q3'] = "%{$search}%";
        }

        $where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countSql = "SELECT COUNT(*) FROM trees t
                     JOIN tree_species ts ON t.species_id = ts.id
                     JOIN users u ON t.user_id = u.id
                     {$where}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));

        $trashCount = $hasSoftDelete
            ? (int) $db->query("SELECT COUNT(*) FROM trees WHERE deleted_at IS NOT NULL")->fetchColumn()
            : 0;

        $orderBy = $showTrash ? 't.deleted_at DESC' : 't.created_at DESC';

        $sql = "SELECT t.*, ts.name AS species_name, tst.name AS status_name, u.name AS user_name
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                JOIN users u ON t.user_id = u.id
                {$where}
                ORDER BY {$orderBy}
                LIMIT :lim OFFSET :off";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $trees = $stmt->fetchAll();

        $this->view('admin.trees.index', [
            'pageTitle'     => 'Árvores — Admin Green Air',
            'trees'         => $trees,
            'total'         => $total,
            'page'          => $page,
            'totalPages'    => $totalPages,
            'search'        => $search,
            'showTrash'     => $showTrash,
            'trashCount'    => $trashCount,
            'hasSoftDelete' => $hasSoftDelete,
        ], 'admin');
    }

    /**
     * Arquiva (soft-delete) uma árvore na lixeira ou exclui permanentemente se não migrado
     */
    public function delete(Request $request, string $id): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $treeId = (int) $id;
        $treeModel = new Tree();
        $snapshot = $treeModel->findWithDetails($treeId, true);

        $result = $treeModel->softDelete($treeId, (int) ($admin['id'] ?? 0));

        if ($result['soft_deleted']) {
            AuditService::log('tree.soft_delete', 'tree', $treeId, [
                'species' => $snapshot['species_name'] ?? null,
                'address' => $snapshot['address'] ?? null,
            ]);
            $_SESSION['flash_success'] = 'Árvore arquivada na lixeira. Você pode restaurá-la quando desejar.';
        } else {
            if (!empty($result['photo'])) {
                (new UploadService())->delete($result['photo'], UPLOAD_TREES);
            }
            AuditService::log('tree.force_delete', 'tree', $treeId, [
                'species' => $snapshot['species_name'] ?? null,
            ]);
            $_SESSION['flash_success'] = 'Árvore e arquivo de foto removidos com sucesso.';
        }

        StatsService::invalidateCache();
        $this->redirect('admin/arvores');
    }

    /**
     * Restaura uma árvore arquivada na lixeira
     */
    public function restore(Request $request, string $id): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $treeId = (int) $id;
        $treeModel = new Tree();

        if ($treeModel->restore($treeId)) {
            (new TreeHistory())->record($treeId, (int) ($admin['id'] ?? 0), 'restored', null, null, 'Registro restaurado pela curadoria administrativa.');
            AuditService::log('tree.restore', 'tree', $treeId);
            StatsService::invalidateCache();
            $_SESSION['flash_success'] = 'Árvore ' . specimen_code($treeId) . ' restaurada ao atlas público.';
        } else {
            $_SESSION['flash_error'] = 'Não foi possível restaurar esta árvore.';
        }

        $this->redirect('admin/arvores?view=trash');
    }

    /**
     * Exclusão definitiva da lixeira (apaga banco + foto + thumbnail em disco)
     */
    public function forceDelete(Request $request, string $id): void
    {
        $this->validateCsrf();
        $treeId = (int) $id;
        $treeModel = new Tree();
        $snapshot = $treeModel->findWithDetails($treeId, true);
        $photo = $treeModel->deleteWithRelations($treeId);

        if ($photo) {
            (new UploadService())->delete($photo, UPLOAD_TREES);
        }

        AuditService::log('tree.force_delete', 'tree', $treeId, [
            'species' => $snapshot['species_name'] ?? null,
            'address' => $snapshot['address'] ?? null,
        ]);

        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Árvore e mídias removidas permanentemente.';
        $this->redirect('admin/arvores?view=trash');
    }
}
