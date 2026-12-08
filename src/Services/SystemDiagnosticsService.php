<?php
namespace GreenAir\Services;

use Database;

/**
 * SystemDiagnosticsService — Diagnóstico de ambiente, manutenção sem SSH
 * e geração em lote (backfill) de thumbnails WebP 400px para fotos legadas
 *
 * @package GreenAir\Services
 */
class SystemDiagnosticsService
{
    /**
     * Coleta diagnóstico completo de PHP, extensões, banco, pastas, cache e thumbnails
     */
    public function collect(): array
    {
        $gdInfo = extension_loaded('gd') ? gd_info() : [];
        $extensions = [
            'pdo_mysql' => extension_loaded('pdo_mysql'),
            'gd'        => extension_loaded('gd'),
            'webp'      => function_exists('imagewebp') && !empty($gdInfo['WebP Support']),
            'exif'      => extension_loaded('exif'),
            'fileinfo'  => extension_loaded('fileinfo'),
            'mbstring'  => extension_loaded('mbstring'),
            'curl'      => extension_loaded('curl'),
            'json'      => extension_loaded('json'),
        ];

        $directories = [
            'uploads/trees'        => UPLOAD_TREES,
            'uploads/trees/thumbs' => UPLOAD_TREES . '/thumbs',
            'uploads/users'        => UPLOAD_USERS,
            'storage/cache'        => STORAGE_PATH . '/cache',
            'storage/logs'         => STORAGE_PATH . '/logs',
        ];

        $dirStatus = [];
        foreach ($directories as $label => $path) {
            $exists = is_dir($path);
            $dirStatus[$label] = [
                'path'     => $path,
                'exists'   => $exists,
                'writable' => $exists && is_writable($path),
            ];
        }

        // Estatísticas de cache (ignora subpasta ratelimit/)
        $cacheFiles = glob(STORAGE_PATH . '/cache/*.json') ?: [];
        $cacheBytes = 0;
        foreach ($cacheFiles as $f) {
            $cacheBytes += (int) @filesize($f);
        }

        // Status de migrations + versão do banco
        $migrations = [];
        $dbVersion = 'Desconhecido';
        $dbConnected = false;
        try {
            $db = Database::getConnection();
            $dbConnected = true;
            $dbVersion = (string) $db->query('SELECT VERSION()')->fetchColumn();
            $migrations = (new MigrationService($db))->getStatus();
        } catch (\Throwable) {
            $dbConnected = false;
        }

        $thumbStats = $this->inspectThumbnails();

        return [
            'php_version'     => PHP_VERSION,
            'php_ok'          => version_compare(PHP_VERSION, '8.1.0', '>='),
            'app_env'         => (string) env('APP_ENV', 'development'),
            'base_url'        => BASE_URL,
            'https_active'    => str_starts_with(BASE_URL, 'https://'),
            'db_connected'    => $dbConnected,
            'db_version'      => $dbVersion,
            'extensions'      => $extensions,
            'directories'     => $dirStatus,
            'migrations'      => $migrations,
            'pending_migrations' => count(array_filter($migrations, static fn(array $m): bool => !$m['applied'])),
            'cache_files'     => count($cacheFiles),
            'cache_kb'        => round($cacheBytes / 1024, 1),
            'thumbs'          => $thumbStats,
            'integrations'    => [
                'openweather'     => defined('OPENWEATHER_API_KEY') && OPENWEATHER_API_KEY !== '',
                'plantnet'        => defined('PLANTNET_API_KEY') && PLANTNET_API_KEY !== '',
                'gemini'          => defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '',
                'mail_driver'     => (new MailService())->activeDriver(),
                'google_oauth'    => (new GoogleAuthService())->isConfigured(),
                'google_callback' => (new GoogleAuthService())->getRedirectUri(),
                'require_verify'  => defined('REQUIRE_EMAIL_VERIFICATION') && REQUIRE_EMAIL_VERIFICATION,
            ],
        ];
    }

    /**
     * Conta fotos em uploads/trees/ e quantas ainda não possuem thumbnail WebP (400px)
     *
     * @return array{total: int, with_thumb: int, missing: int}
     */
    public function inspectThumbnails(?string $treesDir = null): array
    {
        $dir = rtrim($treesDir ?? UPLOAD_TREES, '/\\');
        $files = $this->listTreePhotos($dir);
        $withThumb = 0;

        foreach ($files as $filePath) {
            $stem = pathinfo(basename($filePath), PATHINFO_FILENAME);
            if (is_file($dir . '/thumbs/' . $stem . '.webp') || is_file($dir . '/thumbs/' . $stem . '.jpg')) {
                $withThumb++;
            }
        }

        $total = count($files);
        return [
            'total'      => $total,
            'with_thumb' => $withThumb,
            'missing'    => max(0, $total - $withThumb),
        ];
    }

    /**
     * Gera thumbnails WebP (400px) para fotos legadas que ainda não possuem miniatura
     * Processa em lotes seguros (padrão 40 por execução) para respeitar limites de hospedagem compartilhada
     *
     * @return array{generated: int, skipped: int, failed: int, remaining: int}
     */
    public function generateMissingThumbnails(int $batchLimit = 40, ?string $treesDir = null): array
    {
        $dir = rtrim($treesDir ?? UPLOAD_TREES, '/\\');
        $thumbDir = $dir . '/thumbs';
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0755, true);
        }

        if (!extension_loaded('gd')) {
            return ['generated' => 0, 'skipped' => 0, 'failed' => 0, 'remaining' => 0];
        }

        $files = $this->listTreePhotos($dir);
        $generated = 0;
        $skipped = 0;
        $failed = 0;
        $missingRemaining = 0;

        foreach ($files as $filePath) {
            $stem = pathinfo(basename($filePath), PATHINFO_FILENAME);
            if (is_file($thumbDir . '/' . $stem . '.webp') || is_file($thumbDir . '/' . $stem . '.jpg')) {
                $skipped++;
                continue;
            }

            if ($generated >= $batchLimit) {
                $missingRemaining++;
                continue;
            }

            if ($this->createSingleThumbnail($filePath, $thumbDir, $stem)) {
                $generated++;
            } else {
                $failed++;
            }
        }

        return [
            'generated' => $generated,
            'skipped'   => $skipped,
            'failed'    => $failed,
            'remaining' => $missingRemaining,
        ];
    }

    /**
     * Limpa caches de estatísticas, clima e sitemap preservando contadores de rate limit
     */
    public function clearCaches(): int
    {
        $cache = new CacheService();
        $removed = 0;
        foreach (['stats_', 'climate_', 'seo_'] as $prefix) {
            $removed += $cache->forgetByPrefix($prefix);
        }
        return $removed;
    }

    /**
     * Lista arquivos de imagem reais dentro do diretório de fotos de árvores
     *
     * @return string[]
     */
    private function listTreePhotos(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }
        $entries = scandir($dir) ?: [];
        $photos = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                continue;
            }
            $full = $dir . '/' . $entry;
            if (!is_file($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $photos[] = $full;
            }
        }
        return $photos;
    }

    /**
     * Gera um thumbnail individual 400px WebP/JPG preservando proporção
     */
    private function createSingleThumbnail(string $sourcePath, string $thumbDir, string $stem): bool
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $sourcePath) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png'  => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default      => false,
        };
        if (!$src instanceof \GdImage) {
            return false;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $maxDim = 400;

        if ($w > $maxDim || $h > $maxDim) {
            if ($w >= $h) {
                $nw = $maxDim;
                $nh = max(1, (int) round(($h / $w) * $maxDim));
            } else {
                $nh = $maxDim;
                $nw = max(1, (int) round(($w / $h) * $maxDim));
            }
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        } else {
            $dst = $src;
        }

        $useWebp = function_exists('imagewebp');
        $outPath = $thumbDir . '/' . $stem . ($useWebp ? '.webp' : '.jpg');
        $ok = $useWebp ? @imagewebp($dst, $outPath, 78) : @imagejpeg($dst, $outPath, 80);

        if ($dst !== $src) {
            imagedestroy($dst);
        }
        imagedestroy($src);
        return $ok;
    }
}
