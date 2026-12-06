<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Services\StatsService;
use Database;

/**
 * AdminStatusController — CRUD de status de conservação (layout admin unificado)
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminStatusController extends Controller
{
    public function index(Request $request): void
    {
        $db = Database::getConnection();
        $statuses = $db->query(
            "SELECT tst.*, COUNT(t.id) AS tree_count
             FROM tree_status tst
             LEFT JOIN trees t ON tst.id = t.status_id
             GROUP BY tst.id
             ORDER BY tst.name ASC"
        )->fetchAll();

        $this->view('admin.status.index', [
            'pageTitle' => 'Status de Conservação — Admin Green Air',
            'statuses'  => $statuses,
        ], 'admin');
    }

    public function store(Request $request): void
    {
        $this->validateCsrf();
        $db = Database::getConnection();

        $name = trim((string) $request->input('name', ''));
        $description = trim((string) $request->input('description', ''));

        if ($name === '') {
            $_SESSION['flash_error'] = 'O nome do status é obrigatório.';
            $this->redirect('admin/status');
            return;
        }

        $exists = $db->prepare("SELECT id FROM tree_status WHERE name = :n");
        $exists->execute(['n' => $name]);
        if ($exists->fetch()) {
            $_SESSION['flash_error'] = 'Já existe um status com este nome.';
            $this->redirect('admin/status');
            return;
        }

        $db->prepare("INSERT INTO tree_status (name, description) VALUES (:name, :desc)")->execute([
            'name' => $name,
            'desc' => $description ?: null,
        ]);

        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Status de conservação adicionado.';
        $this->redirect('admin/status');
    }

    public function update(Request $request, string $id): void
    {
        $this->validateCsrf();
        $db = Database::getConnection();

        $name = trim((string) $request->input('name', ''));
        $description = trim((string) $request->input('description', ''));

        if ($name === '') {
            $_SESSION['flash_error'] = 'O nome do status é obrigatório.';
            $this->redirect('admin/status');
            return;
        }

        $db->prepare("UPDATE tree_status SET name = :name, description = :desc WHERE id = :id")->execute([
            'name' => $name,
            'desc' => $description ?: null,
            'id'   => (int) $id,
        ]);

        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Status atualizado com sucesso.';
        $this->redirect('admin/status');
    }

    public function delete(Request $request, string $id): void
    {
        $this->validateCsrf();
        $db = Database::getConnection();

        $count = $db->prepare("SELECT COUNT(*) FROM trees WHERE status_id = :id");
        $count->execute(['id' => (int) $id]);
        $total = (int) $count->fetchColumn();

        if ($total > 0) {
            $_SESSION['flash_error'] = "Não é possível excluir: {$total} árvore(s) vinculada(s) a este status.";
            $this->redirect('admin/status');
            return;
        }

        $db->prepare("DELETE FROM tree_status WHERE id = :id")->execute(['id' => (int) $id]);
        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Status removido com sucesso.';
        $this->redirect('admin/status');
    }
}
