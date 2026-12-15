<?php
/**
 * Perfil Público de Guardião (/guardiao/{id}) — Green Air v5.1
 *
 * @var array $guardian
 * @var int   $totalTrees
 * @var array $trees
 * @var array $badges
 * @var array $followedTrees
 * @var array $impact
 */

$initials = mb_strtoupper(mb_substr(trim((string) $guardian['name']), 0, 2));
$memberSince = !empty($guardian['created_at']) ? date('m/Y', strtotime((string) $guardian['created_at'])) : '—';
?>

<section class="border-b border-stone-line bg-surface py-10">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
            <div class="flex items-center gap-5">
                <?php if (!empty($guardian['photo'])): ?>
                    <img src="<?= url('uploads/users/' . $guardian['photo']) ?>"
                         alt="<?= e($guardian['name']) ?>"
                         class="h-20 w-20 rounded-3xl object-cover ring-2 ring-canopy-200">
                <?php else: ?>
                    <span class="flex h-20 w-20 items-center justify-center rounded-3xl bg-canopy-900 font-display text-2xl font-semibold text-canvas">
                        <?= e($initials) ?>
                    </span>
                <?php endif; ?>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border border-canopy-200 bg-canopy-50 px-3 py-0.5 font-mono text-[11px] font-semibold text-canopy-900">
                            Guardião · <?= e($guardian['level_name']) ?>
                        </span>
                        <span class="font-mono text-xs text-ink-400">
                            Membro desde <?= e($memberSince) ?>
                        </span>
                    </div>
                    <h1 class="mt-1.5 font-display text-3xl font-semibold text-ink-950 sm:text-4xl">
                        <?= e($guardian['name']) ?>
                    </h1>
                    <p class="mt-1 text-sm text-ink-500">
                        <?= number_format((int) $guardian['points'], 0, ',', '.') ?> pontos acumulados no inventário colaborativo
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <?= island('social-card', [
                    'buttonLabel' => 'Card do Guardião',
                    'payload' => [
                        'kind'           => 'guardian',
                        'title'          => (string) $guardian['name'],
                        'subtitle'       => number_format((int) $guardian['points'], 0, ',', '.') . ' pontos · ' . count($badges) . ' conquista(s) no inventário colaborativo',
                        'badgeText'      => 'Guardião · ' . (string) $guardian['level_name'],
                        'photoUrl'       => !empty($guardian['photo']) ? url('uploads/users/' . $guardian['photo']) : null,
                        'shareUrl'       => url('guardiao/' . $guardian['id']),
                        'locationOrMeta' => 'Membro ativo desde ' . $memberSince,
                        'metrics'        => [
                            ['label' => 'Árvores', 'value' => (string) $totalTrees],
                            ['label' => 'Espécies', 'value' => (string) ($impact['distinctSpecies'] ?? 0)],
                            ['label' => 'CO₂ / Ano', 'value' => number_format((int) ($impact['co2PerYearKg'] ?? 0), 0, ',', '.') . ' kg'],
                        ],
                    ],
                ], 'inline-block') ?>
                <a href="<?= url('ranking') ?>"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-4 py-2.5 text-xs font-semibold text-ink-800 hover:bg-linen">
                    <?= icon('trophy', 'w-4 h-4 text-terracotta-600') ?> Ver Ranking
                </a>
                <a href="<?= url('mapa') ?>"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                    <?= icon('map', 'w-4 h-4') ?> Explorar Mapa
                </a>
            </div>
        </div>

        <!-- Métricas de Impacto Individual -->
        <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-stone-line bg-canvas p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Árvores Catalogadas</p>
                <p class="mt-2 font-mono text-3xl font-semibold text-canopy-900 tabular-nums"><?= number_format($totalTrees, 0, ',', '.') ?></p>
            </div>
            <div class="rounded-2xl border border-stone-line bg-canvas p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Espécies Distintas</p>
                <p class="mt-2 font-mono text-3xl font-semibold text-ink-950 tabular-nums"><?= (int) ($impact['distinctSpecies'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl border border-stone-line bg-canvas p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">CO₂ Estimado / Ano</p>
                <p class="mt-2 font-mono text-3xl font-semibold text-status-healthy tabular-nums">
                    <?= number_format((int) ($impact['co2PerYearKg'] ?? 0), 0, ',', '.') ?> <span class="text-sm font-normal text-ink-500">kg</span>
                </p>
            </div>
            <div class="rounded-2xl border border-stone-line bg-canvas p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Sombra Estimada</p>
                <p class="mt-2 font-mono text-3xl font-semibold text-terracotta-600 tabular-nums">
                    <?= number_format((int) ($impact['canopyShadeM2'] ?? 0), 0, ',', '.') ?> <span class="text-sm font-normal text-ink-500">m²</span>
                </p>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
    <!-- Conquistas Desbloqueadas -->
    <?php if (!empty($badges)): ?>
        <div class="plate-card rounded-2xl p-6">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-950">Conquistas Botânicas</h2>
                    <p class="text-xs text-ink-500"><?= count($badges) ?> medalha(s) conquistada(s)</p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($badges as $b): ?>
                    <div class="flex items-center gap-3 rounded-xl border border-stone-line bg-canvas p-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-canopy-900 text-canvas">
                            <?= icon('award', 'w-5 h-5') ?>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink-950"><?= e($b['name']) ?></p>
                            <p class="truncate text-[11px] text-ink-500"><?= e($b['description']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Árvores Catalogadas pelo Guardião -->
    <div>
        <div class="mb-5 flex items-end justify-between">
            <div>
                <h2 class="font-display text-2xl font-semibold text-ink-950">Acervo Catalogado</h2>
                <p class="text-xs text-ink-500">Espécimes georreferenciados por <?= e($guardian['name']) ?></p>
            </div>
        </div>

        <?php if (empty($trees)): ?>
            <div class="plate-card rounded-2xl py-12 text-center text-sm text-ink-400">
                Este guardião ainda não possui árvores públicas catalogadas.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($trees as $tree): ?>
                    <?php $meta = tree_status_meta((string) $tree['status_name']); ?>
                    <a href="<?= url('arvore/' . $tree['id']) ?>"
                       class="plate-card group flex flex-col overflow-hidden rounded-2xl">
                        <div class="relative aspect-[16/11] overflow-hidden bg-linen">
                            <img src="<?= e(tree_thumb_url((string) $tree['photo'])) ?>"
                                 alt="<?= e($tree['species_name']) ?>"
                                 loading="lazy"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                            <span class="absolute left-3 top-3 rounded-md bg-ink-950/75 px-2 py-0.5 font-mono text-[11px] font-medium text-canvas">
                                <?= e(specimen_code((int) $tree['id'])) ?>
                            </span>
                            <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full border bg-surface/95 px-2.5 py-0.5 text-[11px] font-semibold text-ink-900">
                                <span class="h-1.5 w-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                <?= e($tree['status_name']) ?>
                            </span>
                        </div>
                        <div class="p-4">
                            <h3 class="font-display text-base font-semibold text-ink-950 group-hover:text-canopy-800">
                                <?= e($tree['species_name']) ?>
                            </h3>
                            <p class="mt-1 truncate text-xs text-ink-500">
                                <?= e($tree['address'] ?: date('d/m/Y', strtotime((string) $tree['created_at']))) ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Árvores Apadrinhadas / Acompanhadas -->
    <?php if (!empty($followedTrees)): ?>
        <div class="plate-card rounded-2xl p-6">
            <h2 class="font-display text-lg font-semibold text-ink-950">Árvores Apadrinhadas</h2>
            <p class="mb-4 text-xs text-ink-500">Espécimes acompanhados de perto por este guardião</p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($followedTrees as $ft): ?>
                    <a href="<?= url('arvore/' . $ft['id']) ?>"
                       class="flex items-center gap-3 rounded-xl border border-stone-line bg-canvas/70 p-2.5 hover:border-canopy-300 hover:bg-surface">
                        <img src="<?= e(tree_thumb_url((string) $ft['photo'])) ?>" alt="<?= e($ft['species_name']) ?>"
                             loading="lazy" class="h-12 w-12 shrink-0 rounded-lg object-cover bg-linen">
                        <div class="min-w-0">
                            <p class="truncate font-display text-sm font-semibold text-ink-950">
                                <?= e($ft['species_name']) ?>
                            </p>
                            <p class="truncate font-mono text-[11px] text-ink-400">
                                <?= e(specimen_code((int) $ft['id'])) ?> · <?= e($ft['status_name']) ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
