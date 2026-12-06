<?php
namespace GreenAir\Services;

/**
 * CacheService — Cache leve em arquivo JSON com TTL e escrita segura
 * Armazena agregações em storage/cache/ para reduzir queries repetitivas no MySQL
 *
 * @package GreenAir\Services
 */
class CacheService
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? (STORAGE_PATH . '/cache'), '/\\');
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0755, true);
        }
    }

    /**
     * Lê um valor válido do cache ou retorna $default caso ausente/expirado
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->filePath($key);
        if (!is_file($path)) {
            return $default;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return $default;
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload) || !isset($payload['expires_at'])) {
            @unlink($path);
            return $default;
        }

        if (time() > (int) $payload['expires_at']) {
            @unlink($path);
            return $default;
        }

        return $payload['value'] ?? $default;
    }

    /**
     * Grava um valor serializável em JSON no cache com TTL em segundos
     */
    public function set(string $key, mixed $value, int $ttlSeconds = 300): bool
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0755, true)) {
            return false;
        }

        $payload = json_encode([
            'expires_at' => time() + max(1, $ttlSeconds),
            'value'      => $value,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            return false;
        }

        $path = $this->filePath($key);
        return @file_put_contents($path, $payload, LOCK_EX) !== false;
    }

    /**
     * Recupera do cache ou executa $callback e armazena o resultado automaticamente
     */
    public function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $sentinel = '__GREENAIR_CACHE_MISS__';
        $cached = $this->get($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }

        $fresh = $callback();
        $this->set($key, $fresh, $ttlSeconds);
        return $fresh;
    }

    /**
     * Remove uma chave específica do cache
     */
    public function forget(string $key): void
    {
        $path = $this->filePath($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Invalida todas as chaves que começam com um prefixo (ex: 'stats_')
     */
    public function forgetByPrefix(string $prefix): int
    {
        $safePrefix = $this->sanitizeKey($prefix);
        $pattern = $this->directory . DIRECTORY_SEPARATOR . $safePrefix . '*.json';
        $files = glob($pattern) ?: [];
        $removed = 0;

        foreach ($files as $file) {
            if (is_file($file) && @unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Resolve o caminho seguro dentro do diretório de cache (evita path traversal)
     */
    private function filePath(string $key): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . $this->sanitizeKey($key) . '.json';
    }

    /**
     * Sanitiza nomes de chaves para caracteres seguros em disco
     */
    private function sanitizeKey(string $key): string
    {
        return preg_replace('/[^a-zA-Z0-9._-]/', '_', $key) ?: 'default';
    }
}
