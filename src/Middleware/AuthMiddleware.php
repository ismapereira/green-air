<?php
namespace GreenAir\Middleware;

use GreenAir\Core\Request;
use GreenAir\Core\Response;

/**
 * AuthMiddleware — Bloqueia acesso a rotas protegidas
 * Redireciona para login se o usuário não está autenticado
 * 
 * @package GreenAir\Middleware
 */
class AuthMiddleware
{
    /**
     * Verifica se o usuário está autenticado
     * 
     * @param Request $request Objeto da requisição
     */
    public function handle(Request $request): void
    {
        if (!isset($_SESSION['user']['id'])) {
            // Salvar URL de destino para redirecionar após login
            $_SESSION['redirect_after_login'] = $request->uri();

            // Se espera JSON, retornar erro 401
            if ($request->wantsJson()) {
                Response::json(['success' => false, 'message' => 'Autenticação necessária.'], 401);
            }

            // Redirecionar para login
            Response::redirect('login');
        }
    }
}
