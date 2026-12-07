<?php
namespace GreenAir\Services;

/**
 * RateLimitService — Limitador de taxa por janela deslizante baseado em arquivo
 * Armazena contadores isolados em storage/cache/ratelimit/ (independente do cache de estatísticas)
 * Utiliza hash SHA-256 na chave para não expor IPs ou e-mails em nomes de arquivo
 *
 * @package GreenAir\Services
 */
class RateLimitService
{
    private CacheService $store;

    public function __construct(?string $directory = null)
    {
        $dir = $directory ?? (STORAGE_PATH . '/cache/ratelimit');
        $this->store = new CacheService($dir);
    }

    /**
     * Verifica se o identificador excedeu o máximo de tentativas na janela informada
     */
    public function tooManyAttempts(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): bool
    {
        $hits = $this->activeHits($bucket, $identifier, $windowSeconds);
        return count($hits) >= $maxAttempts;
    }

    /**
     * Registra uma nova tentativa na janela deslizante e retorna o total acumulado
     */
    public function hit(string $bucket, string $identifier, int $windowSeconds): int
    {
        $hits = $this->activeHits($bucket, $identifier, $windowSeconds);
        $hits[] = time();
        $this->store->set($this->buildKey($bucket, $identifier), $hits, $windowSeconds + 5);
        return count($hits);
    }

    /**
     * Retorna quantas tentativas ainda restam na janela atual
     */
    public function remaining(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): int
    {
        $hits = $this->activeHits($bucket, $identifier, $windowSeconds);
        return max(0, $maxAttempts - count($hits));
    }

    /**
     * Retorna em quantos segundos a janela voltará a liberar novas tentativas
     */
    public function availableIn(string $bucket, string $identifier, int $windowSeconds): int
    {
        $hits = $this->activeHits($bucket, $identifier, $windowSeconds);
        if (empty($hits)) {
            return 0;
        }
        $oldest = (int) min($hits);
        return max(1, ($oldest + $windowSeconds) - time());
    }

    /**
     * Limpa manualmente o histórico de tentativas de uma chave
     */
    public function clear(string $bucket, string $identifier): void
    {
        $this->store->forget($this->buildKey($bucket, $identifier));
    }

    /**
     * Retorna apenas timestamps dentro da janela deslizante atual
     *
     * @return int[]
     */
    private function activeHits(string $bucket, string $identifier, int $windowSeconds): array
    {
        $raw = $this->store->get($this->buildKey($bucket, $identifier), []);
        if (!is_array($raw)) {
            return [];
        }

        $cutoff = time() - max(1, $windowSeconds);
        return array_values(array_filter(
            $raw,
            static fn($ts): bool => is_int($ts) && $ts > $cutoff
        ));
    }

    /**
     * Gera chave segura com SHA-256 (sem expor IP ou e-mail em disco)
     */
    private function buildKey(string $bucket, string $identifier): string
    {
        $safeBucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $bucket) ?: 'default';
        $normalizedId = mb_strtolower(trim($identifier));
        return 'rl_' . $safeBucket . '_' . hash('sha256', $safeBucket . '|' . $normalizedId);
    }
}
