<?php
namespace GreenAir\Middleware;

use GreenAir\Core\Request;
use GreenAir\Core\Response;

/**
 * AdminMiddleware — Bloqueia acesso a rotas administrativas
 * Redireciona para o painel se o usuário não for admin
 * 
 * @package GreenAir\Middleware
 */
class AdminMiddleware
{
    /**
     * Verifica se o usuário autenticado possui role admin
     * 
     * @param Request $request Objeto da requisição
     */
    public function handle(Request $request): void
    {
        $role = $_SESSION['user']['role'] ?? '';

        if ($role !== 'admin') {
            // Se espera JSON, retornar 403
            if ($request->wantsJson()) {
                Response::json(['success' => false, 'message' => 'Acesso negado.'], 403);
            }

            $_SESSION['flash_error'] = 'Acesso restrito a administradores.';
            Response::redirect('painel');
        }
    }
}
