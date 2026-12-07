<?php
namespace GreenAir\Middleware;

use GreenAir\Core\Request;
use GreenAir\Core\Response;
use GreenAir\Services\RateLimitService;

/**
 * RateLimitMiddleware — Middleware declarativo parametrizável para controle de taxa em rotas
 * Uso no Router: 'rate:<bucket>,<maxAttempts>,<windowSeconds>[,ip|user]'
 * Ex.: 'rate:tree_suggestion,10,3600,user' ou 'rate:species_ai,15,3600,user'
 *
 * @package GreenAir\Middleware
 */
class RateLimitMiddleware
{
    public function handle(Request $request, string $params = ''): void
    {
        $parts = array_map('trim', explode(',', $params));
        $bucket        = $parts[0] ?? 'default';
        $maxAttempts   = max(1, (int) ($parts[1] ?? 60));
        $windowSeconds = max(1, (int) ($parts[2] ?? 60));
        $scope         = strtolower($parts[3] ?? 'ip');

        // Define chave por usuário autenticado ou endereço IP
        if ($scope === 'user' && !empty($_SESSION['user']['id'])) {
            $identifier = 'user_' . (int) $_SESSION['user']['id'];
        } else {
            $identifier = 'ip_' . $request->ip();
        }

        $limiter = new RateLimitService();
        $result = $limiter->attempt($bucket, $identifier, $maxAttempts, $windowSeconds);

        if (!$result['allowed']) {
            $retryAfter = (int) $result['retry_after'];
            header('Retry-After: ' . $retryAfter);
            header('X-RateLimit-Limit: ' . $maxAttempts);
            header('X-RateLimit-Remaining: 0');

            if ($request->wantsJson()) {
                Response::json([
                    'success'     => false,
                    'message'     => 'Muitas requisições em sequência. Aguarde alguns instantes e tente novamente.',
                    'retry_after' => $retryAfter,
                ], 429);
            }

            $waitMin = max(1, (int) ceil($retryAfter / 60));
            $_SESSION['flash_error'] = "Limite de solicitações atingido. Aguarde {$waitMin} minuto(s) e tente novamente.";
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            if ($referer !== '' && str_starts_with($referer, BASE_URL)) {
                Response::redirect($referer);
            }
            Response::redirect('/');
        }
    }
}
