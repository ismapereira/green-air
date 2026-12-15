<?php
/**
 * Layout Administrativo Unificado — Green Air v4.0
 * Compartilha exatamente o mesmo Design System "Herbário Contemporâneo" com sidebar editorial fixa
 *
 * @var string      $pageTitle
 * @var string      $content
 * @var string      $csrfToken
 * @var array|null  $currentUser
 * @var string|null $flashSuccess
 * @var string|null $flashError
 */

use GreenAir\Core\Vite;

$adminNav = [
    ['path' => '/admin',           'label' => 'Visão Geral', 'icon' => 'grid',      'exact' => true],
    ['path' => '/admin/alertas',   'label' => 'Alertas',     'icon' => 'warning',   'exact' => false],
    ['path' => '/admin/arvores',   'label' => 'Árvores',     'icon' => 'tree',      'exact' => false],
    ['path' => '/admin/especies',  'label' => 'Espécies',    'icon' => 'leaf',      'exact' => false],
    ['path' => '/admin/status',    'label' => 'Status',      'icon' => 'tag',       'exact' => false],
    ['path' => '/admin/sugestoes', 'label' => 'Moderação',   'icon' => 'bulb',      'exact' => false],
    ['path' => '/admin/usuarios',  'label' => 'Usuários',    'icon' => 'users',     'exact' => false],
    ['path' => '/admin/importar',  'label' => 'Importar',    'icon' => 'download',  'exact' => false],
    ['path' => '/admin/auditoria', 'label' => 'Auditoria',   'icon' => 'clipboard', 'exact' => false],
    ['path' => '/admin/sistema',   'label' => 'Sistema',     'icon' => 'cog',       'exact' => false],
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
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <meta name="csrf-token" content="<?= e($csrfToken ?? '') ?>">
    <meta name="theme-color" content="#143627">

    <title><?= e($pageTitle ?? 'Administração — Green Air') ?></title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23143627'/%3E%3Cpath d='M16 25v-5m0 0c-4 0-6.5-2.6-6.5-6C9.5 10.6 12.2 7.5 16 6.5c3.8 1 6.5 4.1 6.5 7.5 0 3.4-2.5 6-6.5 6Z' fill='none' stroke='%23EEF6F1' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script>(function(){try{var s=localStorage.getItem('greenair_theme');var d=s?s==='dark':window.matchMedia('(prefers-color-scheme:dark)').matches;if(d){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';var m=document.querySelector('meta[name="theme-color"]');if(m)m.content='#0D1511';}}catch(e){}})();</script>

    <?= Vite::headTags() ?>
    <?= $head ?? '' ?>
</head>
<body class="min-h-screen bg-canvas text-ink-950 font-sans">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <!-- Sidebar Administrativa -->
        <aside class="w-full shrink-0 border-b border-canopy-800 bg-canopy-950 text-canopy-100 lg:w-64 lg:border-b-0 lg:border-r">
            <div class="flex h-16 items-center justify-between border-b border-canopy-800/80 px-5">
                <a href="<?= url('admin') ?>" class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-canopy-800 text-canopy-50">
                        <?= icon('tree', 'w-4.5 h-4.5') ?>
                    </span>
                    <div class="leading-none">
                        <span class="font-display text-base font-semibold text-white">Green Air</span>
                        <span class="block font-mono text-[9px] uppercase tracking-[0.18em] text-terracotta-200">Curadoria</span>
                    </div>
                </a>
                <a href="<?= url('/') ?>" class="rounded-lg border border-canopy-800 px-2.5 py-1 text-xs text-canopy-200 hover:bg-canopy-900 lg:hidden">
                    Site
                </a>
            </div>

            <nav class="flex gap-1 overflow-x-auto p-3 lg:flex-col lg:space-y-1 lg:overflow-visible" aria-label="Menu administrativo">
                <?php foreach ($adminNav as $item): ?>
                    <?php $active = is_active_route($item['path'], $item['exact']); ?>
                    <a href="<?= url(ltrim($item['path'], '/')) ?>"
                       class="flex shrink-0 items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-colors <?= $active
                            ? 'bg-canopy-800 text-white shadow-sm'
                            : 'text-canopy-200/80 hover:bg-canopy-900/70 hover:text-white' ?>">
                        <?= icon($item['icon'], 'w-4 h-4') ?>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="hidden border-t border-canopy-800/80 p-4 lg:mt-auto lg:block">
                <div class="mb-3 rounded-xl bg-canopy-900/70 p-3">
                    <p class="truncate text-xs font-semibold text-white"><?= e($currentUser['name'] ?? 'Admin') ?></p>
                    <p class="truncate text-[11px] text-canopy-300"><?= e($currentUser['email'] ?? '') ?></p>
                </div>
                <div class="space-y-1">
                    <a href="<?= url('painel') ?>" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-canopy-200 hover:bg-canopy-900 hover:text-white">
                        <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar ao painel
                    </a>
                    <a href="<?= url('mapa') ?>" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-canopy-200 hover:bg-canopy-900 hover:text-white">
                        <?= icon('map', 'w-3.5 h-3.5') ?> Abrir mapa público
                    </a>
                </div>
            </div>
        </aside>

        <!-- Área Principal Admin -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-line bg-canvas/95 px-6 backdrop-blur-sm">
                <div class="flex items-center gap-2 text-xs font-mono uppercase tracking-[0.14em] text-ink-400">
                    <span>Curadoria</span>
                    <span>/</span>
                    <span class="text-ink-800"><?= e(str_replace(' — Admin Green Air', '', $pageTitle ?? 'Painel')) ?></span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="admin-theme-toggle"
                            title="Alternar modo claro / Floresta Noturna"
                            aria-label="Alternar modo escuro"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-surface text-ink-600 transition-colors hover:border-line-strong hover:text-ink-950">
                        <span class="text-xs font-semibold" id="admin-theme-icon">☾</span>
                    </button>
                    <a href="<?= url('cadastrar-arvore') ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-canopy-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-canopy-900">
                        <?= icon('plus', 'w-3.5 h-3.5') ?> Nova Árvore
                    </a>
                </div>
            </header>
            <script>(function(){var btn=document.getElementById('admin-theme-toggle'),ic=document.getElementById('admin-theme-icon');if(!btn||!ic)return;var sync=function(){var d=document.documentElement.classList.contains('dark');ic.textContent=d?'☀':'☾';};sync();btn.addEventListener('click',function(){var d=document.documentElement.classList.toggle('dark');document.documentElement.dataset.theme=d?'dark':'light';try{localStorage.setItem('greenair_theme',d?'dark':'light');}catch(e){}sync();});})();</script>

            <main class="flex-1 p-6 lg:p-8">
                <div class="mx-auto max-w-6xl">
                    <?= $content ?>
                </div>
            </main>
        </div>
    </div>

    <?= island('toast-host', $toastProps) ?>
    <?= Vite::scriptTags() ?>
    <?= $scripts ?? '' ?>
</body>
</html>
