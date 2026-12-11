<?php
/**
 * Painel de Diagnóstico e Manutenção (/admin/sistema) — Green Air v5.3
 *
 * @var array  $diag
 * @var string $csrfToken
 */
$thumbs = $diag['thumbs'] ?? ['total' => 0, 'with_thumb' => 0, 'missing' => 0];
$thumbPct = $thumbs['total'] > 0 ? (int) round(($thumbs['with_thumb'] / $thumbs['total']) * 100) : 100;
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-ink-950">Diagnóstico & Manutenção do Sistema</h1>
            <p class="mt-1 text-sm text-ink-500">
                Painel operacional sem SSH para acompanhar saúde do servidor, migrations, cache e thumbnails WebP.
            </p>
        </div>
        <span class="rounded-full border border-stone-line bg-surface px-3 py-1 font-mono text-xs font-semibold text-ink-700">
            Ambiente: <?= e(strtoupper($diag['app_env'])) ?>
        </span>
    </div>

    <!-- Cards de Resumo Rápido -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Runtime PHP</p>
            <p class="mt-1.5 font-mono text-xl font-semibold <?= $diag['php_ok'] ? 'text-canopy-900' : 'text-status-risk' ?>">
                PHP <?= e($diag['php_version']) ?>
            </p>
            <p class="mt-1 text-xs text-ink-500"><?= $diag['php_ok'] ? 'Compatível com v5.3' : 'Recomendado PHP 8.2+' ?></p>
        </div>

        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Banco de Dados</p>
            <p class="mt-1.5 truncate font-mono text-base font-semibold <?= $diag['db_connected'] ? 'text-canopy-900' : 'text-status-risk' ?>">
                <?= $diag['db_connected'] ? 'Conectado' : 'Offline' ?>
            </p>
            <p class="mt-1 truncate font-mono text-[11px] text-ink-500"><?= e($diag['db_version']) ?></p>
        </div>

        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">HTTPS / PWA / GPS</p>
            <p class="mt-1.5 font-mono text-xl font-semibold <?= $diag['https_active'] ? 'text-status-healthy' : 'text-amber-700' ?>">
                <?= $diag['https_active'] ? 'HTTPS Ativo' : 'HTTP Local' ?>
            </p>
            <p class="mt-1 text-xs text-ink-500">
                <?= $diag['https_active'] ? 'GPS e Service Worker liberados' : 'Ative SSL grátis em produção' ?>
            </p>
        </div>

        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Cache em Disco</p>
            <p class="mt-1.5 font-mono text-xl font-semibold text-ink-950 tabular-nums">
                <?= (int) $diag['cache_files'] ?> arq. <span class="text-xs font-normal text-ink-400">(<?= e($diag['cache_kb']) ?> KB)</span>
            </p>
            <form method="POST" action="<?= url('admin/sistema/limpar-cache') ?>" class="mt-2">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken ?? '') ?>">
                <button type="submit" class="text-xs font-semibold text-terracotta-600 hover:underline">
                    Limpar cache agora →
                </button>
            </form>
        </div>
    </div>

    <!-- Ações Operacionais: Migrations & Backfill WebP -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Migrations Aditivas -->
        <div class="plate-card rounded-2xl p-6">
            <div class="mb-4 flex items-center justify-between gap-3 border-b border-stone-line pb-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-950">Migrations do Banco</h2>
                    <p class="text-xs text-ink-500">
                        <?= (int) $diag['pending_migrations'] === 0 ? 'Schema 100% atualizado para v5.3' : (int) $diag['pending_migrations'] . ' migration(s) pendente(s)' ?>
                    </p>
                </div>
                <form method="POST" action="<?= url('admin/sistema/migrar') ?>">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken ?? '') ?>">
                    <button type="submit"
                            class="rounded-xl bg-canopy-900 px-3.5 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                        <?= (int) $diag['pending_migrations'] > 0 ? 'Aplicar Pendentes' : 'Revalidar Schema' ?>
                    </button>
                </form>
            </div>

            <ul class="space-y-2.5 text-xs">
                <?php foreach ($diag['migrations'] as $key => $mig): ?>
                    <li class="flex items-center justify-between gap-2 rounded-xl border border-stone-line bg-canvas/70 px-3.5 py-2.5">
                        <span class="font-medium text-ink-800"><?= e($mig['label']) ?></span>
                        <span class="shrink-0 rounded-full border px-2.5 py-0.5 font-mono text-[10px] font-semibold <?= $mig['applied'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' ?>">
                            <?= $mig['applied'] ? 'Aplicada' : 'Pendente' ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Backfill de Thumbnails WebP -->
        <div class="plate-card flex flex-col justify-between rounded-2xl p-6">
            <div>
                <div class="mb-4 flex items-center justify-between gap-3 border-b border-stone-line pb-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink-950">Otimização WebP (400px)</h2>
                        <p class="text-xs text-ink-500">Gera miniaturas leves para fotos antigas de árvores</p>
                    </div>
                    <span class="font-mono text-sm font-bold text-canopy-800"><?= $thumbPct ?>%</span>
                </div>

                <div class="h-2.5 w-full overflow-hidden rounded-full bg-linen">
                    <div class="h-full rounded-full bg-canopy-700 transition-all" style="width: <?= $thumbPct ?>%"></div>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl border border-stone-line bg-canvas p-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Fotos Totais</dt>
                        <dd class="mt-1 font-mono text-lg font-semibold text-ink-950"><?= (int) $thumbs['total'] ?></dd>
                    </div>
                    <div class="rounded-xl border border-stone-line bg-canvas p-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Com WebP</dt>
                        <dd class="mt-1 font-mono text-lg font-semibold text-status-healthy"><?= (int) $thumbs['with_thumb'] ?></dd>
                    </div>
                    <div class="rounded-xl border border-stone-line bg-canvas p-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Faltando</dt>
                        <dd class="mt-1 font-mono text-lg font-semibold text-terracotta-600"><?= (int) $thumbs['missing'] ?></dd>
                    </div>
                </dl>
            </div>

            <form method="POST" action="<?= url('admin/sistema/gerar-thumbs') ?>" class="mt-5">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken ?? '') ?>">
                <button type="submit"
                        class="w-full rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                    <?= (int) $thumbs['missing'] > 0
                        ? 'Gerar Thumbnails WebP pendentes (lote de até 40 fotos)'
                        : 'Verificar novamente thumbnails WebP' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Extensões PHP, Permissões de Pastas & Integrações -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Extensões -->
        <div class="plate-card rounded-2xl p-5">
            <h3 class="mb-3 font-display text-base font-semibold text-ink-950">Extensões PHP</h3>
            <ul class="space-y-2 text-xs">
                <?php foreach ($diag['extensions'] as $ext => $ok): ?>
                    <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                        <span class="font-mono text-ink-800"><?= e($ext) ?></span>
                        <span class="font-semibold <?= $ok ? 'text-status-healthy' : 'text-status-risk' ?>">
                            <?= $ok ? 'OK' : 'Ausente' ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Diretórios Graváveis -->
        <div class="plate-card rounded-2xl p-5">
            <h3 class="mb-3 font-display text-base font-semibold text-ink-950">Permissões de Escrita</h3>
            <ul class="space-y-2 text-xs">
                <?php foreach ($diag['directories'] as $label => $info): ?>
                    <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                        <span class="font-mono text-ink-800"><?= e($label) ?></span>
                        <span class="font-semibold <?= $info['writable'] ? 'text-status-healthy' : 'text-amber-700' ?>">
                            <?= $info['writable'] ? 'Gravável' : ($info['exists'] ? 'Somente leitura' : 'Não criada') ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Integrações Externas (.env) -->
        <div class="plate-card rounded-2xl p-5">
            <h3 class="mb-3 font-display text-base font-semibold text-ink-950">Integrações (.env)</h3>
            <ul class="space-y-2 text-xs">
                <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                    <span class="text-ink-800">Clima & AQI</span>
                    <span class="font-semibold text-status-healthy">
                        <?= $diag['integrations']['openweather'] ? 'OpenWeather' : 'Open-Meteo (Grátis)' ?>
                    </span>
                </li>
                <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                    <span class="text-ink-800">IA Espécies (Pl@ntNet)</span>
                    <span class="font-semibold <?= $diag['integrations']['plantnet'] ? 'text-status-healthy' : 'text-ink-400' ?>">
                        <?= $diag['integrations']['plantnet'] ? 'Ativa' : 'Opcional' ?>
                    </span>
                </li>
                <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                    <span class="text-ink-800">IA Espécies (Gemini)</span>
                    <span class="font-semibold <?= $diag['integrations']['gemini'] ? 'text-status-healthy' : 'text-ink-400' ?>">
                        <?= $diag['integrations']['gemini'] ? 'Ativa (' . e(defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-2.5-flash') . ')' : 'Opcional' ?>
                    </span>
                </li>
                <?php
                $mailDriver = (string) ($diag['integrations']['mail_driver'] ?? 'preview');
                $mailLabel = match ($mailDriver) {
                    'brevo'  => 'Brevo API (HTTP)',
                    'resend' => 'Resend API (HTTP)',
                    'smtp'   => 'SMTP Tradicional',
                    default  => 'Preview em log',
                };
                ?>
                <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                    <span class="text-ink-800">E-mail Transacional</span>
                    <span class="font-semibold <?= $mailDriver !== 'preview' ? 'text-status-healthy' : 'text-amber-700' ?>">
                        <?= e($mailLabel) ?>
                    </span>
                </li>
                <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                    <span class="text-ink-800">Google OAuth 2.0</span>
                    <span class="font-semibold <?= !empty($diag['integrations']['google_oauth']) ? 'text-status-healthy' : 'text-ink-400' ?>">
                        <?= !empty($diag['integrations']['google_oauth']) ? 'Ativo' : 'Opcional (.env)' ?>
                    </span>
                </li>
                <li class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2">
                    <span class="text-ink-800">Verificação E-mail</span>
                    <span class="font-semibold text-canopy-800">
                        <?= !empty($diag['integrations']['require_verify']) ? 'Estrita' : 'Suave (Banner)' ?>
                    </span>
                </li>
            </ul>
            <?php if (!empty($diag['integrations']['google_callback'])): ?>
                <div class="mt-3 rounded-lg border border-stone-line bg-canvas p-2.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Callback URI (Google Console)</p>
                    <p class="mt-0.5 break-all font-mono text-[10px] text-ink-700">
                        <?= e($diag['integrations']['google_callback']) ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
