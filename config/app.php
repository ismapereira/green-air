<?php
/**
 * Configurações gerais e helpers globais da aplicação
 * Green Air v4.0 — Plataforma Editorial de Mapeamento de Árvores Urbanas
 *
 * @package GreenAir
 */

// ============================================================
// Base URL — detecta protocolo (incl. proxy HTTPS/Cloudflare) e subdiretório automaticamente
// ============================================================
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
$protocol = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath = ($script === '.' || $script === '/') ? '' : rtrim($script, '/');
// Remover /public do final (o .htaccess raiz já redireciona internamente)
$basePath = preg_replace('#/public$#', '', $basePath) ?? '';
define('BASE_URL', $protocol . '://' . $host . $basePath . '/');
define('BASE_PATH', $basePath);

// ============================================================
// Caminhos físicos
// ============================================================
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('UPLOAD_TREES', UPLOAD_PATH . '/trees');
define('UPLOAD_USERS', UPLOAD_PATH . '/users');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('VIEWS_PATH', ROOT_PATH . '/resources/views');

// ============================================================
// Pontuação e gamificação
// ============================================================
define('POINTS_NEW_TREE', 10);
define('POINTS_TREE_SUGGESTION', 3);
define('POINTS_SUGGESTION_APPROVED', 5);

// ============================================================
// Upload
// ============================================================
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// ============================================================
// Sessão
// ============================================================
define('SESSION_LIFETIME', 7200); // 2 horas
define('SESSION_NAME', 'GREENAIR_SID');

// ============================================================
// APIs externas (Clima + Identificação Botânica Assistida por IA + Google OAuth)
// ============================================================
define('OPENWEATHER_API_KEY', env('OPENWEATHER_API_KEY', ''));
define('OPENWEATHER_CITY', env('OPENWEATHER_CITY', 'São Paulo'));
define('PLANTNET_API_KEY', env('PLANTNET_API_KEY', ''));
define('GEMINI_API_KEY', env('GEMINI_API_KEY', ''));
define('GEMINI_MODEL', env('GEMINI_MODEL', 'gemini-2.5-flash'));
define('GOOGLE_CLIENT_ID', env('GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET', ''));
define('GOOGLE_REDIRECT_URI', env('GOOGLE_REDIRECT_URI', ''));
define('REQUIRE_EMAIL_VERIFICATION', (bool) env('REQUIRE_EMAIL_VERIFICATION', false));

// ============================================================
// Cache
// ============================================================
define('CACHE_CLIMATE_TTL', 600);

// ============================================================
// Segurança
// ============================================================
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('RECAPTCHA_SITE_KEY', env('RECAPTCHA_SITE_KEY', ''));
define('RECAPTCHA_SECRET_KEY', env('RECAPTCHA_SECRET_KEY', ''));

// ============================================================
// Fuso horário e locale
// ============================================================
date_default_timezone_set('America/Sao_Paulo');
setlocale(LC_ALL, 'pt_BR.UTF-8', 'pt_BR', 'Portuguese_Brazil');

// ============================================================
// Sessão segura
// ============================================================
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    if ($protocol === 'https') {
        ini_set('session.cookie_secure', '1');
    }
    session_name(SESSION_NAME);
    session_start();
}

// ============================================================
// Helpers Globais de Template e Segurança
// ============================================================

/**
 * Escapa texto com segurança para prevenção de XSS em templates HTML
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Gera URL absoluta para uma rota da aplicação
 */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/**
 * Gera URL absoluta para um asset legado ou estático em public/assets/build
 */
function asset(string $path): string
{
    return BASE_URL . 'assets/build/' . ltrim($path, '/');
}

/**
 * Retorna placeholder SVG editorial botânico para árvores importadas em lote sem foto física
 */
function tree_placeholder_svg_uri(): string
{
    return "data:image/svg+xml," . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 440">'
        . '<rect width="640" height="440" fill="#EEF2EC"/>'
        . '<g fill="none" stroke="#143627" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" opacity="0.55">'
        . '<path d="M320 330v-65"/><path d="M320 265c-58 0-92-36-92-84 0-48 38-92 92-105 54 13 92 57 92 105 0 48-34 84-92 84Z"/>'
        . '<path d="M320 265v-95"/><path d="m288 205 32 24"/><path d="m352 190-32 24"/></g>'
        . '<text x="320" y="378" text-anchor="middle" font-family="Georgia,serif" font-size="20" fill="#4A5A52">Registro importado sem fotografia</text>'
        . '</svg>'
    );
}

/**
 * Retorna a URL da fotografia principal de uma árvore (com fallback seguro para registros importados)
 */
function tree_photo_url(?string $filename): string
{
    $safe = basename((string) ($filename ?? ''));
    if ($safe === '' || $safe === 'imported-placeholder' || !is_file(UPLOAD_TREES . '/' . $safe)) {
        return $safe !== '' && $safe !== 'imported-placeholder'
            ? url('uploads/trees/' . $safe)
            : tree_placeholder_svg_uri();
    }
    return url('uploads/trees/' . $safe);
}

/**
 * Retorna a URL otimizada do thumbnail WebP (400px) de uma árvore,
 * com fallback automático para a fotografia original ou placeholder editorial
 */
function tree_thumb_url(?string $filename): string
{
    $safe = basename((string) ($filename ?? ''));
    if ($safe === '' || $safe === 'imported-placeholder') {
        return tree_placeholder_svg_uri();
    }
    $stem = pathinfo($safe, PATHINFO_FILENAME);
    foreach (['webp', 'jpg'] as $ext) {
        if (is_file(UPLOAD_TREES . '/thumbs/' . $stem . '.' . $ext)) {
            return url('uploads/trees/thumbs/' . $stem . '.' . $ext);
        }
    }
    return url('uploads/trees/' . $safe);
}

/**
 * Retorna o caminho da rota atual (sem BASE_PATH nem query string)
 */
function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (str_contains($uri, '?')) {
        $uri = strstr($uri, '?', true) ?: '/';
    }
    if (BASE_PATH !== '' && str_starts_with($uri, BASE_PATH)) {
        $uri = substr($uri, strlen(BASE_PATH));
    }
    $uri = '/' . trim($uri, '/');
    return $uri === '/' ? '/' : rtrim($uri, '/');
}

/**
 * Verifica se a rota atual corresponde a um prefixo ou caminho exato
 */
function is_active_route(string $path, bool $exact = false): bool
{
    $current = current_path();
    $target = '/' . trim($path, '/');
    if ($target !== '/') {
        $target = rtrim($target, '/');
    }

    if ($exact || $target === '/') {
        return $current === $target;
    }

    return $current === $target || str_starts_with($current, $target . '/');
}

/**
 * Renderiza um ponto de montagem seguro para uma Ilha React 19 + TypeScript
 * Serializa $props com flags anti-XSS (JSON_HEX_*) para evitar injeção de script
 *
 * @param string $name Nome registrado da ilha em resources/ts/main.tsx
 * @param array  $props Dados iniciais passados ao componente React
 * @param string $class Classes Tailwind opcionais para o container
 * @param string $fallbackHtml Conteúdo opcional exibido antes da hidratação
 */
function island(string $name, array $props = [], string $class = '', string $fallbackHtml = ''): string
{
    $encodedProps = json_encode(
        $props,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );

    if ($encodedProps === false) {
        $encodedProps = '{}';
    }

    $classAttr = $class !== '' ? ' class="' . e($class) . '"' : '';

    return sprintf(
        '<div data-island="%s" data-props="%s"%s>%s</div>',
        e($name),
        e($encodedProps),
        $classAttr,
        $fallbackHtml
    );
}

/**
 * Formata código editorial de espécime (ex: #GA-0042)
 */
function specimen_code(int $id): string
{
    return '#GA-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

/**
 * Mapeia o nome do status de conservação para metadados visuais consistentes
 * Usado em badges PHP, fichas e sincronizado com o mapa/gráficos React
 */
function tree_status_meta(string $statusName): array
{
    $normalized = mb_strtolower(trim($statusName));

    if (str_contains($normalized, 'saud')) {
        return [
            'slug'   => 'healthy',
            'color'  => '#1E7F4E',
            'badge'  => 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
            'dot'    => 'bg-emerald-600',
        ];
    }
    if (str_contains($normalized, 'poda')) {
        return [
            'slug'   => 'pruning',
            'color'  => '#C97A16',
            'badge'  => 'bg-amber-50 text-amber-800 border-amber-200/80',
            'dot'    => 'bg-amber-500',
        ];
    }
    if (str_contains($normalized, 'risco') || str_contains($normalized, 'queda')) {
        return [
            'slug'   => 'risk',
            'color'  => '#C43E3E',
            'badge'  => 'bg-red-50 text-red-800 border-red-200/80',
            'dot'    => 'bg-red-600',
        ];
    }
    if (str_contains($normalized, 'doent')) {
        return [
            'slug'   => 'sick',
            'color'  => '#7C4DBA',
            'badge'  => 'bg-purple-50 text-purple-800 border-purple-200/80',
            'dot'    => 'bg-purple-600',
        ];
    }

    return [
        'slug'   => 'other',
        'color'  => '#5C6660',
        'badge'  => 'bg-stone-100 text-stone-700 border-stone-200',
        'dot'    => 'bg-stone-500',
    ];
}

/**
 * Sistema de Ícones SVG inline minimalistas (estilo Lucide 1.75px) para templates PHP
 */
function icon(string $name, string $class = 'w-5 h-5'): string
{
    $icons = [
        'tree' => '<path d="M12 22v-5"/><path d="M12 17c-4.5 0-7-2.8-7-6.5C5 6.8 8 3 12 2c4 1 7 4.8 7 8.5 0 3.7-2.5 6.5-7 6.5Z"/><path d="M12 17V9"/><path d="m9.5 11.5 2.5 2"/><path d="m14.5 10.5-2.5 2"/>',
        'leaf' => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        'seedling' => '<path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8Z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2Z"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
        'map' => '<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" x2="9" y1="3" y2="18"/><line x1="15" x2="15" y1="6" y2="21"/>',
        'pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'chart' => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
        'grid' => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'x-circle' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        'edit' => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'cog' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'warning' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'trophy' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
        'award' => '<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'bulb' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
        'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
        'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        'document' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        'clipboard' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>',
        'calendar' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
        'thermometer' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>',
        'wind' => '<path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>',
        'book' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20"/>',
        'compass' => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'message' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
        'sparkles' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>',
        'question' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
    ];

    $path = $icons[$name] ?? $icons['question'];
    return '<svg class="' . e($class) . ' inline-block shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">' . $path . '</svg>';
}
