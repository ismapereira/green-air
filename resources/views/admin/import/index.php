<?php
/**
 * Importador em Lote CSV / GeoJSON (/admin/importar) — Green Air v5.3
 *
 * @var array|null $preview
 * @var array|null $result
 * @var string     $csrfToken
 */
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-ink-950">Importação em Lote (CSV / GeoJSON)</h1>
            <p class="mt-1 text-sm text-ink-500">
                Importe inventários municipais, levantamentos acadêmicos ou camadas do QGIS diretamente para o atlas.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= url('admin/importar/modelo?format=csv') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                <?= icon('download', 'w-3.5 h-3.5 text-canopy-700') ?> Modelo CSV
            </a>
            <a href="<?= url('admin/importar/modelo?format=geojson') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                <?= icon('download', 'w-3.5 h-3.5 text-canopy-700') ?> Modelo GeoJSON
            </a>
        </div>
    </div>

    <!-- Ilha React: Importador Assíncrono em Lotes (200 árvores/lote sem timeout) -->
    <?= island('bulk-import', [
        'batchUrl'      => 'admin/importar/lote',
        'treesAdminUrl' => url('admin/arvores'),
    ]) ?>

    <!-- Alternativa Clássica Server-Side (Fallback sem JS até 2.000 árvores) -->
    <details class="plate-card rounded-2xl p-5" <?= is_array($preview) ? 'open' : '' ?>>
        <summary class="cursor-pointer text-xs font-semibold text-ink-600 hover:text-canopy-900">
            Usar modo clássico server-side (envio único até 2.000 linhas)
        </summary>
        <form method="POST" action="<?= url('admin/importar') ?>" enctype="multipart/form-data"
              class="mt-4 space-y-5 border-t border-stone-line pt-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken ?? '') ?>">

        <div>
            <label for="dataset" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-ink-600">
                Arquivo de Inventário (.csv ou .geojson — máx. 3 MB / até 2.000 árvores por lote)
            </label>
            <input type="file" id="dataset" name="dataset" required accept=".csv,.geojson,.json"
                   class="block w-full rounded-xl border border-dashed border-stone-line bg-canvas px-4 py-3 text-xs text-ink-800 file:mr-4 file:rounded-lg file:border-0 file:bg-canopy-900 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-canvas hover:file:bg-canopy-800">
            <p class="mt-2 text-xs text-ink-500">
                Colunas aceitas: <code>especie</code>, <code>nome_cientifico</code>, <code>status</code>, <code>porte</code>, <code>idade_aprox</code>, <code>latitude</code>, <code>longitude</code>, <code>endereco</code> e <code>observacoes</code>. Suporta separador <code>;</code> (Excel PT-BR) ou <code>,</code>.
            </p>
        </div>

        <label class="flex items-start gap-2.5 rounded-xl border border-stone-line bg-canvas p-3.5 text-xs text-ink-700">
            <input type="checkbox" name="create_missing_species" value="1"
                   <?= !empty($createMissingSpecies) ? 'checked' : '' ?>
                   class="mt-0.5 rounded border-stone-line text-canopy-800 focus:ring-canopy-600">
            <span>
                <strong class="font-semibold text-ink-900">Criar automaticamente espécies novas</strong>
                <span class="block text-ink-500">Se desmarcado, espécies não encontradas no catálogo serão vinculadas como "Não identificada".</span>
            </span>
        </label>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" name="mode" value="preview"
                    class="inline-flex items-center gap-2 rounded-xl border border-canopy-300 bg-canopy-50 px-5 py-2.5 text-xs font-semibold text-canopy-900 hover:bg-canopy-100">
                <?= icon('eye', 'w-4 h-4') ?> Validar e Pré-visualizar (Dry-Run)
            </button>
            <button type="submit" name="mode" value="commit"
                    class="inline-flex items-center gap-2 rounded-xl bg-canopy-900 px-5 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                <?= icon('check', 'w-4 h-4') ?> Importar Agora para o Atlas
            </button>
        </div>
        </form>
    </details>

    <!-- Resultado / Pré-visualização -->
    <?php if (is_array($preview)): ?>
        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div class="plate-card rounded-2xl p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Formato</p>
                    <p class="mt-1 font-mono text-lg font-semibold uppercase text-ink-950"><?= e($preview['format']) ?></p>
                </div>
                <div class="plate-card rounded-2xl p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Linhas Lidas</p>
                    <p class="mt-1 font-mono text-lg font-semibold text-ink-950"><?= (int) $preview['total_rows'] ?></p>
                </div>
                <div class="plate-card rounded-2xl p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Registros Válidos</p>
                    <p class="mt-1 font-mono text-lg font-semibold text-status-healthy"><?= count($preview['valid']) ?></p>
                </div>
                <div class="plate-card rounded-2xl p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Erros Ignorados</p>
                    <p class="mt-1 font-mono text-lg font-semibold text-status-risk"><?= count($preview['errors']) ?></p>
                </div>
            </div>

            <?php if (is_array($result)): ?>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900">
                    <p class="font-semibold">
                        Importação gravada com sucesso! <?= (int) $result['inserted'] ?> árvore(s) inserida(s)
                        <?php if ((int) $result['species_created'] > 0): ?>
                            e <?= (int) $result['species_created'] ?> nova(s) espécie(s) criada(s).
                        <?php endif; ?>
                    </p>
                    <a href="<?= url('admin/arvores') ?>" class="mt-2 inline-block text-xs font-semibold text-canopy-900 underline">
                        Ver árvores no painel →
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($preview['errors'])): ?>
                <div class="plate-card rounded-2xl p-5">
                    <h2 class="mb-3 font-display text-base font-semibold text-status-risk">
                        Linhas com erro de validação (<?= count($preview['errors']) ?>)
                    </h2>
                    <ul class="max-h-48 space-y-1.5 overflow-y-auto text-xs text-ink-700">
                        <?php foreach (array_slice($preview['errors'], 0, 30) as $err): ?>
                            <li class="rounded-lg bg-red-50/70 px-3 py-1.5">
                                <strong class="font-mono">Linha <?= (int) $err['line'] ?>:</strong> <?= e($err['message']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($preview['valid'])): ?>
                <div class="plate-card overflow-hidden rounded-2xl">
                    <div class="border-b border-stone-line bg-canvas px-5 py-3">
                        <h2 class="font-display text-base font-semibold text-ink-950">
                            Amostra dos registros válidos (primeiros <?= min(25, count($preview['valid'])) ?> de <?= count($preview['valid']) ?>)
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-stone-line bg-canvas text-[10px] font-bold uppercase tracking-wider text-ink-500">
                                <tr>
                                    <th class="px-4 py-2.5">Linha</th>
                                    <th class="px-4 py-2.5">Espécie</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5">Porte</th>
                                    <th class="px-4 py-2.5">Coordenadas</th>
                                    <th class="px-4 py-2.5">Endereço</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-line">
                                <?php foreach (array_slice($preview['valid'], 0, 25) as $r): ?>
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono text-ink-400">#<?= (int) $r['line'] ?></td>
                                        <td class="px-4 py-2.5 font-semibold text-ink-900">
                                            <?= e($r['species_label']) ?>
                                            <?php if (!$r['species_matched']): ?>
                                                <span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] text-amber-800">nova / fallback</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-2.5 text-ink-700"><?= e($r['status_label']) ?></td>
                                        <td class="px-4 py-2.5 text-ink-600"><?= e($r['size'] ?: '—') ?></td>
                                        <td class="px-4 py-2.5 font-mono text-[11px] text-ink-600">
                                            <?= number_format((float) $r['latitude'], 5) ?>, <?= number_format((float) $r['longitude'], 5) ?>
                                        </td>
                                        <td class="max-w-xs truncate px-4 py-2.5 text-ink-600"><?= e($r['address'] ?: '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
