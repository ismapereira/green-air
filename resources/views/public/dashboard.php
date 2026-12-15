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

    <!-- Comparativo entre Bairros / Regiões (Opção 7 — Green Air v5.4) -->
    <?php if (!empty($neighborhoods)): ?>
        <?php $maxRegionTrees = max(1, (int) ($neighborhoods[0]['total'] ?? 1)); ?>
        <div class="plate-card overflow-hidden rounded-2xl">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-stone-line px-6 py-5">
                <div>
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                        Diagnóstico Territorial
                    </p>
                    <h2 class="mt-0.5 font-display text-xl font-semibold text-ink-950">
                        Comparativo entre Bairros e Regiões
                    </h2>
                    <p class="mt-1 text-xs text-ink-500">
                        Distribuição territorial extraída dos endereços mapeados, destacando áreas mais arborizadas e focos de atenção fitossanitária.
                    </p>
                </div>
                <span class="rounded-full border border-stone-line bg-canvas px-3 py-1 font-mono text-[11px] font-semibold text-ink-600">
                    Top <?= count($neighborhoods) ?> regiões
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-stone-line bg-canvas text-[10px] font-bold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th class="px-6 py-3">Bairro / Região</th>
                            <th class="px-4 py-3 text-right">Árvores</th>
                            <th class="px-4 py-3">Proporção Saudável vs. Atenção</th>
                            <th class="px-4 py-3 text-right">Saúde</th>
                            <th class="px-4 py-3 text-right">Atenção / Risco</th>
                            <th class="px-6 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-line">
                        <?php foreach ($neighborhoods as $idx => $reg): ?>
                            <?php
                            $barWidth = max(6, (int) round(($reg['total'] / $maxRegionTrees) * 100));
                            $healthyShare = $reg['total'] > 0 ? (int) round(($reg['healthy'] / $reg['total']) * 100) : 0;
                            ?>
                            <tr class="hover:bg-canvas/70">
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md font-mono text-[11px] font-semibold <?= $idx < 3 ? 'bg-canopy-900 text-canvas' : 'bg-linen text-ink-600' ?>">
                                            <?= $idx + 1 ?>
                                        </span>
                                        <span class="font-semibold text-ink-950"><?= e($reg['region']) ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-ink-950 tabular-nums">
                                    <?= (int) $reg['total'] ?>
                                </td>
                                <td class="px-4 py-3.5 min-w-[180px]">
                                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-linen" title="<?= $healthyShare ?>% saudáveis">
                                        <div class="flex h-full overflow-hidden rounded-full" style="width: <?= $barWidth ?>%">
                                            <div class="h-full bg-status-healthy" style="width: <?= $healthyShare ?>%"></div>
                                            <div class="h-full bg-status-pruning" style="width: <?= max(0, 100 - $healthyShare) ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold tabular-nums <?= $reg['health_rate'] >= 75 ? 'text-status-healthy' : ($reg['health_rate'] >= 50 ? 'text-status-pruning' : 'text-status-risk') ?>">
                                    <?= e($reg['health_rate']) ?>%
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono tabular-nums">
                                    <?php if ($reg['attention'] > 0): ?>
                                        <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $reg['risk'] > 0 ? 'border-red-200 bg-red-50 text-red-700' : 'border-amber-200 bg-amber-50 text-amber-800' ?>">
                                            <?= (int) $reg['attention'] ?> pend.<?= $reg['risk'] > 0 ? ' · ' . (int) $reg['risk'] . ' risco' : '' ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-ink-400">0</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                    <a href="<?= url('arvores?q=' . urlencode($reg['region'])) ?>"
                                       class="font-semibold text-canopy-800 hover:underline">
                                        Ver árvores
                                    </a>
                                    <span class="mx-1.5 text-ink-300">·</span>
                                    <a href="<?= url('estatisticas/relatorio?q=' . urlencode($reg['region'])) ?>"
                                       class="font-semibold text-ink-600 hover:text-canopy-800 hover:underline">
                                        Boletim
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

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
