<?php
namespace GreenAir\Middleware;

use GreenAir\Core\Request;
use GreenAir\Core\Response;

/**
 * VerifiedMiddleware — Gate configurável de verificação de e-mail
 * Ativo apenas quando REQUIRE_EMAIL_VERIFICATION=true no .env (modo suave por padrão).
 * Contas de administradores e contas vinculadas via Google são consideradas verificadas.
 *
 * @package GreenAir\Middleware
 */
class VerifiedMiddleware
{
    public function handle(Request $request): void
    {
        if (!defined('REQUIRE_EMAIL_VERIFICATION') || !REQUIRE_EMAIL_VERIFICATION) {
            return;
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            return;
        }

        // Administradores e usuários já verificados têm acesso livre
        if (($user['role'] ?? '') === 'admin' || !empty($user['email_verified'])) {
            return;
        }

        if ($request->wantsJson()) {
            Response::json([
                'success' => false,
                'message' => 'Confirme seu e-mail no painel antes de realizar esta ação.',
            ], 403);
        }

        $_SESSION['flash_error'] = 'Confirme seu endereço de e-mail para liberar cadastros e colaborações (use o botão no painel para reenviar o link).';
        Response::redirect('painel');
    }
}
