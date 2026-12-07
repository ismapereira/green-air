<?php
namespace GreenAir\Models;

use PDO;

/**
 * Model de Usuários — Autenticação, perfil e contribuições
 * 
 * @package GreenAir\Models
 */
class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password', 'photo', 'role', 'level_id', 'points'];

    /**
     * Busca um usuário pelo e-mail
     * 
     * @param string $email E-mail do usuário
     * @return array|null Dados do usuário ou null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne(
            "SELECT u.*, ul.name AS level_name
             FROM users u
             JOIN user_levels ul ON u.level_id = ul.id
             WHERE u.email = :email LIMIT 1",
            ['email' => $email]
        );
    }

    /**
     * Busca um usuário pelo ID com nome do nível
     */
    public function findWithLevel(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT u.*, ul.name AS level_name
             FROM users u
             JOIN user_levels ul ON u.level_id = ul.id
             WHERE u.id = :id LIMIT 1",
            ['id' => $id]
        );
    }

    /**
     * Cria um novo usuário
     * 
     * @param array $data Dados do usuário (name, email, password)
     * @return int|false ID do novo usuário ou false em caso de erro
     */
    public function create(array $data): int|false
    {
        $sql = "INSERT INTO users (name, email, password, level_id) 
                VALUES (:name, :email, :password, 1)";
        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_BCRYPT),
        ]);
        return $success ? (int) $this->db->lastInsertId() : false;
    }

    /**
     * Atualiza dados do perfil
     * 
     * @param int $id ID do usuário
     * @param array $data Campos a atualizar
     * @return bool Sucesso
     */
    public function updateProfile(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        if (isset($data['name'])) {
            $fields[] = 'name = :name';
            $params['name'] = $data['name'];
        }
        if (isset($data['email'])) {
            $fields[] = 'email = :email';
            $params['email'] = $data['email'];
        }
        if (isset($data['photo'])) {
            $fields[] = 'photo = :photo';
            $params['photo'] = $data['photo'];
        }
        if (isset($data['password'])) {
            $fields[] = 'password = :password';
            $params['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        if (empty($fields)) return false;

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        return $this->execute($sql, $params);
    }

    /**
     * Adiciona pontos ao usuário e verifica promoção de nível
     * 
     * @param int $id ID do usuário
     * @param int $points Pontos a adicionar
     * @return bool Sucesso
     */
    public function addPoints(int $id, int $points): bool
    {
        // Adicionar pontos
        $this->execute(
            "UPDATE users SET points = points + :points WHERE id = :id",
            ['points' => $points, 'id' => $id]
        );

        // Verificar promoção de nível
        $user = $this->findById($id);
        if (!$user) return false;

        $newLevel = $this->fetchOne(
            "SELECT id FROM user_levels 
             WHERE min_points <= :points 
             ORDER BY min_points DESC LIMIT 1",
            ['points' => $user['points']]
        );

        if ($newLevel && $newLevel['id'] !== $user['level_id']) {
            $this->execute(
                "UPDATE users SET level_id = :level_id WHERE id = :id",
                ['level_id' => $newLevel['id'], 'id' => $id]
            );
        }

        return true;
    }

    /**
     * Verifica se o e-mail já está em uso (excluindo um ID específico)
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) AS total FROM users WHERE email = :email";
        $params = ['email' => $email];
        if ($excludeId) {
            $sql .= " AND id != :id";
            $params['id'] = $excludeId;
        }
        $result = $this->fetchOne($sql, $params);
        return (int) ($result['total'] ?? 0) > 0;
    }

    /**
     * Conta as árvores ativas de um usuário
     */
    public function countTrees(int $userId): int
    {
        $active = (new Tree())->activeClause('');
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM trees WHERE user_id = :id AND {$active}",
            ['id' => $userId]
        );
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Retorna árvores ativas de um usuário com paginação
     */
    public function getUserTrees(int $userId, int $limit = 20, int $offset = 0): array
    {
        $active = (new Tree())->activeClause('t');
        $sql = "SELECT t.*, 
                    ts.name AS species_name, 
                    tst.name AS status_name
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                WHERE t.user_id = :user_id AND {$active}
                ORDER BY t.created_at DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
