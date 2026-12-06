<?php
/**
 * Layout Base Editorial — Green Air v4.0 ("Herbário Contemporâneo")
 * Carrega fontes editoriais, CSS compilado pelo Vite e hidrata Ilhas React 19
 *
 * @var string      $pageTitle
 * @var string      $content
 * @var string      $csrfToken
 * @var array|null  $currentUser
 * @var int         $unreadNotifications
 * @var array       $navbarNotifications
 * @var string|null $flashSuccess
 * @var string|null $flashError
 * @var bool|null   $hideFooter
 */

use GreenAir\Core\Vite;

$navbarProps = [
    'currentPath'   => current_path(),
    'user'          => $currentUser ? [
        'id'         => (int) $currentUser['id'],
        'name'       => (string) $currentUser['name'],
        'email'      => (string) $currentUser['email'],
        'photo'      => $currentUser['photo'] ?? null,
        'role'       => (string) ($currentUser['role'] ?? 'user'),
        'level_name' => (string) ($currentUser['level_name'] ?? 'Bronze'),
        'points'     => (int) ($currentUser['points'] ?? 0),
    ] : null,
    'unreadCount'   => (int) ($unreadNotifications ?? 0),
    'notifications' => array_map(static fn(array $n) => [
        'id'         => (int) $n['id'],
        'user_id'    => (int) $n['user_id'],
        'type'       => (string) $n['type'],
        'title'      => (string) $n['title'],
        'message'    => (string) $n['message'],
        'link'       => $n['link'] ?? null,
        'is_read'    => (int) $n['is_read'],
        'created_at' => (string) $n['created_at'],
    ], $navbarNotifications ?? []),
    'csrfToken'     => $csrfToken ?? '',
];

$toastProps = [
    'initialSuccess' => $flashSuccess ?? null,
    'initialError'   => $flashError ?? null,
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Green Air — Atlas colaborativo open-source de georreferenciamento, inventário e preservação de árvores urbanas.">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <meta name="csrf-token" content="<?= e($csrfToken ?? '') ?>">
    <meta name="theme-color" content="#143627">

    <title><?= e($pageTitle ?? 'Green Air — Atlas de Árvores Urbanas') ?></title>

    <!-- Favicon vetorial botânico (sem emoji) -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23143627'/%3E%3Cpath d='M16 25v-5m0 0c-4 0-6.5-2.6-6.5-6C9.5 10.6 12.2 7.5 16 6.5c3.8 1 6.5 4.1 6.5 7.5 0 3.4-2.5 6-6.5 6Z' fill='none' stroke='%23EEF6F1' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">

    <!-- Tipografia Editorial: Fraunces (Display) + Plus Jakarta Sans (UI) + JetBrains Mono (Dados) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400;1,9..144,500&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Estilos compilados pelo Vite (Tailwind CSS v4 + Design System + Leaflet) -->
    <?= Vite::headTags() ?>

    <!-- Cabeçalho extra opcional por view -->
    <?= $head ?? '' ?>
</head>
<body class="min-h-screen bg-canvas text-ink-950 font-sans flex flex-col">

    <!-- Ilha React de Navegação (com fallback SSR acessível) -->
    <?= island('navbar', $navbarProps) ?>

    <!-- Conteúdo Principal -->
    <main class="flex-1">
        <?= $content ?>
    </main>

    <!-- Rodapé Editorial (ocultado no mapa full-viewport) -->
    <?php if (empty($hideFooter)): ?>
        <?php require __DIR__ . '/partials/footer.php'; ?>
    <?php endif; ?>

    <!-- Host Global de Toasts / Flash Messages -->
    <?= island('toast-host', $toastProps) ?>

    <!-- Runtime modular das Ilhas React 19 + TypeScript -->
    <?= Vite::scriptTags() ?>

    <!-- Scripts extras opcionais -->
    <?= $scripts ?? '' ?>
</body>
</html>
