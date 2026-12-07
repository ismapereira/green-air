<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\PasswordReset;
use GreenAir\Models\User;
use GreenAir\Services\AuthService;
use GreenAir\Services\MailService;
use GreenAir\Services\RateLimitService;
use Database;

/**
 * AuthController — Login, registro, logout e recuperação segura de senha via SMTP
 *
 * @package GreenAir\Controllers
 */
class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Exibe formulário de login
     */
    public function loginForm(Request $request): void
    {
        if ($this->auth()) {
            $this->redirect('painel');
            return;
        }

        $this->view('auth.login', [
            'pageTitle' => 'Entrar — Green Air',
        ]);
    }

    /**
     * Processa o login
     */
    public function login(Request $request): void
    {
        $this->validateCsrf();

        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            $this->view('auth.login', [
                'pageTitle' => 'Entrar — Green Air',
                'error'     => 'Preencha e-mail e senha para continuar.',
                'old'       => ['email' => $email],
            ]);
            return;
        }

        $result = $this->authService->login($email, $password, $request->ip());
        if (!$result['success']) {
            $this->view('auth.login', [
                'pageTitle' => 'Entrar — Green Air',
                'error'     => $result['message'],
                'old'       => ['email' => $email],
            ]);
            return;
        }

        $redirect = $_SESSION['redirect_after_login'] ?? 'painel';
        unset($_SESSION['redirect_after_login']);
        $this->redirect($redirect);
    }

    /**
     * Exibe formulário de registro
     */
    public function registerForm(Request $request): void
    {
        if ($this->auth()) {
            $this->redirect('painel');
            return;
        }

        $this->view('auth.register', [
            'pageTitle' => 'Criar Conta — Green Air',
        ]);
    }

    /**
     * Processa o registro
     */
    public function register(Request $request): void
    {
        $this->validateCsrf();

        // Proteção anti-spam: no máximo 5 cadastros por IP em 60 minutos
        $limiter = new RateLimitService();
        $ip = $request->ip();
        if ($limiter->tooManyAttempts('register_ip', $ip, 5, 3600)) {
            $minutes = (int) ceil($limiter->availableIn('register_ip', $ip, 3600) / 60);
            $this->view('auth.register', [
                'pageTitle' => 'Criar Conta — Green Air',
                'error'     => "Muitas tentativas de cadastro a partir deste endereço. Aguarde {$minutes} minuto(s).",
                'old'       => [
                    'name'  => trim((string) $request->input('name', '')),
                    'email' => trim((string) $request->input('email', '')),
                ],
            ]);
            return;
        }

        $data = [
            'name'             => trim((string) $request->input('name', '')),
            'email'            => trim((string) $request->input('email', '')),
            'password'         => (string) $request->input('password', ''),
            'password_confirm' => (string) $request->input('password_confirm', ''),
        ];

        $result = $this->authService->register($data);
        if (!$result['success']) {
            $this->view('auth.register', [
                'pageTitle' => 'Criar Conta — Green Air',
                'error'     => $result['message'],
                'errors'    => $result['errors'] ?? [],
                'old'       => ['name' => $data['name'], 'email' => $data['email']],
            ]);
            return;
        }

        $limiter->hit('register_ip', $ip, 3600);
        $_SESSION['flash_success'] = 'Conta criada com sucesso! Bem-vindo ao Green Air.';
        $this->redirect('painel');
    }

    /**
     * Encerra a sessão do usuário
     */
    public function logout(Request $request): void
    {
        $this->authService->logout();
        $this->redirect('/');
    }

    /**
     * Formulário de solicitação de recuperação de senha (/esqueci-senha)
     */
    public function forgotForm(Request $request): void
    {
        if ($this->auth()) {
            $this->redirect('painel');
            return;
        }

        $this->view('auth.forgot', [
            'pageTitle' => 'Recuperar Senha — Green Air',
        ]);
    }

    /**
     * Envia link de recuperação via SMTP sem revelar se o e-mail existe (anti-enumeração)
     */
    public function sendResetLink(Request $request): void
    {
        $this->validateCsrf();
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $ip = $request->ip();

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->view('auth.forgot', [
                'pageTitle' => 'Recuperar Senha — Green Air',
                'error'     => 'Informe um endereço de e-mail válido.',
                'old'       => ['email' => $email],
            ]);
            return;
        }

        // Rate limiting por IP (5/15min) e por e-mail (3/15min) contra abuso de SMTP
        $limiter = new RateLimitService();
        $windowSec = 900; // 15 minutos

        if (
            $limiter->tooManyAttempts('forgot_ip', $ip, 5, $windowSec) ||
            $limiter->tooManyAttempts('forgot_email', $email, 3, $windowSec)
        ) {
            $waitSec = max(
                $limiter->availableIn('forgot_ip', $ip, $windowSec),
                $limiter->availableIn('forgot_email', $email, $windowSec)
            );
            $waitMin = max(1, (int) ceil($waitSec / 60));

            $this->view('auth.forgot', [
                'pageTitle' => 'Recuperar Senha — Green Air',
                'error'     => "Muitas solicitações de recuperação. Aguarde {$waitMin} minuto(s) e tente novamente.",
                'old'       => ['email' => $email],
            ]);
            return;
        }

        $limiter->hit('forgot_ip', $ip, $windowSec);
        $limiter->hit('forgot_email', $email, $windowSec);

        $user = (new User())->findByEmail($email);
        if ($user) {
            $resetModel = new PasswordReset();
            $resetModel->purgeExpired();
            $plainToken = $resetModel->createToken($email);
            $resetUrl = url('redefinir-senha/' . $plainToken);

            $mailer = new MailService();
            $mailer->sendPasswordReset($email, (string) $user['name'], $resetUrl);
        }

        // Mensagem neutra (impede enumeração de contas cadastradas)
        $_SESSION['flash_success'] = 'Se este e-mail estiver cadastrado, enviaremos um link de redefinição válido por 60 minutos.';
        $this->redirect('esqueci-senha');
    }

    /**
     * Formulário de redefinição de senha a partir do token (/redefinir-senha/{token})
     */
    public function resetForm(Request $request, string $token): void
    {
        if ($this->auth()) {
            $this->redirect('painel');
            return;
        }

        $record = (new PasswordReset())->findValidToken($token);
        if (!$record) {
            $_SESSION['flash_error'] = 'Link de redefinição inválido ou expirado. Solicite um novo link.';
            $this->redirect('esqueci-senha');
            return;
        }

        $this->view('auth.reset', [
            'pageTitle' => 'Nova Senha — Green Air',
            'token'     => $token,
            'email'     => $record['email'],
        ]);
    }

    /**
     * Valida token e atualiza a senha do usuário
     */
    public function resetPassword(Request $request, string $token): void
    {
        $this->validateCsrf();

        $resetModel = new PasswordReset();
        $record = $resetModel->findValidToken($token);
        if (!$record) {
            $_SESSION['flash_error'] = 'Link de redefinição inválido ou expirado. Solicite um novo link.';
            $this->redirect('esqueci-senha');
            return;
        }

        $password = (string) $request->input('password', '');
        $confirm  = (string) $request->input('password_confirm', '');
        $errors   = [];

        if (mb_strlen($password) < 6) {
            $errors['password'] = 'A nova senha deve ter pelo menos 6 caracteres.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'As senhas informadas não coincidem.';
        }

        if (!empty($errors)) {
            $this->view('auth.reset', [
                'pageTitle' => 'Nova Senha — Green Air',
                'token'     => $token,
                'email'     => $record['email'],
                'errors'    => $errors,
                'error'     => 'Corrija os campos abaixo para concluir.',
            ]);
            return;
        }

        $userModel = new User();
        $user = $userModel->findByEmail($record['email']);
        if ($user) {
            $userModel->updateProfile((int) $user['id'], ['password' => $password]);

            // Limpar eventual bloqueio de tentativas anteriores de login
            $db = Database::getConnection();
            $db->prepare("DELETE FROM login_attempts WHERE email = :email")
               ->execute(['email' => $record['email']]);
        }

        // Invalida o token imediatamente (uso único)
        $resetModel->deleteByEmail($record['email']);

        $_SESSION['flash_success'] = 'Senha redefinida com sucesso! Agora você já pode entrar.';
        $this->redirect('login');
    }
}
