<?php
/**
 * Central de Estatísticas e Dados Abertos (/estatisticas) — Green Air v4.0
 *
 * @var array $summary
 * @var array $impact
 * @var array $speciesDistribution
 * @var array $statusDistribution
 * @var array $sizeDistribution
 * @var array $monthlyGrowth
 * @var array $topContributors
 * @var array $latestTrees
 */

$analyticsProps = [
    'impact'              => $impact,
    'speciesDistribution' => [
        'labels' => $speciesDistribution['labels'] ?? [],
        'data'   => $speciesDistribution['data'] ?? [],
    ],
    'statusDistribution'  => [
        'labels' => $statusDistribution['labels'] ?? [],
        'data'   => $statusDistribution['data'] ?? [],
    ],
    'sizeDistribution'    => [
        'labels' => $sizeDistribution['labels'] ?? [],
        'data'   => $sizeDistribution['data'] ?? [],
    ],
    'monthlyGrowth'       => [
        'labels' => $monthlyGrowth['labels'] ?? [],
        'data'   => $monthlyGrowth['data'] ?? [],
    ],
    'exportUrls'          => [
        'csv'     => url('api/arvores/export?format=csv'),
        'geojson' => url('api/arvores/export?format=geojson'),
        'api'     => url('api/mapa/arvores'),
    ],
];
?>

<!-- Cabeçalho Editorial -->
<section class="border-b border-stone-line bg-surface py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                    Observatório Ambiental Aberto
                </p>
                <h1 class="mt-1.5 font-display text-3xl font-semibold tracking-tight text-ink-950 sm:text-4xl">
                    Estatísticas e Dados Abertos
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-ink-600">
                    Indicadores consolidados da arborização urbana, estimativa de impacto climático e exportação direta para estudos científicos e políticas públicas.
                </p>
            </div>
            <a href="<?= url('estatisticas/relatorio') ?>"
               class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas shadow-sm hover:bg-canopy-800">
                <?= icon('document', 'w-4 h-4') ?>
                Boletim Técnico (PDF)
            </a>
        </div>

        <!-- Resumo Numérico -->
        <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-stone-line bg-canvas p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Árvores Mapeadas</p>
                <p class="mt-2 font-mono text-3xl font-semibold text-canopy-900 tabular-nums">
                    <?= number_format((int) ($summary['totalTrees'] ?? 0), 0, ',', '.') ?>
                </p>
            </div>
            <div class="rounded-2xl border border-stone-line bg-canvas p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Espécies Distintas</p>
                <p class="mt-2 font-mono text-3xl font-semibold text-canopy-900 tabular-nums">
                    <?= number_format((int) ($summary['totalSpecies'] ?? 0), 0, ',', '.') ?>
                </p>
            </div>
            <div class="rounded-2xl border border-stone-line bg-canvas p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Guardiões Contribuindo</p>
                <p class="mt-2 font-mono text-3xl font-semibold text-terracotta-600 tabular-nums">
                    <?= number_format((int) ($summary['totalContributors'] ?? 0), 0, ',', '.') ?>
                </p>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8">
    <!-- Ilha React de Gráficos Chart.js + Impacto + Exportação -->
    <?= island('analytics', $analyticsProps) ?>

    <!-- Top Contribuidores e Últimos Espécimes -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Top Contribuidores -->
        <div class="plate-card rounded-2xl p-6">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-950">Maiores Contribuidores</h2>
                    <p class="text-xs text-ink-500">Guardiões em destaque no mapeamento</p>
                </div>
                <a href="<?= url('ranking') ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                    Ver ranking completo →
                </a>
            </div>

            <?php if (empty($topContributors)): ?>
                <p class="py-8 text-center text-sm text-ink-400">Nenhum contribuidor registrado ainda.</p>
            <?php else: ?>
                <div class="divide-y divide-stone-line">
                    <?php foreach ($topContributors as $i => $c): ?>
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg font-mono text-xs font-semibold <?= $i < 3 ? 'bg-canopy-900 text-canvas' : 'bg-linen text-ink-600' ?>">
                                    <?= $i + 1 ?>
                                </span>
                                <div class="min-w-0">
                                    <a href="<?= url('guardiao/' . $c['id']) ?>" class="block truncate text-sm font-semibold text-ink-900 hover:text-canopy-800 hover:underline">
                                        <?= e($c['name']) ?>
                                    </a>
                                    <p class="text-[11px] text-ink-400"><?= e($c['level_name'] ?? 'Bronze') ?></p>
                                </div>
                            </div>
                            <div class="shrink-0 text-right font-mono">
                                <p class="text-xs font-semibold text-canopy-800"><?= (int) $c['total_trees'] ?> árv.</p>
                                <p class="text-[11px] text-ink-400"><?= number_format((int) $c['points'], 0, ',', '.') ?> pts</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Últimas Árvores -->
        <div class="plate-card rounded-2xl p-6">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-950">Registros Mais Recentes</h2>
                    <p class="text-xs text-ink-500">Últimas inserções no atlas</p>
                </div>
                <a href="<?= url('arvores') ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                    Abrir catálogo →
                </a>
            </div>

            <?php if (empty($latestTrees)): ?>
                <p class="py-8 text-center text-sm text-ink-400">Nenhuma árvore cadastrada ainda.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($latestTrees as $tree): ?>
                        <?php $meta = tree_status_meta((string) $tree['status_name']); ?>
                        <a href="<?= url('arvore/' . $tree['id']) ?>"
                           class="flex items-center gap-3 rounded-xl border border-stone-line bg-canvas/60 p-2.5 transition-colors hover:border-canopy-300 hover:bg-surface">
                            <img src="<?= e(tree_thumb_url((string) $tree['photo'])) ?>"
                                 alt="<?= e($tree['species_name']) ?>"
                                 loading="lazy"
                                 class="h-12 w-12 shrink-0 rounded-lg object-cover bg-linen">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-display text-sm font-semibold text-ink-950">
                                    <?= e($tree['species_name']) ?>
                                </p>
                                <p class="truncate text-xs text-ink-500">
                                    por <?= e($tree['user_name']) ?> · <?= date('d/m/Y', strtotime($tree['created_at'])) ?>
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $meta['badge'] ?>">
                                <?= e($tree['status_name']) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
