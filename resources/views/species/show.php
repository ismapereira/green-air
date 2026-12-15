<?php
/**
 * Ficha Enciclopédica Individual de Espécie (/especie/{id}) — Green Air v5.4
 *
 * @var array  $species
 * @var array  $guide
 * @var string $heroUrl
 * @var bool   $hasPhoto
 * @var array  $stats
 * @var array  $trees
 */
?>

<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumb & Ações -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <nav class="flex items-center gap-2 text-xs font-medium text-ink-500" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>" class="hover:text-canopy-800">Início</a>
            <span>/</span>
            <a href="<?= url('especies') ?>" class="hover:text-canopy-800">Guia de Espécies</a>
            <span>/</span>
            <span class="font-semibold text-ink-900"><?= e($species['name']) ?></span>
        </nav>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= url('mapa?species_id=' . $species['id']) ?>"
               class="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                <?= icon('map', 'w-3.5 h-3.5') ?> Ver exemplares no mapa
            </a>
            <a href="<?= url('arvores?species_id=' . $species['id']) ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                <?= icon('grid', 'w-3.5 h-3.5') ?> Filtrar no catálogo
            </a>
        </div>
    </div>

    <!-- Hero Enciclopédico -->
    <div class="plate-card overflow-hidden rounded-3xl">
        <div class="grid grid-cols-1 lg:grid-cols-12">
            <div class="relative min-h-[280px] bg-linen lg:col-span-5">
                <img src="<?= e($heroUrl) ?>" alt="<?= e($species['name']) ?>"
                     class="h-full w-full object-cover">
                <span class="absolute left-4 top-4 rounded-full border border-white/25 bg-ink-950/75 px-3 py-1 text-[11px] font-semibold text-canvas backdrop-blur-sm">
                    <?= e($guide['origin']) ?>
                </span>
            </div>

            <div class="flex flex-col justify-between p-6 sm:p-8 lg:col-span-7">
                <div>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-canopy-700">
                        Família <?= e($guide['family']) ?>
                    </p>
                    <h1 class="mt-1 font-display text-3xl font-semibold text-ink-950 sm:text-4xl">
                        <?= e($species['name']) ?>
                    </h1>
                    <?php if (!empty($species['scientific_name'])): ?>
                        <p class="mt-1 font-display text-lg italic text-ink-500">
                            <?= e($species['scientific_name']) ?>
                        </p>
                    <?php endif; ?>

                    <p class="mt-4 text-sm leading-relaxed text-ink-700">
                        <?= e($guide['summary']) ?>
                    </p>

                    <dl class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Época de Floração</dt>
                            <dd class="mt-1 text-xs font-semibold text-ink-900"><?= e($guide['flowering']) ?></dd>
                        </div>
                        <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Porte Típico</dt>
                            <dd class="mt-1 text-xs font-semibold text-ink-900"><?= e($guide['typical_size']) ?></dd>
                        </div>
                        <div class="rounded-xl border border-stone-line bg-canvas p-3.5 sm:col-span-2">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Uso Urbano & Calçadas</dt>
                            <dd class="mt-1 text-xs leading-relaxed text-ink-800"><?= e($guide['sidewalk_suitability']) ?></dd>
                        </div>
                        <div class="rounded-xl border border-stone-line bg-canvas p-3.5 sm:col-span-2">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-400">Serviços Ecossistêmicos</dt>
                            <dd class="mt-1 text-xs leading-relaxed text-ink-800"><?= e($guide['ecological_benefits']) ?></dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- KPIs Reais da Espécie no Atlas -->
    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Exemplares no Atlas</p>
            <p class="mt-1 font-mono text-2xl font-semibold text-ink-950 tabular-nums"><?= (int) $stats['total'] ?></p>
        </div>
        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Taxa de Saúde</p>
            <p class="mt-1 font-mono text-2xl font-semibold text-status-healthy tabular-nums"><?= e($stats['health_rate']) ?>%</p>
        </div>
        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">CO₂ Estimado / Ano</p>
            <p class="mt-1 font-mono text-2xl font-semibold text-canopy-800 tabular-nums"><?= number_format((int) $stats['co2_kg_year'], 0, ',', '.') ?> kg</p>
        </div>
        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Área de Copa (Sombra)</p>
            <p class="mt-1 font-mono text-2xl font-semibold text-ink-950 tabular-nums"><?= number_format((int) $stats['shade_m2'], 0, ',', '.') ?> m²</p>
        </div>
    </div>

    <!-- Galeria de Exemplares Catalogados -->
    <div class="mt-8">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-display text-xl font-semibold text-ink-950">
                Exemplares catalogados (<?= count($trees) ?>)
            </h2>
            <a href="<?= url('cadastrar-arvore') ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                + Catalogar outro exemplar →
            </a>
        </div>

        <?php if (empty($trees)): ?>
            <div class="plate-card rounded-2xl py-12 text-center text-sm text-ink-500">
                Ainda não há exemplares desta espécie mapeados. Seja o primeiro guardião a catalogar um!
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($trees as $t): ?>
                    <?php $meta = tree_status_meta((string) $t['status_name']); ?>
                    <a href="<?= url('arvore/' . $t['id']) ?>" class="specimen-card group overflow-hidden rounded-2xl">
                        <div class="relative aspect-[16/10] overflow-hidden bg-linen">
                            <img src="<?= e(tree_thumb_url((string) $t['photo'])) ?>"
                                 alt="<?= e($species['name']) ?> <?= e(specimen_code((int) $t['id'])) ?>"
                                 loading="lazy"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute left-3 top-3 rounded-full bg-ink-950/75 px-2.5 py-0.5 font-mono text-[10px] font-semibold text-canvas">
                                <?= e(specimen_code((int) $t['id'])) ?>
                            </span>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $meta['badge'] ?>">
                                    <span class="h-1.5 w-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                    <?= e($t['status_name']) ?>
                                </span>
                                <span class="font-mono text-[11px] text-ink-400">
                                    <?= e($t['size'] ?: 'Porte n/i') ?>
                                </span>
                            </div>
                            <p class="mt-2 truncate text-xs text-ink-700">
                                <?= e($t['address'] ?: number_format((float) $t['latitude'], 5) . ', ' . number_format((float) $t['longitude'], 5)) ?>
                            </p>
                            <p class="mt-1 text-[11px] text-ink-400">
                                por <?= e($t['user_name']) ?> · <?= date('d/m/Y', strtotime((string) $t['created_at'])) ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
