<?php
namespace GreenAir\Services;

use GreenAir\Models\User;
use Database;

/**
 * AuthService — Lógica de autenticação e segurança
 * Login, registro, rate limiting, sessão
 * 
 * @package GreenAir\Services
 */
class AuthService
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Tenta autenticar um usuário
     * 
     * @param string $email E-mail
     * @param string $password Senha em texto plano
     * @param string $ip IP do cliente (para rate limiting)
     * @return array ['success' => bool, 'message' => string, 'user' => ?array]
     */
    public function login(string $email, string $password, string $ip): array
    {
        // Verificar rate limiting
        if ($this->isLocked($email, $ip)) {
            return [
                'success' => false,
                'message' => 'Muitas tentativas de login. Aguarde ' . LOGIN_LOCKOUT_MINUTES . ' minutos.',
            ];
        }

        $user = $this->userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            // Registrar tentativa falhada
            $this->logAttempt($email, $ip);
            return [
                'success' => false,
                'message' => 'E-mail ou senha incorretos.',
            ];
        }

        // Login bem-sucedido — limpar tentativas e criar sessão
        $this->clearAttempts($email, $ip);
        $this->createSession($user);

        return [
            'success' => true,
            'message' => 'Login realizado com sucesso!',
            'user'    => $user,
        ];
    }

    /**
     * Registra um novo usuário
     * 
     * @param array $data Dados do formulário (name, email, password, password_confirm)
     * @return array ['success' => bool, 'message' => string, 'errors' => ?array]
     */
    public function register(array $data): array
    {
        $errors = $this->validateRegistration($data);
        if (!empty($errors)) {
            return ['success' => false, 'message' => 'Corrija os erros abaixo.', 'errors' => $errors];
        }

        // Verificar se o e-mail já existe
        if ($this->userModel->emailExists($data['email'])) {
            return ['success' => false, 'message' => 'Este e-mail já está em uso.', 'errors' => ['email' => 'E-mail já cadastrado.']];
        }

        // Criar usuário
        $userId = $this->userModel->create($data);
        if (!$userId) {
            return ['success' => false, 'message' => 'Erro ao criar conta. Tente novamente.'];
        }

        // Logar automaticamente após registro
        $user = $this->userModel->findWithLevel($userId);
        $this->createSession($user);

        return ['success' => true, 'message' => 'Conta criada com sucesso! Bem-vindo ao Green Air.'];
    }

    /**
     * Encerra a sessão do usuário
     */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /**
     * Retorna o usuário logado ou null
     */
    public function currentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Verifica se há um usuário logado
     */
    public function isAuthenticated(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    /**
     * Atualiza os dados do usuário na sessão
     */
    public function refreshSession(int $userId): void
    {
        $user = $this->userModel->findWithLevel($userId);
        if ($user) {
            $this->createSession($user);
        }
    }

    // ============================================================
    // Métodos privados
    // ============================================================

    /**
     * Cria a sessão do usuário
     */
    private function createSession(array $user): void
    {
        // Regenerar ID da sessão para prevenir session fixation
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'         => $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'photo'      => $user['photo'],
            'role'       => $user['role'],
            'level_name' => $user['level_name'] ?? 'Bronze',
            'points'     => $user['points'],
        ];
    }

    /**
     * Valida os dados de registro
     */
    private function validateRegistration(array $data): array
    {
        $errors = [];

        if (empty($data['name']) || mb_strlen($data['name']) < 3) {
            $errors['name'] = 'Nome deve ter pelo menos 3 caracteres.';
        }
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Informe um e-mail válido.';
        }
        if (empty($data['password']) || mb_strlen($data['password']) < 6) {
            $errors['password'] = 'Senha deve ter pelo menos 6 caracteres.';
        }
        if (($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
            $errors['password_confirm'] = 'As senhas não coincidem.';
        }

        return $errors;
    }

    /**
     * Verifica se o e-mail/IP está bloqueado por muitas tentativas
     */
    private function isLocked(string $email, string $ip): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT COUNT(*) AS total FROM login_attempts
             WHERE (email = :email OR ip_address = :ip)
             AND attempted_at > DATE_SUB(NOW(), INTERVAL :minutes MINUTE)"
        );
        $stmt->execute([
            'email'   => $email,
            'ip'      => $ip,
            'minutes' => LOGIN_LOCKOUT_MINUTES,
        ]);
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0) >= LOGIN_MAX_ATTEMPTS;
    }

    /**
     * Registra uma tentativa de login falhada
     */
    private function logAttempt(string $email, string $ip): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip)"
        );
        $stmt->execute(['email' => $email, 'ip' => $ip]);
    }

    /**
     * Limpa tentativas de login após sucesso
     */
    private function clearAttempts(string $email, string $ip): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "DELETE FROM login_attempts WHERE email = :email OR ip_address = :ip"
        );
        $stmt->execute(['email' => $email, 'ip' => $ip]);
    }
}
