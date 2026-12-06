<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Models\Tree;
use GreenAir\Services\StatsService;
use GreenAir\Services\UploadService;
use Database;
use PDO;

/**
 * AdminTreesController — Gestão administrativa de árvores com busca, paginação real e limpeza de mídia
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminTreesController extends Controller
{
    /**
     * Lista todas as árvores com busca e paginação funcional (GET query)
     */
    public function index(Request $request): void
    {
        $db = Database::getConnection();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        $search = trim((string) $request->query('search', ''));

        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE ts.name LIKE :q1 OR t.address LIKE :q2 OR u.name LIKE :q3';
            $params['q1'] = "%{$search}%";
            $params['q2'] = "%{$search}%";
            $params['q3'] = "%{$search}%";
        }

        $countSql = "SELECT COUNT(*) FROM trees t
                     JOIN tree_species ts ON t.species_id = ts.id
                     JOIN users u ON t.user_id = u.id
                     {$where}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));

        $sql = "SELECT t.*, ts.name AS species_name, tst.name AS status_name, u.name AS user_name
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                JOIN users u ON t.user_id = u.id
                {$where}
                ORDER BY t.created_at DESC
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
            'pageTitle'  => 'Árvores — Admin Green Air',
            'trees'      => $trees,
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'search'     => $search,
        ], 'admin');
    }

    /**
     * Exclui uma árvore e remove também sua foto física em disco
     */
    public function delete(Request $request, string $id): void
    {
        $this->validateCsrf();
        $treeModel = new Tree();
        $photo = $treeModel->deleteWithRelations((int) $id);

        if ($photo) {
            (new UploadService())->delete($photo, UPLOAD_TREES);
        }

        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Árvore e arquivo de foto removidos com sucesso.';
        $this->redirect('admin/arvores');
    }
}
