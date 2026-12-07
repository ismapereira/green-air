<?php
/**
 * Boletim Executivo / Relatório Técnico Imprimível (/estatisticas/relatorio) — Green Air v5.1
 * Layout editorial otimizado para impressão A4 / Salvar em PDF para secretarias e pesquisa
 *
 * @var array      $summary
 * @var array      $impact
 * @var array      $speciesDistribution
 * @var array      $statusDistribution
 * @var array      $priorityTrees
 * @var int        $totalMatchedTrees
 * @var array      $speciesList
 * @var array|null $climate
 * @var array      $filters
 */
?>

<section class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:p-0">
    <!-- Barra de Filtros e Botão Imprimir (oculta na impressão) -->
    <div class="plate-card flex flex-col justify-between gap-4 rounded-2xl p-5 lg:flex-row lg:items-end print:hidden">
        <form method="GET" action="<?= url('estatisticas/relatorio') ?>" class="flex flex-1 flex-wrap items-end gap-3">
            <div class="min-w-48 flex-1">
                <label for="rep-q" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-ink-500">
                    Recorte (Bairro, Rua ou Observação)
                </label>
                <input type="text" id="rep-q" name="q" value="<?= e($filters['q'] ?? '') ?>"
                       placeholder="Ex: Centro, Praça, Av. Paulista..."
                       class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2 text-xs text-ink-900 focus:border-canopy-600 focus:outline-none">
            </div>

            <div class="w-48">
                <label for="rep-sp" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-ink-500">
                    Espécie
                </label>
                <select id="rep-sp" name="species_id"
                        class="w-full rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-900 focus:border-canopy-600 focus:outline-none">
                    <option value="">Todas as espécies</option>
                    <?php foreach ($speciesList as $sp): ?>
                        <option value="<?= (int) $sp['id'] ?>" <?= (int) ($filters['species_id'] ?? 0) === (int) $sp['id'] ? 'selected' : '' ?>>
                            <?= e($sp['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="w-48">
                <label for="rep-pri" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-ink-500">
                    Escopo da Lista
                </label>
                <select id="rep-pri" name="only_priority"
                        class="w-full rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-900 focus:border-canopy-600 focus:outline-none">
                    <option value="1" <?= !empty($filters['only_priority']) ? 'selected' : '' ?>>Apenas Risco / Poda / Doentes</option>
                    <option value="0" <?= empty($filters['only_priority']) ? 'selected' : '' ?>>Todas as árvores do recorte</option>
                </select>
            </div>

            <button type="submit" class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                Atualizar recorte
            </button>
        </form>

        <div class="flex shrink-0 items-center gap-2">
            <a href="<?= url('estatisticas') ?>"
               class="rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-xs font-semibold text-ink-700 hover:bg-linen">
                ← Voltar
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas shadow-sm hover:bg-canopy-800">
                <?= icon('document', 'w-4 h-4') ?> Imprimir / Salvar PDF
            </button>
        </div>
    </div>

    <!-- Documento Executivo A4 -->
    <article class="overflow-hidden rounded-3xl border border-stone-line bg-white shadow-sm print:rounded-none print:border-0 print:shadow-none">
        <!-- Cabeçalho Oficial do Boletim -->
        <div class="border-b-2 border-canopy-900 bg-canopy-950 px-6 py-6 text-canvas sm:px-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.2em] text-canopy-300">
                        Green Air · Atlas Colaborativo de Arborização Urbana
                    </p>
                    <h1 class="mt-1 font-display text-2xl font-semibold text-white sm:text-3xl">
                        Boletim Técnico & Fila Prioritária de Manejo
                    </h1>
                    <p class="mt-1 text-xs text-canopy-200/85">
                        Relatório consolidado para gestão pública, defesa civil, educação ambiental e pesquisa urbana.
                    </p>
                </div>
                <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-right font-mono text-[11px]">
                    <p class="text-canopy-200">Emissão</p>
                    <p class="font-semibold text-white"><?= date('d/m/Y H:i') ?></p>
                    <?php if (!empty($filters['q'])): ?>
                        <p class="mt-1 text-[10px] text-terracotta-200">Recorte: <?= e($filters['q']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="space-y-8 p-6 sm:p-8">
            <!-- 1. Indicadores Consolidados -->
            <div>
                <h2 class="mb-3 font-mono text-[11px] font-bold uppercase tracking-[0.16em] text-canopy-700">
                    01 / Indicadores Gerais e Impacto Ecológico
                </h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                        <p class="text-[10px] font-bold uppercase text-ink-400">Árvores Ativas</p>
                        <p class="mt-1 font-mono text-xl font-bold text-canopy-900"><?= number_format((int) ($summary['totalTrees'] ?? 0), 0, ',', '.') ?></p>
                    </div>
                    <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                        <p class="text-[10px] font-bold uppercase text-ink-400">Espécies</p>
                        <p class="mt-1 font-mono text-xl font-bold text-ink-950"><?= number_format((int) ($summary['totalSpecies'] ?? 0), 0, ',', '.') ?></p>
                    </div>
                    <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                        <p class="text-[10px] font-bold uppercase text-ink-400">Saúde Arbórea</p>
                        <p class="mt-1 font-mono text-xl font-bold text-status-healthy"><?= e($impact['healthRate'] ?? 0) ?>%</p>
                    </div>
                    <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                        <p class="text-[10px] font-bold uppercase text-ink-400">CO₂ / Ano</p>
                        <p class="mt-1 font-mono text-xl font-bold text-ink-950"><?= number_format((int) ($impact['co2PerYearKg'] ?? 0), 0, ',', '.') ?> <span class="text-xs font-normal">kg</span></p>
                    </div>
                    <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                        <p class="text-[10px] font-bold uppercase text-ink-400">Copa / Sombra</p>
                        <p class="mt-1 font-mono text-xl font-bold text-terracotta-600"><?= number_format((int) ($impact['canopyShadeM2'] ?? 0), 0, ',', '.') ?> <span class="text-xs font-normal">m²</span></p>
                    </div>
                    <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                        <p class="text-[10px] font-bold uppercase text-ink-400">Clima / Ar</p>
                        <?php if ($climate && $climate['temperature_c'] !== null): ?>
                            <p class="mt-1 font-mono text-base font-bold text-ink-950"><?= number_format((float) $climate['temperature_c'], 1) ?>°C</p>
                            <p class="text-[10px] text-ink-500">AQI: <?= e($climate['aqi_label']) ?></p>
                        <?php else: ?>
                            <p class="mt-1 font-mono text-sm text-ink-400">N/D</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 2. Diagnóstico Fitossanitário & Top Espécies -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="rounded-2xl border border-stone-line p-4">
                    <h2 class="mb-3 font-mono text-[11px] font-bold uppercase tracking-[0.16em] text-canopy-700">
                        02 / Distribuição por Estado Fitossanitário
                    </h2>
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-stone-line text-[10px] uppercase text-ink-400">
                            <tr>
                                <th class="pb-2">Estado</th>
                                <th class="pb-2 text-right">Indivíduos</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-line">
                            <?php foreach (($statusDistribution['items'] ?? []) as $st): ?>
                                <tr>
                                    <td class="py-2 font-medium text-ink-800"><?= e($st['status_name']) ?></td>
                                    <td class="py-2 text-right font-mono font-semibold text-ink-950"><?= number_format((int) $st['total'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="rounded-2xl border border-stone-line p-4">
                    <h2 class="mb-3 font-mono text-[11px] font-bold uppercase tracking-[0.16em] text-canopy-700">
                        03 / Principais Espécies Catalogadas (Top 8)
                    </h2>
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-stone-line text-[10px] uppercase text-ink-400">
                            <tr>
                                <th class="pb-2">Espécie</th>
                                <th class="pb-2 text-right">Indivíduos</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-line">
                            <?php foreach (array_slice(($speciesDistribution['items'] ?? []), 0, 8) as $sp): ?>
                                <tr>
                                    <td class="py-2">
                                        <span class="font-medium text-ink-900"><?= e($sp['species_name']) ?></span>
                                        <?php if (!empty($sp['scientific_name'])): ?>
                                            <span class="ml-1 font-display text-[11px] italic text-ink-500">(<?= e($sp['scientific_name']) ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2 text-right font-mono font-semibold text-ink-950"><?= number_format((int) $sp['total'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Fila Prioritária de Manejo Urbano -->
            <div>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-mono text-[11px] font-bold uppercase tracking-[0.16em] text-terracotta-600">
                        04 / <?= !empty($filters['only_priority']) ? 'Fila Prioritária de Manejo (Risco, Doentes e Poda)' : 'Inventário Completo do Recorte' ?>
                    </h2>
                    <span class="font-mono text-xs text-ink-500">
                        <?= number_format($totalMatchedTrees, 0, ',', '.') ?> ocorrência(s) listada(s)
                    </span>
                </div>

                <?php if (empty($priorityTrees)): ?>
                    <div class="rounded-2xl border border-stone-line bg-canvas p-8 text-center text-sm text-ink-500">
                        Nenhuma ocorrência encontrada para os filtros selecionados neste recorte.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto rounded-2xl border border-stone-line">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-stone-line bg-canvas text-[10px] font-bold uppercase tracking-wider text-ink-500">
                                <tr>
                                    <th class="px-3.5 py-2.5">Código</th>
                                    <th class="px-3.5 py-2.5">Espécie / Porte</th>
                                    <th class="px-3.5 py-2.5">Prioridade / Estado</th>
                                    <th class="px-3.5 py-2.5">Endereço & GPS</th>
                                    <th class="px-3.5 py-2.5">Observações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-line">
                                <?php foreach ($priorityTrees as $t): ?>
                                    <?php $meta = tree_status_meta((string) $t['status_name']); ?>
                                    <tr class="align-top">
                                        <td class="whitespace-nowrap px-3.5 py-2.5 font-mono font-semibold text-canopy-900">
                                            <a href="<?= url('arvore/' . $t['id']) ?>" class="hover:underline">
                                                <?= e(specimen_code((int) $t['id'])) ?>
                                            </a>
                                        </td>
                                        <td class="px-3.5 py-2.5">
                                            <p class="font-semibold text-ink-950"><?= e($t['species_name']) ?></p>
                                            <p class="text-[11px] text-ink-500">
                                                <?= !empty($t['size']) ? 'Porte ' . e($t['size']) : 'Porte N/I' ?>
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap px-3.5 py-2.5">
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $meta['badge'] ?>">
                                                <span class="h-1.5 w-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                                <?= e($t['status_name']) ?>
                                            </span>
                                        </td>
                                        <td class="px-3.5 py-2.5">
                                            <p class="text-ink-800"><?= e($t['address'] ?: 'Sem logradouro informado') ?></p>
                                            <a href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($t['latitude'] . ',' . $t['longitude']) ?>"
                                               target="_blank" rel="noopener noreferrer"
                                               class="font-mono text-[10px] text-canopy-800 hover:underline">
                                                <?= number_format((float) $t['latitude'], 5) ?>, <?= number_format((float) $t['longitude'], 5) ?>
                                            </a>
                                        </td>
                                        <td class="max-w-xs px-3.5 py-2.5 text-ink-600">
                                            <?= !empty($t['observations']) ? e(mb_strimwidth((string) $t['observations'], 0, 140, '...')) : '—' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Rodapé Metodológico -->
            <div class="border-t border-stone-line pt-4 text-[11px] leading-relaxed text-ink-500">
                <p>
                    <strong>Metodologia & Dados Abertos:</strong> As estimativas anuais de sequestro de CO₂ e cobertura de sombra são calculadas proporcionalmente ao porte arbóreo catalogado. Os dados completos em GeoJSON e CSV estão disponíveis em aberto em <span class="font-mono text-ink-700"><?= e(url('estatisticas')) ?></span> sob licença MIT.
                </p>
            </div>
        </div>
    </article>
</section>
