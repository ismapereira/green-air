<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\EmailVerification;
use GreenAir\Models\PasswordReset;
use GreenAir\Models\User;
use GreenAir\Services\AuditService;
use GreenAir\Services\AuthService;
use GreenAir\Services\GoogleAuthService;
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
            'pageTitle'     => 'Entrar — Green Air',
            'googleEnabled' => (new GoogleAuthService())->isConfigured(),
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

        $googleEnabled = (new GoogleAuthService())->isConfigured();
        if ($email === '' || $password === '') {
            $this->view('auth.login', [
                'pageTitle'     => 'Entrar — Green Air',
                'error'         => 'Preencha e-mail e senha para continuar.',
                'old'           => ['email' => $email],
                'googleEnabled' => $googleEnabled,
            ]);
            return;
        }

        $result = $this->authService->login($email, $password, $request->ip());
        if (!$result['success']) {
            $this->view('auth.login', [
                'pageTitle'     => 'Entrar — Green Air',
                'error'         => $result['message'],
                'old'           => ['email' => $email],
                'googleEnabled' => $googleEnabled,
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
            'pageTitle'     => 'Criar Conta — Green Air',
            'googleEnabled' => (new GoogleAuthService())->isConfigured(),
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

        // Envia e-mail de confirmação com token SHA-256 (24h) caso tabela esteja disponível
        $flashMsg = 'Conta criada com sucesso! Bem-vindo ao Green Air.';
        $createdUser = $result['user'] ?? $this->auth();
        if (!empty($createdUser['id'])) {
            $verifModel = new EmailVerification();
            if ($verifModel->isAvailable()) {
                $verifModel->purgeExpired();
                $plainToken = $verifModel->createToken((int) $createdUser['id'], 24);
                if ($plainToken !== null) {
                    $sent = (new MailService())->sendEmailVerification(
                        (string) $createdUser['email'],
                        (string) $createdUser['name'],
                        url('verificar-email/' . $plainToken)
                    );
                    if ($sent) {
                        $flashMsg .= ' Enviamos um link de confirmação para o seu e-mail.';
                    }
                }
            }
        }

        $_SESSION['flash_success'] = $flashMsg;
        $this->redirect('painel');
    }

    /**
     * Inicia o fluxo OAuth 2.0 com o Google (/auth/google)
     */
    public function redirectToGoogle(Request $request): void
    {
        if ($this->auth()) {
            $this->redirect('painel');
            return;
        }

        $google = new GoogleAuthService();
        if (!$google->isConfigured()) {
            $_SESSION['flash_error'] = 'O login com Google não está configurado neste ambiente.';
            $this->redirect('login');
            return;
        }

        $state = bin2hex(random_bytes(32));
        $_SESSION['google_oauth_state'] = $state;
        $_SESSION['google_oauth_expires'] = time() + 600;

        header('Location: ' . $google->buildAuthorizationUrl($state));
        exit;
    }

    /**
     * Callback OAuth 2.0 do Google (/auth/google/callback) com validação de state anti-CSRF
     */
    public function handleGoogleCallback(Request $request): void
    {
        $errorParam = trim((string) $request->query('error', ''));
        if ($errorParam !== '') {
            $_SESSION['flash_error'] = 'Autenticação com o Google cancelada.';
            $this->redirect('login');
            return;
        }

        $receivedState = (string) $request->query('state', '');
        $expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
        $stateExpires  = (int) ($_SESSION['google_oauth_expires'] ?? 0);
        unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_expires']);

        if ($stateExpires < time() || !GoogleAuthService::validateState($receivedState, $expectedState)) {
            $_SESSION['flash_error'] = 'Sessão de autenticação expirada ou inválida. Tente entrar novamente com o Google.';
            $this->redirect('login');
            return;
        }

        $code = trim((string) $request->query('code', ''));
        $google = new GoogleAuthService();
        $profile = $google->fetchUserProfile($code);

        if (!$profile) {
            $_SESSION['flash_error'] = 'Não foi possível validar sua conta Google neste momento. Tente novamente.';
            $this->redirect('login');
            return;
        }

        $result = $this->authService->authenticateWithGoogle($profile);
        if (!$result['success']) {
            $_SESSION['flash_error'] = $result['message'];
            $this->redirect('login');
            return;
        }

        if (!empty($result['is_new']) && !empty($result['user']['id'])) {
            AuditService::log('user.google_signup', 'user', (int) $result['user']['id']);
        }

        $_SESSION['flash_success'] = $result['message'];
        $redirect = $_SESSION['redirect_after_login'] ?? 'painel';
        unset($_SESSION['redirect_after_login']);
        $this->redirect($redirect);
    }

    /**
     * Confirma o endereço de e-mail a partir do token SHA-256 de uso único (/verificar-email/{token})
     */
    public function verifyEmail(Request $request, string $token): void
    {
        $verifModel = new EmailVerification();
        $userId = $verifModel->consumeValidToken($token);

        if ($userId === null) {
            $_SESSION['flash_error'] = 'Link de confirmação inválido ou expirado. Solicite um novo envio no seu painel.';
            $this->redirect($this->auth() ? 'painel' : 'login');
            return;
        }

        (new User())->markEmailVerified($userId);

        // Atualiza a sessão imediatamente caso o usuário já esteja logado
        $current = $this->auth();
        if ($current && (int) $current['id'] === $userId) {
            $this->authService->refreshSession($userId);
        }

        $_SESSION['flash_success'] = 'E-mail confirmado com sucesso! Obrigado por verificar sua conta de guardião.';
        $this->redirect($this->auth() ? 'painel' : 'login');
    }

    /**
     * Reenvia e-mail de confirmação para o usuário logado (protegido por Auth + CSRF + RateLimitMiddleware)
     */
    public function resendVerification(Request $request): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        if (!$user) {
            $this->redirect('login');
            return;
        }

        $userModel = new User();
        $fresh = $userModel->findWithLevel((int) $user['id']);
        if (!$fresh || $userModel->isUserEmailVerified($fresh)) {
            $this->authService->refreshSession((int) $user['id']);
            $_SESSION['flash_success'] = 'Seu e-mail já está confirmado!';
            $this->redirect('painel');
            return;
        }

        $verifModel = new EmailVerification();
        $plainToken = $verifModel->createToken((int) $fresh['id'], 24);
        if ($plainToken === null) {
            $_SESSION['flash_error'] = 'Tabela de verificação indisponível. Aplique as migrations em /admin/sistema.';
            $this->redirect('painel');
            return;
        }

        $sent = (new MailService())->sendEmailVerification(
            (string) $fresh['email'],
            (string) $fresh['name'],
            url('verificar-email/' . $plainToken)
        );

        if ($sent) {
            $_SESSION['flash_success'] = 'Enviamos um novo link de confirmação para ' . $fresh['email'] . '. Verifique também sua caixa de spam.';
        } else {
            $_SESSION['flash_error'] = 'Não foi possível enviar o e-mail agora. Configure BREVO_API_KEY, RESEND_API_KEY ou SMTP no .env.';
        }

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

        // Rate limiting atômico por IP (5/15min) e por e-mail (3/15min) contra abuso de SMTP
        $limiter = new RateLimitService();
        $windowSec = 900; // 15 minutos

        $ipCheck = $limiter->attempt('forgot_ip', $ip, 5, $windowSec);
        $emailCheck = $ipCheck['allowed']
            ? $limiter->attempt('forgot_email', $email, 3, $windowSec)
            : ['allowed' => false, 'retry_after' => $ipCheck['retry_after']];

        if (!$ipCheck['allowed'] || !$emailCheck['allowed']) {
            $waitSec = max((int) $ipCheck['retry_after'], (int) $emailCheck['retry_after']);
            $waitMin = max(1, (int) ceil($waitSec / 60));

            $this->view('auth.forgot', [
                'pageTitle' => 'Recuperar Senha — Green Air',
                'error'     => "Muitas solicitações de recuperação. Aguarde {$waitMin} minuto(s) e tente novamente.",
                'old'       => ['email' => $email],
            ]);
            return;
        }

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
