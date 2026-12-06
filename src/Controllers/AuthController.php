<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Services\AuthService;

/**
 * AuthController — Login, registro e logout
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
        // Se já está logado, redirecionar para painel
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

        $email = trim($request->input('email', ''));
        $password = $request->input('password', '');

        // Validação básica
        if (empty($email) || empty($password)) {
            $this->view('auth.login', [
                'pageTitle' => 'Entrar — Green Air',
                'error'     => 'Preencha todos os campos.',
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

        // Redirecionar para URL salva ou painel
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

        $data = [
            'name'             => trim($request->input('name', '')),
            'email'            => trim($request->input('email', '')),
            'password'         => $request->input('password', ''),
            'password_confirm' => $request->input('password_confirm', ''),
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

        // Registro bem-sucedido — já logado automaticamente
        $this->redirect('painel');
    }

    /**
     * Logout
     */
    public function logout(Request $request): void
    {
        $this->authService->logout();
        $this->redirect('/');
    }
}
