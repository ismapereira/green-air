<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Services\AuditService;
use Database;
use PDO;

/**
 * AdminUsersController — Gestão de usuários com busca e paginação corrigidas (GET query)
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminUsersController extends Controller
{
    /**
     * Lista usuários paginados com busca funcional por nome ou e-mail
     */
    public function index(Request $request): void
    {
        $db = Database::getConnection();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', 'all'));

        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(u.name LIKE :search1 OR u.email LIKE :search2)';
            $params['search1'] = "%{$search}%";
            $params['search2'] = "%{$search}%";
        }
        if (in_array($roleFilter, ['user', 'moderator', 'admin'], true)) {
            $conditions[] = 'u.role = :role';
            $params['role'] = $roleFilter;
        }

        $where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $db->prepare("SELECT COUNT(*) FROM users u {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));

        $sql = "SELECT u.*, ul.name AS level_name,
                       (SELECT COUNT(*) FROM trees WHERE user_id = u.id) AS tree_count
                FROM users u
                JOIN user_levels ul ON u.level_id = ul.id
                {$where}
                ORDER BY u.created_at DESC
                LIMIT :lim OFFSET :off";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll();

        $this->view('admin.users.index', [
            'pageTitle'  => 'Usuários — Admin Green Air',
            'users'      => $users,
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'search'     => $search,
            'roleFilter' => $roleFilter,
        ], 'admin');
    }

    /**
     * Atualiza o cargo (role) de um usuário
     */
    public function updateRole(Request $request, string $id): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $db = Database::getConnection();

        $newRole = (string) $request->input('role', '');
        if (!in_array($newRole, ['user', 'moderator', 'admin'], true)) {
            $_SESSION['flash_error'] = 'Cargo inválido.';
            $this->redirect('admin/usuarios');
            return;
        }

        if ((int) $id === (int) $admin['id']) {
            $_SESSION['flash_error'] = 'Você não pode alterar seu próprio cargo.';
            $this->redirect('admin/usuarios');
            return;
        }

        $stmt = $db->prepare("UPDATE users SET role = :role WHERE id = :id");
        $stmt->execute(['role' => $newRole, 'id' => (int) $id]);

        AuditService::log('user.role_change', 'user', (int) $id, [
            'new_role' => $newRole,
        ]);

        $_SESSION['flash_success'] = 'Cargo do usuário atualizado com sucesso.';
        $this->redirect('admin/usuarios');
    }
}
