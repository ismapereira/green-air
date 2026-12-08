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
    protected array $fillable = ['name', 'email', 'google_id', 'email_verified_at', 'password', 'photo', 'role', 'level_id', 'points'];

    private static ?bool $hasGoogleIdCol = null;
    private static ?bool $hasEmailVerifiedCol = null;

    /**
     * Verifica se a coluna users.google_id já existe no banco
     */
    public function hasGoogleColumn(): bool
    {
        if (self::$hasGoogleIdCol !== null) {
            return self::$hasGoogleIdCol;
        }
        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM users LIKE 'google_id'");
            self::$hasGoogleIdCol = (bool) $stmt->fetchColumn();
        } catch (\Throwable) {
            self::$hasGoogleIdCol = false;
        }
        return self::$hasGoogleIdCol;
    }

    /**
     * Verifica se a coluna users.email_verified_at já existe no banco
     */
    public function hasEmailVerifiedColumn(): bool
    {
        if (self::$hasEmailVerifiedCol !== null) {
            return self::$hasEmailVerifiedCol;
        }
        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM users LIKE 'email_verified_at'");
            self::$hasEmailVerifiedCol = (bool) $stmt->fetchColumn();
        } catch (\Throwable) {
            self::$hasEmailVerifiedCol = false;
        }
        return self::$hasEmailVerifiedCol;
    }

    /**
     * Busca usuário pelo identificador único do Google (OpenID sub)
     */
    public function findByGoogleId(string $googleId): ?array
    {
        if (!$this->hasGoogleColumn() || trim($googleId) === '') {
            return null;
        }
        return $this->fetchOne(
            "SELECT u.*, ul.name AS level_name
             FROM users u
             JOIN user_levels ul ON u.level_id = ul.id
             WHERE u.google_id = :gid LIMIT 1",
            ['gid' => trim($googleId)]
        );
    }

    /**
     * Cria conta nova autenticada via Google OAuth (e-mail já verificado + senha aleatória forte)
     */
    public function createFromGoogle(string $name, string $email, string $googleId): int|false
    {
        $randomPass = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);

        if ($this->hasGoogleColumn() && $this->hasEmailVerifiedColumn()) {
            $sql = "INSERT INTO users (name, email, google_id, email_verified_at, password, level_id)
                    VALUES (:name, :email, :gid, NOW(), :password, 1)";
            $stmt = $this->db->prepare($sql);
            $ok = $stmt->execute([
                'name'     => mb_substr($name, 0, 100),
                'email'    => mb_strtolower(trim($email)),
                'gid'      => mb_substr($googleId, 0, 64),
                'password' => $randomPass,
            ]);
            return $ok ? (int) $this->db->lastInsertId() : false;
        }

        // Fallback gracioso caso a migration v5.2 ainda não tenha rodado
        return $this->create([
            'name'     => mb_substr($name, 0, 100),
            'email'    => mb_strtolower(trim($email)),
            'password' => bin2hex(random_bytes(16)),
        ]);
    }

    /**
     * Vincula google_id a uma conta existente com e-mail confirmado e marca como verificado
     */
    public function linkGoogleAccount(int $userId, string $googleId): bool
    {
        if (!$this->hasGoogleColumn()) {
            return false;
        }
        if ($this->hasEmailVerifiedColumn()) {
            return $this->execute(
                "UPDATE users
                 SET google_id = :gid, email_verified_at = COALESCE(email_verified_at, NOW())
                 WHERE id = :id",
                ['gid' => mb_substr($googleId, 0, 64), 'id' => $userId]
            );
        }
        return $this->execute(
            "UPDATE users SET google_id = :gid WHERE id = :id",
            ['gid' => mb_substr($googleId, 0, 64), 'id' => $userId]
        );
    }

    /**
     * Marca o endereço de e-mail do usuário como verificado
     */
    public function markEmailVerified(int $userId): bool
    {
        if (!$this->hasEmailVerifiedColumn()) {
            return true;
        }
        return $this->execute(
            "UPDATE users SET email_verified_at = NOW() WHERE id = :id",
            ['id' => $userId]
        );
    }

    /**
     * Informa se o registro de usuário possui e-mail confirmado (true por padrão antes da migration)
     */
    public function isUserEmailVerified(array $user): bool
    {
        if (!$this->hasEmailVerifiedColumn()) {
            return true;
        }
        return !empty($user['email_verified_at']);
    }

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
