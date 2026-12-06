<?php
namespace GreenAir\Middleware;

use GreenAir\Core\Request;
use GreenAir\Core\Response;

/**
 * CsrfMiddleware — Valida tokens CSRF em requisições de mutação (POST, PUT, PATCH, DELETE)
 * Suporta campo oculto _csrf em formulários e header X-CSRF-TOKEN nas Ilhas React/API
 *
 * @package GreenAir\Middleware
 */
class CsrfMiddleware
{
    /**
     * Verifica o token CSRF da sessão com comparação em tempo constante
     */
    public function handle(Request $request): void
    {
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $token = (string) ($request->input('_csrf') ?? $request->header('X-CSRF-TOKEN') ?? '');
        $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');

        if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
            if ($request->wantsJson()) {
                Response::json([
                    'success' => false,
                    'message' => 'Sessão expirada ou token CSRF inválido. Recarregue a página.',
                ], 403);
            }

            $_SESSION['flash_error'] = 'Token de segurança expirado. Tente enviar novamente.';
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            if ($referer !== '' && str_starts_with($referer, BASE_URL)) {
                Response::redirect($referer);
            }
            Response::redirect('/');
        }
    }
}
