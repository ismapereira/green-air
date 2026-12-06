<?php
namespace GreenAir\Core;

/**
 * Vite — Integração de assets compilados (Vite + React + Tailwind v4) com PHP
 * Lê o manifest.json gerado em public/assets/build/.vite/manifest.json
 * e injeta CSS/JS com cache-busting e suporte a subdiretórios (XAMPP)
 *
 * @package GreenAir\Core
 */
class Vite
{
    /** @var array|null Cache do manifest em memória durante a requisição */
    private static ?array $manifest = null;

    /**
     * Carrega e decodifica o manifest do Vite
     *
     * @return array Conteúdo do manifest ou array vazio
     */
    public static function manifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        $manifestPath = ROOT_PATH . '/public/assets/build/.vite/manifest.json';

        if (!is_file($manifestPath)) {
            self::$manifest = [];
            return self::$manifest;
        }

        $raw = file_get_contents($manifestPath);
        $decoded = json_decode($raw ?: '[]', true);
        self::$manifest = is_array($decoded) ? $decoded : [];

        return self::$manifest;
    }

    /**
     * Verifica se o servidor de desenvolvimento Vite (HMR) está explicitamente habilitado
     */
    public static function isDevServerEnabled(): bool
    {
        return env('VITE_DEV_SERVER', 'false') === 'true';
    }

    /**
     * Gera as tags <link> de CSS para o <head>
     *
     * @param array $entries Entradas Vite (ex: ['resources/css/app.css', 'resources/ts/main.tsx'])
     * @return string HTML seguro com tags de folha de estilo
     */
    public static function headTags(array $entries = ['resources/css/app.css', 'resources/ts/main.tsx']): string
    {
        if (self::isDevServerEnabled()) {
            $devOrigin = rtrim((string) env('VITE_DEV_URL', 'http://localhost:5173'), '/');
            $html = '<script type="module" src="' . htmlspecialchars($devOrigin, ENT_QUOTES, 'UTF-8') . '/@vite/client"></script>' . PHP_EOL;
            foreach ($entries as $entry) {
                if (str_ends_with($entry, '.css')) {
                    $html .= '<link rel="stylesheet" href="' . htmlspecialchars($devOrigin . '/' . ltrim($entry, '/'), ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
                }
            }
            return $html;
        }

        $manifest = self::manifest();
        $cssFiles = [];

        foreach ($entries as $entry) {
            if (!isset($manifest[$entry])) {
                continue;
            }

            $item = $manifest[$entry];

            // Se a própria entrada for um arquivo CSS compilado
            if (!empty($item['file']) && str_ends_with($item['file'], '.css')) {
                $cssFiles[$item['file']] = true;
            }

            // CSS importado diretamente por entradas JS/TSX (ex: Leaflet CSS)
            if (!empty($item['css']) && is_array($item['css'])) {
                foreach ($item['css'] as $cssFile) {
                    $cssFiles[$cssFile] = true;
                }
            }
        }

        $html = '';
        foreach (array_keys($cssFiles) as $file) {
            $href = BASE_URL . 'assets/build/' . ltrim($file, '/');
            $html .= '<link rel="stylesheet" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        }

        return $html;
    }

    /**
     * Gera as tags <script type="module"> para carregar o runtime das Ilhas React
     *
     * @param string $entry Ponto de entrada principal TypeScript/React
     * @return string HTML seguro com tag script
     */
    public static function scriptTags(string $entry = 'resources/ts/main.tsx'): string
    {
        if (self::isDevServerEnabled()) {
            $devOrigin = rtrim((string) env('VITE_DEV_URL', 'http://localhost:5173'), '/');
            return '<script type="module" src="' . htmlspecialchars($devOrigin . '/' . ltrim($entry, '/'), ENT_QUOTES, 'UTF-8') . '"></script>' . PHP_EOL;
        }

        $manifest = self::manifest();
        if (!isset($manifest[$entry]['file'])) {
            return '';
        }

        $src = BASE_URL . 'assets/build/' . ltrim($manifest[$entry]['file'], '/');
        return '<script type="module" src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"></script>' . PHP_EOL;
    }
}
