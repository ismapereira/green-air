<?php
/**
 * Enciclopédia / Guia Interativo de Espécies (/especies) — Green Air v5.4
 *
 * @var array  $speciesList
 * @var string $search
 * @var string $originFilter
 * @var int    $totalSpecies
 * @var int    $nativeCount
 * @var int    $totalCatalogedTrees
 */
?>

<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <!-- Cabeçalho Editorial -->
    <div class="flex flex-col justify-between gap-6 border-b border-stone-line pb-8 md:flex-row md:items-end">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-canopy-200 bg-canopy-50 px-3 py-1 font-mono text-[11px] font-semibold uppercase tracking-wider text-canopy-800">
                <?= icon('leaf', 'w-3.5 h-3.5') ?> Enciclopédia Botânica Urbana
            </span>
            <h1 class="mt-3 font-display text-3xl font-semibold tracking-tight text-ink-950 sm:text-4xl">
                Guia de Espécies do Atlas
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-600">
                Explore características botânicas, origem, época de floração, compatibilidade com calçadas e a distribuição real de cada espécie mapeada pela comunidade.
            </p>
        </div>

        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="plate-card rounded-2xl px-4 py-3">
                <p class="font-mono text-xl font-semibold text-canopy-900 tabular-nums"><?= (int) $totalSpecies ?></p>
                <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Espécies</p>
            </div>
            <div class="plate-card rounded-2xl px-4 py-3">
                <p class="font-mono text-xl font-semibold text-status-healthy tabular-nums"><?= (int) $nativeCount ?></p>
                <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Nativas</p>
            </div>
            <div class="plate-card rounded-2xl px-4 py-3">
                <p class="font-mono text-xl font-semibold text-ink-950 tabular-nums"><?= (int) $totalCatalogedTrees ?></p>
                <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Exemplares</p>
            </div>
        </div>
    </div>

    <!-- Busca & Filtros de Origem -->
    <form method="GET" action="<?= url('especies') ?>" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative flex-1 sm:max-w-md">
            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400">
                <?= icon('search', 'w-4 h-4') ?>
            </span>
            <input type="text" name="q" value="<?= e($search) ?>"
                   placeholder="Buscar por nome popular ou nome científico..."
                   class="w-full rounded-xl border border-stone-line bg-surface py-2.5 pl-10 pr-4 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:outline-none">
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php
            $originTabs = [
                'todas'   => 'Todas',
                'nativa'  => 'Nativas do Brasil',
                'exotica' => 'Exóticas adaptadas',
            ];
            foreach ($originTabs as $slug => $label):
                $active = $originFilter === $slug;
            ?>
                <a href="<?= url('especies?origem=' . $slug . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
                   class="rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors <?= $active
                        ? 'border-canopy-900 bg-canopy-900 text-canvas'
                        : 'border-stone-line bg-surface text-ink-700 hover:bg-linen' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
            <button type="submit" class="rounded-xl bg-canopy-800 px-4 py-2 text-xs font-semibold text-white hover:bg-canopy-900">
                Filtrar
            </button>
        </div>
    </form>

    <!-- Grade Enciclopédica -->
    <?php if (empty($speciesList)): ?>
        <div class="plate-card mt-8 rounded-2xl py-16 text-center">
            <p class="font-display text-lg font-semibold text-ink-900">Nenhuma espécie encontrada</p>
            <p class="mt-1 text-xs text-ink-500">Tente limpar o filtro ou buscar por outro termo botânico.</p>
            <a href="<?= url('especies') ?>" class="mt-4 inline-flex rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas">
                Ver todas as espécies
            </a>
        </div>
    <?php else: ?>
        <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($speciesList as $sp): ?>
                <?php $guide = $sp['guide']; ?>
                <article class="specimen-card group flex flex-col overflow-hidden rounded-2xl">
                    <a href="<?= url('especie/' . $sp['id']) ?>" class="relative block aspect-[16/10] overflow-hidden bg-linen">
                        <img src="<?= e($sp['thumb_url']) ?>" alt="<?= e($sp['name']) ?>" loading="lazy"
                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
                            <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider backdrop-blur-sm <?= $guide['origin_slug'] === 'nativa'
                                ? 'border-emerald-300/60 bg-emerald-950/75 text-emerald-100'
                                : 'border-stone-line/60 bg-ink-950/75 text-canvas' ?>">
                                <?= e($guide['origin_slug'] === 'nativa' ? 'Nativa' : ($guide['origin_slug'] === 'exotica' ? 'Exótica' : 'Atlas')) ?>
                            </span>
                        </div>
                        <span class="absolute bottom-3 right-3 rounded-full bg-ink-950/75 px-2.5 py-1 font-mono text-[11px] font-semibold text-canvas backdrop-blur-sm">
                            <?= (int) $sp['total_trees'] ?> exemplar(es)
                        </span>
                    </a>

                    <div class="flex flex-1 flex-col justify-between p-5">
                        <div>
                            <h2 class="font-display text-xl font-semibold text-ink-950">
                                <a href="<?= url('especie/' . $sp['id']) ?>" class="hover:text-canopy-700">
                                    <?= e($sp['name']) ?>
                                </a>
                            </h2>
                            <?php if (!empty($sp['scientific_name'])): ?>
                                <p class="font-display text-xs italic text-ink-500"><?= e($sp['scientific_name']) ?></p>
                            <?php endif; ?>

                            <p class="mt-3 line-clamp-3 text-xs leading-relaxed text-ink-600">
                                <?= e($guide['summary']) ?>
                            </p>
                        </div>

                        <div class="mt-4 space-y-2 border-t border-stone-line pt-3.5 text-[11px] text-ink-600">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-ink-500">Floração:</span>
                                <span class="truncate text-right font-medium text-ink-800"><?= e($guide['flowering']) ?></span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-ink-500">Saúde no atlas:</span>
                                <span class="font-mono font-semibold text-status-healthy">
                                    <?= $sp['total_trees'] > 0 ? e($sp['health_rate']) . '% saudáveis' : 'Sem registros ainda' ?>
                                </span>
                            </div>
                            <div class="pt-1.5 flex items-center justify-between">
                                <a href="<?= url('especie/' . $sp['id']) ?>" class="inline-flex items-center gap-1 text-xs font-semibold text-canopy-800 hover:underline">
                                    Abrir ficha completa <?= icon('arrow-right', 'w-3.5 h-3.5') ?>
                                </a>
                                <a href="<?= url('mapa?species_id=' . $sp['id']) ?>" class="inline-flex items-center gap-1 text-[11px] font-semibold text-ink-500 hover:text-canopy-800">
                                    <?= icon('map', 'w-3.5 h-3.5') ?> Ver no mapa
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
