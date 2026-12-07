<?php
namespace GreenAir\Services;

/**
 * RateLimitService — Limitador de taxa por janela deslizante com bloqueio atômico (flock)
 * Armazena contadores isolados em storage/cache/ratelimit/ (independente do cache stats_*)
 * Utiliza hash SHA-256 na chave para não expor IPs ou e-mails em nomes de arquivo e realiza GC automático
 *
 * @package GreenAir\Services
 */
class RateLimitService
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? (STORAGE_PATH . '/cache/ratelimit'), '/\\');
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0755, true);
        }
    }

    /**
     * Avalia e registra uma tentativa de forma atômica (com flock exclusivo contra race conditions)
     *
     * @return array{allowed: bool, remaining: int, retry_after: int, hits: int}
     */
    public function attempt(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): array
    {
        $this->maybeGarbageCollect();

        $path = $this->filePath($bucket, $identifier);
        $now = time();
        $window = max(1, $windowSeconds);
        $limit = max(1, $maxAttempts);

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            return ['allowed' => true, 'remaining' => $limit - 1, 'retry_after' => 0, 'hits' => 1];
        }

        try {
            flock($fp, LOCK_EX);
            $hits = $this->readLockedHits($fp, $now, $window);

            if (count($hits) >= $limit) {
                $oldest = (int) min($hits);
                $retryAfter = max(1, ($oldest + $window) - $now);
                return [
                    'allowed'     => false,
                    'remaining'   => 0,
                    'retry_after' => $retryAfter,
                    'hits'        => count($hits),
                ];
            }

            $hits[] = $now;
            $this->writeLockedHits($fp, $hits, $now + $window + 5);

            return [
                'allowed'     => true,
                'remaining'   => max(0, $limit - count($hits)),
                'retry_after' => 0,
                'hits'        => count($hits),
            ];
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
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
     * Registra uma nova tentativa na janela deslizante com bloqueio exclusivo e retorna o total
     */
    public function hit(string $bucket, string $identifier, int $windowSeconds): int
    {
        $this->maybeGarbageCollect();

        $path = $this->filePath($bucket, $identifier);
        $now = time();
        $window = max(1, $windowSeconds);

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            return 1;
        }

        try {
            flock($fp, LOCK_EX);
            $hits = $this->readLockedHits($fp, $now, $window);
            $hits[] = $now;
            $this->writeLockedHits($fp, $hits, $now + $window + 5);
            return count($hits);
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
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
        return max(1, ($oldest + max(1, $windowSeconds)) - time());
    }

    /**
     * Limpa manualmente o histórico de tentativas de uma chave
     */
    public function clear(string $bucket, string $identifier): void
    {
        $path = $this->filePath($bucket, $identifier);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Remove arquivos de rate limit já expirados do disco (coleta de lixo)
     */
    public function purgeExpired(): int
    {
        $files = glob($this->directory . '/rl_*.json') ?: [];
        $now = time();
        $removed = 0;

        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            if ($raw === false) {
                continue;
            }
            $payload = json_decode($raw, true);
            $expiresAt = is_array($payload) ? (int) ($payload['expires_at'] ?? 0) : 0;
            if ($expiresAt > 0 && $expiresAt < $now) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    /**
     * Executa limpeza probabilística (1% das requisições) para evitar acúmulo de arquivos órfãos
     */
    private function maybeGarbageCollect(): void
    {
        try {
            if (random_int(1, 100) === 1) {
                $this->purgeExpired();
            }
        } catch (\Throwable) {
            // Falha silenciosa — GC nunca deve interromper o fluxo principal
        }
    }

    /**
     * Retorna apenas timestamps dentro da janela deslizante atual (leitura com lock compartilhado)
     *
     * @return int[]
     */
    private function activeHits(string $bucket, string $identifier, int $windowSeconds): array
    {
        $path = $this->filePath($bucket, $identifier);
        if (!is_file($path)) {
            return [];
        }

        $fp = @fopen($path, 'r');
        if ($fp === false) {
            return [];
        }

        try {
            flock($fp, LOCK_SH);
            return $this->readLockedHits($fp, time(), max(1, $windowSeconds));
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * Lê e filtra hits a partir de um ponteiro já protegido por flock
     *
     * @param resource $fp
     * @return int[]
     */
    private function readLockedHits($fp, int $now, int $windowSeconds): array
    {
        rewind($fp);
        $raw = stream_get_contents($fp);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            return [];
        }

        // Compatibilidade com formato novo ({expires_at, hits}) ou antigo (array direto)
        $list = isset($payload['hits']) && is_array($payload['hits']) ? $payload['hits'] : $payload;
        $cutoff = $now - $windowSeconds;

        return array_values(array_filter(
            $list,
            static fn($ts): bool => is_int($ts) && $ts > $cutoff
        ));
    }

    /**
     * Grava hits atualizados no ponteiro travado com LOCK_EX
     *
     * @param resource $fp
     * @param int[]    $hits
     */
    private function writeLockedHits($fp, array $hits, int $expiresAt): void
    {
        $encoded = json_encode([
            'expires_at' => $expiresAt,
            'hits'       => array_values($hits),
        ], JSON_UNESCAPED_UNICODE);

        if ($encoded === false) {
            return;
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, $encoded);
        fflush($fp);
    }

    /**
     * Gera caminho seguro com SHA-256 (sem expor IP ou e-mail em disco)
     */
    private function filePath(string $bucket, string $identifier): string
    {
        $safeBucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $bucket) ?: 'default';
        $normalizedId = mb_strtolower(trim($identifier));
        $key = 'rl_' . $safeBucket . '_' . hash('sha256', $safeBucket . '|' . $normalizedId);
        return $this->directory . '/' . $key . '.json';
    }
}
