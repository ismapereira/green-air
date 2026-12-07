<?php
/**
 * Catálogo Público de Árvores (/arvores) — Green Air v4.0
 * Galeria editorial filtrável, pesquisável e paginada
 *
 * @var array $trees
 * @var array $meta
 * @var array $filters
 * @var array $species
 * @var array $statuses
 */

$buildPageUrl = static function (int $targetPage) use ($filters): string {
    $q = array_filter([
        'q'          => $filters['q'] ?? '',
        'species_id' => $filters['species_id'] ?? '',
        'status_id'  => $filters['status_id'] ?? '',
        'size'       => $filters['size'] ?? '',
        'sort'       => ($filters['sort'] ?? 'recent') !== 'recent' ? $filters['sort'] : '',
        'page'       => $targetPage > 1 ? $targetPage : '',
    ], static fn($v) => $v !== '' && $v !== null);

    $qs = http_build_query($q);
    return url('arvores' . ($qs ? '?' . $qs : ''));
};

$hasFilters = !empty($filters['q']) || !empty($filters['species_id']) || !empty($filters['status_id']) || !empty($filters['size']);
?>

<!-- Cabeçalho Editorial -->
<section class="border-b border-stone-line bg-surface py-10">
    <div class="mx-auto flex max-w-7xl flex-col justify-between gap-6 px-4 sm:px-6 lg:flex-row lg:items-end lg:px-8">
        <div>
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                Herbário Urbano · Acervo Aberto
            </p>
            <h1 class="mt-1.5 font-display text-3xl font-semibold tracking-tight text-ink-950 sm:text-4xl">
                Catálogo Botânico
            </h1>
            <p class="mt-2 text-sm text-ink-600">
                <?= number_format((int) ($meta['total'] ?? 0), 0, ',', '.') ?> árvore(s) catalogada(s) neste recorte.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="<?= url('mapa') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-4 py-2.5 text-xs font-semibold text-ink-800 hover:bg-linen">
                <?= icon('map', 'w-4 h-4 text-canopy-700') ?>
                Ver no Mapa
            </a>
            <a href="<?= url('api/arvores/export?format=csv') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-4 py-2.5 font-mono text-xs font-medium text-ink-700 hover:bg-linen">
                <?= icon('download', 'w-3.5 h-3.5') ?>
                CSV
            </a>
            <a href="<?= url('cadastrar-arvore') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                <?= icon('plus', 'w-4 h-4') ?>
                Catalogar Árvore
            </a>
        </div>
    </div>
</section>

<!-- Barra de Filtros -->
<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <form method="GET" action="<?= url('arvores') ?>" class="plate-card mb-8 rounded-2xl p-4 sm:p-5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <label for="cat-q" class="sr-only">Buscar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400">
                        <?= icon('search', 'w-4 h-4') ?>
                    </span>
                    <input type="text" id="cat-q" name="q" value="<?= e($filters['q'] ?? '') ?>"
                           placeholder="Espécie, nome científico ou endereço..."
                           class="w-full rounded-xl border border-stone-line bg-canvas py-2.5 pl-10 pr-4 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                </div>
            </div>

            <div class="lg:col-span-3">
                <select name="species_id" aria-label="Espécie"
                        class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                    <option value="">Todas as espécies</option>
                    <?php foreach ($species as $sp): ?>
                        <option value="<?= (int) $sp['id'] ?>" <?= (string) ($filters['species_id'] ?? '') === (string) $sp['id'] ? 'selected' : '' ?>>
                            <?= e($sp['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="lg:col-span-2">
                <select name="status_id" aria-label="Status"
                        class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                    <option value="">Todos os status</option>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= (int) $st['id'] ?>" <?= (string) ($filters['status_id'] ?? '') === (string) $st['id'] ? 'selected' : '' ?>>
                            <?= e($st['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="lg:col-span-2">
                <select name="size" aria-label="Porte"
                        class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                    <option value="">Qualquer porte</option>
                    <?php foreach (['Pequeno', 'Médio', 'Grande'] as $sz): ?>
                        <option value="<?= $sz ?>" <?= ($filters['size'] ?? '') === $sz ? 'selected' : '' ?>><?= $sz ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-center gap-2 lg:col-span-1">
                <button type="submit"
                        class="w-full rounded-xl bg-canopy-900 px-4 py-2.5 text-sm font-semibold text-canvas hover:bg-canopy-800">
                    Filtrar
                </button>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-stone-line pt-3 text-xs text-ink-500">
            <div class="flex items-center gap-2">
                <span>Ordenar por:</span>
                <?php
                $sorts = ['recent' => 'Mais recentes', 'species' => 'Espécie (A–Z)', 'oldest' => 'Mais antigas'];
                $activeSort = $filters['sort'] ?? 'recent';
                foreach ($sorts as $key => $label):
                    $qs = http_build_query(array_filter(array_merge($filters, ['sort' => $key, 'page' => ''])));
                ?>
                    <a href="<?= url('arvores?' . $qs) ?>"
                       class="rounded-lg px-2.5 py-1 font-medium transition-colors <?= $activeSort === $key ? 'bg-canopy-50 text-canopy-900' : 'hover:bg-linen' ?>">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($hasFilters): ?>
                <a href="<?= url('arvores') ?>" class="font-semibold text-terracotta-600 hover:underline">
                    Limpar filtros
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Grid de Pranchas Botânicas -->
    <?php if (empty($trees)): ?>
        <div class="plate-card rounded-2xl py-16 text-center px-6">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-linen text-ink-500">
                <?= icon('tree', 'w-6 h-6') ?>
            </span>
            <h2 class="mt-4 font-display text-xl font-semibold text-ink-950">Nenhuma árvore encontrada</h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-500">
                Não encontramos espécimes com os critérios selecionados. Experimente limpar os filtros ou contribuir com um novo cadastro.
            </p>
            <div class="mt-6 flex justify-center gap-3">
                <?php if ($hasFilters): ?>
                    <a href="<?= url('arvores') ?>" class="rounded-xl border border-stone-line bg-canvas px-4 py-2.5 text-sm font-semibold text-ink-800 hover:bg-linen">
                        Limpar filtros
                    </a>
                <?php endif; ?>
                <a href="<?= url('cadastrar-arvore') ?>" class="rounded-xl bg-canopy-900 px-4 py-2.5 text-sm font-semibold text-canvas hover:bg-canopy-800">
                    Catalogar Árvore
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($trees as $tree): ?>
                <?php $metaStatus = tree_status_meta((string) $tree['status_name']); ?>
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
                            <span class="h-1.5 w-1.5 rounded-full <?= $metaStatus['dot'] ?>"></span>
                            <?= e($tree['status_name']) ?>
                        </span>
                        <?php if (!empty($tree['size'])): ?>
                            <span class="absolute bottom-3 right-3 rounded-full bg-surface/90 px-2.5 py-0.5 text-[11px] font-medium text-ink-700">
                                <?= e($tree['size']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-1 flex-col justify-between p-5">
                        <div>
                            <h2 class="font-display text-lg font-semibold text-ink-950 group-hover:text-canopy-800">
                                <?= e($tree['species_name']) ?>
                            </h2>
                            <?php if (!empty($tree['scientific_name'])): ?>
                                <p class="mt-0.5 font-display text-xs italic text-ink-500">
                                    <?= e($tree['scientific_name']) ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($tree['address'])): ?>
                                <p class="mt-2.5 flex items-center gap-1.5 text-xs text-ink-500">
                                    <?= icon('pin', 'w-3.5 h-3.5 text-ink-400') ?>
                                    <span class="truncate"><?= e($tree['address']) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="mt-4 flex items-center justify-between border-t border-stone-line pt-3 text-[11px] text-ink-400">
                            <span>por <strong class="font-medium text-ink-700"><?= e($tree['user_name']) ?></strong></span>
                            <span class="font-mono"><?= date('d/m/Y', strtotime($tree['created_at'])) ?></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Paginação -->
        <?php if (($meta['totalPages'] ?? 1) > 1): ?>
            <?php $cur = (int) $meta['page']; $last = (int) $meta['totalPages']; ?>
            <nav class="mt-10 flex items-center justify-center gap-2" aria-label="Paginação do catálogo">
                <?php if ($cur > 1): ?>
                    <a href="<?= $buildPageUrl($cur - 1) ?>"
                       class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                        ← Anterior
                    </a>
                <?php endif; ?>
                <span class="rounded-xl bg-linen px-4 py-2 font-mono text-xs font-semibold text-ink-700">
                    Página <?= $cur ?> de <?= $last ?>
                </span>
                <?php if ($cur < $last): ?>
                    <a href="<?= $buildPageUrl($cur + 1) ?>"
                       class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                        Próxima →
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
