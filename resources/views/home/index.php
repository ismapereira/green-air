<?php
/**
 * Homepage Editorial — Green Air v4.0 ("Herbário Contemporâneo")
 *
 * @var array $summary
 * @var array $impact
 * @var array $latestTrees
 * @var array $topSpecies
 * @var array|null $currentUser
 */
?>

<!-- Hero Editorial Assimétrico -->
<section class="herbarium-grid relative border-b border-stone-line bg-canvas">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 md:py-20 lg:px-8 lg:py-24">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">

            <!-- Coluna Editorial -->
            <div class="space-y-7 lg:col-span-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-canopy-200 bg-canopy-50 px-3.5 py-1 text-xs font-semibold text-canopy-800">
                    <span class="h-1.5 w-1.5 rounded-full bg-canopy-600"></span>
                    Ciência Cidadã · Dados Abertos · Open Source
                </div>

                <h1 class="font-display text-4xl font-semibold leading-[1.08] tracking-tight text-ink-950 sm:text-5xl lg:text-[3.5rem]">
                    O inventário vivo das <em class="font-normal italic text-canopy-800">árvores urbanas</em> da sua cidade.
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-ink-600 sm:text-lg">
                    Green Air conecta cidadãos, botânicos e gestores públicos para georreferenciar, identificar espécies e acompanhar a saúde da cobertura vegetal com rigor cartográfico e dados abertos.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="<?= url('mapa') ?>"
                       class="inline-flex items-center gap-2 rounded-xl bg-canopy-900 px-6 py-3.5 text-sm font-semibold text-canvas shadow-sm transition-colors hover:bg-canopy-800">
                        <?= icon('map', 'w-4.5 h-4.5') ?>
                        Explorar o Mapa
                    </a>
                    <a href="<?= url($currentUser ? 'cadastrar-arvore' : 'registro') ?>"
                       class="inline-flex items-center gap-2 rounded-xl border border-stone-line bg-surface px-6 py-3.5 text-sm font-semibold text-ink-900 transition-colors hover:border-canopy-300 hover:bg-linen">
                        <?= icon('plus', 'w-4.5 h-4.5 text-canopy-700') ?>
                        <?= $currentUser ? 'Catalogar Árvore' : 'Participar Gratuitamente' ?>
                    </a>
                    <a href="<?= url('arvores') ?>"
                       class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold text-ink-600 hover:text-canopy-900">
                        Ver catálogo <?= icon('arrow-right', 'w-4 h-4') ?>
                    </a>
                </div>
            </div>

            <!-- Coluna Prancha de Herbário (Assinatura Visual) -->
            <div class="lg:col-span-5">
                <?php $featured = $latestTrees[0] ?? null; ?>
                <div class="plate-card relative overflow-hidden rounded-3xl p-4 sm:p-5">
                    <div class="flex items-center justify-between border-b border-stone-line pb-3 text-[11px] font-mono uppercase tracking-[0.14em] text-ink-400">
                        <span>Prancha de Registro</span>
                        <span class="text-canopy-800 font-semibold">
                            <?= $featured ? e(specimen_code((int) $featured['id'])) : '#GA-ATLAS' ?>
                        </span>
                    </div>

                    <?php if ($featured): ?>
                        <?php $fMeta = tree_status_meta((string) $featured['status_name']); ?>
                        <a href="<?= url('arvore/' . $featured['id']) ?>" class="group mt-4 block">
                            <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-linen">
                                <img src="<?= url('uploads/trees/' . $featured['photo']) ?>"
                                     alt="<?= e($featured['species_name']) ?>"
                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                                <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full border bg-surface/95 px-2.5 py-1 text-xs font-semibold text-ink-900 shadow-xs">
                                    <span class="h-2 w-2 rounded-full <?= $fMeta['dot'] ?>"></span>
                                    <?= e($featured['status_name']) ?>
                                </span>
                            </div>

                            <div class="mt-4 flex items-end justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="font-display text-xl font-semibold text-ink-950 group-hover:text-canopy-800">
                                        <?= e($featured['species_name']) ?>
                                    </p>
                                    <?php if (!empty($featured['scientific_name'])): ?>
                                        <p class="font-display text-xs italic text-ink-500">
                                            <?= e($featured['scientific_name']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <span class="shrink-0 font-mono text-[11px] text-ink-500 tabular-nums">
                                    <?= number_format((float) $featured['latitude'], 4) ?>°, <?= number_format((float) $featured['longitude'], 4) ?>°
                                </span>
                            </div>
                        </a>
                    <?php else: ?>
                        <div class="mt-4 flex aspect-[4/3] flex-col items-center justify-center rounded-2xl border border-dashed border-stone-line bg-canvas p-8 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-canopy-50 text-canopy-800">
                                <?= icon('tree', 'w-6 h-6') ?>
                            </span>
                            <p class="mt-4 font-display text-lg font-semibold text-ink-900">
                                Comece o inventário local
                            </p>
                            <p class="mt-1 max-w-xs text-xs leading-relaxed text-ink-500">
                                Fotografe a primeira árvore do seu bairro com GPS automático e abra o acervo público da sua cidade.
                            </p>
                            <a href="<?= url('cadastrar-arvore') ?>" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas">
                                <?= icon('plus', 'w-3.5 h-3.5') ?> Cadastrar primeira árvore
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="mt-4 flex items-center justify-between border-t border-stone-line pt-3 text-xs text-ink-500">
                        <span class="inline-flex items-center gap-1.5">
                            <?= icon('check-circle', 'w-3.5 h-3.5 text-status-healthy') ?>
                            Georreferenciamento GPS aberto
                        </span>
                        <a href="<?= url('api/arvores/export?format=geojson') ?>" class="font-mono text-[11px] font-medium text-canopy-800 hover:underline">
                            GeoJSON →
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Telemetria Viva (Ilha React) -->
<section class="mx-auto -mt-8 max-w-7xl px-4 sm:px-6 lg:px-8 relative z-10">
    <?= island('home-counters', [
        'totalTrees'        => (int) ($summary['totalTrees'] ?? 0),
        'totalSpecies'      => (int) ($summary['totalSpecies'] ?? 0),
        'totalContributors' => (int) ($summary['totalContributors'] ?? 0),
        'co2PerYearKg'      => (int) ($impact['co2PerYearKg'] ?? 0),
    ]) ?>
</section>

<!-- Espécimes Catalogados Recentemente -->
<?php if (!empty($latestTrees)): ?>
<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 md:py-22 lg:px-8">
    <div class="mb-10 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                Acervo Recente
            </p>
            <h2 class="mt-1.5 font-display text-3xl font-semibold tracking-tight text-ink-950">
                Últimas árvores registradas
            </h2>
        </div>
        <a href="<?= url('arvores') ?>"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-canopy-800 hover:text-canopy-950">
            Explorar catálogo completo <?= icon('arrow-right', 'w-4 h-4') ?>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($latestTrees as $tree): ?>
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
                <div class="flex flex-1 flex-col justify-between p-5">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-ink-950 group-hover:text-canopy-800">
                            <?= e($tree['species_name']) ?>
                        </h3>
                        <?php if (!empty($tree['scientific_name'])): ?>
                            <p class="mt-0.5 font-display text-xs italic text-ink-500">
                                <?= e($tree['scientific_name']) ?>
                            </p>
                        <?php endif; ?>
                        <?php if (!empty($tree['address'])): ?>
                            <p class="mt-2.5 flex items-start gap-1.5 text-xs text-ink-500 line-clamp-1">
                                <?= icon('pin', 'w-3.5 h-3.5 mt-0.5 text-ink-400') ?>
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
</section>
<?php endif; ?>

<!-- Metodologia em 3 Passos -->
<section class="border-y border-stone-line bg-surface py-16 md:py-22">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-terracotta-600">
                Fluxo Colaborativo
            </p>
            <h2 class="mt-1.5 font-display text-3xl font-semibold tracking-tight text-ink-950">
                Da rua ao mapa aberto em menos de um minuto
            </h2>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-3">
            <article class="rounded-2xl border border-stone-line bg-canvas p-7">
                <span class="font-mono text-xs font-semibold text-canopy-700">01 / CAPTURA</span>
                <h3 class="mt-3 font-display text-xl font-semibold text-ink-950">Fotografe e georreferencie</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink-600">
                    O GPS captura automaticamente a coordenada exata e preenche o endereço. Nossa compressão inteligente otimiza a foto direto no navegador.
                </p>
            </article>

            <article class="rounded-2xl border border-stone-line bg-canvas p-7">
                <span class="font-mono text-xs font-semibold text-canopy-700">02 / IDENTIFICAÇÃO</span>
                <h3 class="mt-3 font-display text-xl font-semibold text-ink-950">Classifique espécie e saúde</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink-600">
                    Escolha a espécie com nome científico, informe o porte e o estado fitossanitário — ou marque como não identificada para ajuda da comunidade.
                </p>
            </article>

            <article class="rounded-2xl border border-stone-line bg-canvas p-7">
                <span class="font-mono text-xs font-semibold text-canopy-700">03 / IMPACTO ABERTO</span>
                <h3 class="mt-3 font-display text-xl font-semibold text-ink-950">Conquiste badges e gere ciência</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink-600">
                    Cada registro soma pontos, desbloqueia conquistas e passa a integrar instantaneamente o mapa, gráficos e exportações em GeoJSON e CSV.
                </p>
            </article>
        </div>
    </div>
</section>

<!-- Por que mapear árvores urbanas (Bento Assimétrico) -->
<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 md:py-22 lg:px-8">
    <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-5">
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                Infraestrutura Verde
            </p>
            <h2 class="font-display text-3xl font-semibold leading-tight tracking-tight text-ink-950">
                Dados abertos para cidades mais frescas, resilientes e biodiversas
            </h2>
            <p class="text-sm leading-relaxed text-ink-600 sm:text-base">
                Sem inventário confiável, árvores em risco de queda passam despercebidas e bairros sem sombra permanecem invisíveis no planejamento público. O Green Air transforma observação cotidiana em evidência territorial.
            </p>
            <div class="pt-2">
                <a href="<?= url('estatisticas') ?>"
                   class="inline-flex items-center gap-2 rounded-xl border border-stone-line bg-surface px-5 py-2.5 text-sm font-semibold text-ink-900 hover:border-canopy-400">
                    <?= icon('chart', 'w-4 h-4 text-canopy-700') ?>
                    Explorar dados e impacto
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-7">
            <div class="plate-card rounded-2xl p-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-terracotta-50 text-terracotta-600">
                    <?= icon('thermometer', 'w-5 h-5') ?>
                </span>
                <h3 class="mt-4 font-display text-lg font-semibold text-ink-950">Conforto Térmico</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-600">
                    Áreas densamente arborizadas reduzem a temperatura superficial em até 8°C, combatendo ilhas de calor urbanas.
                </p>
            </div>

            <div class="plate-card rounded-2xl p-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-canopy-50 text-canopy-700">
                    <?= icon('wind', 'w-5 h-5') ?>
                </span>
                <h3 class="mt-4 font-display text-lg font-semibold text-ink-950">Qualidade do Ar</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-600">
                    Cada árvore adulta filtra material particulado e absorve dezenas de quilos de CO₂ ao longo do ano.
                </p>
            </div>

            <div class="plate-card rounded-2xl p-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-status-healthy">
                    <?= icon('seedling', 'w-5 h-5') ?>
                </span>
                <h3 class="mt-4 font-display text-lg font-semibold text-ink-950">Corredores Ecológicos</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-600">
                    Espécies nativas conectam fragmentos verdes e garantem abrigo e alimento para aves e polinizadores.
                </p>
            </div>

            <div class="plate-card rounded-2xl p-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-linen text-ink-800">
                    <?= icon('book', 'w-5 h-5') ?>
                </span>
                <h3 class="mt-4 font-display text-lg font-semibold text-ink-950">Pesquisa e Gestão</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-600">
                    Exporte camadas prontas em GeoJSON e planilhas CSV para estudos acadêmicos, QGIS e planos diretores.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Final Editorial -->
<section class="mx-auto max-w-7xl px-4 pb-8 sm:px-6 lg:px-8">
    <div class="rounded-3xl bg-canopy-950 px-6 py-14 text-center text-canvas sm:px-12">
        <p class="font-mono text-[11px] uppercase tracking-[0.2em] text-canopy-300">
            Comece hoje no seu bairro
        </p>
        <h2 class="mx-auto mt-3 max-w-2xl font-display text-3xl font-semibold tracking-tight text-white sm:text-4xl">
            Cada árvore catalogada torna a cidade mais visível e protegida.
        </h2>
        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a href="<?= url('mapa') ?>"
               class="inline-flex items-center gap-2 rounded-xl bg-canvas px-6 py-3.5 text-sm font-semibold text-canopy-950 hover:bg-linen">
                <?= icon('map', 'w-4 h-4') ?>
                Abrir Mapa Interativo
            </a>
            <a href="<?= url('ranking') ?>"
               class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-6 py-3.5 text-sm font-semibold text-white hover:bg-white/10">
                <?= icon('trophy', 'w-4 h-4') ?>
                Conhecer os Guardiões
            </a>
        </div>
    </div>
</section>
