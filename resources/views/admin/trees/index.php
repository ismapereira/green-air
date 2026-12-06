<?php
/**
 * Gestão de Árvores (/admin/arvores) — Green Air v4.0
 *
 * @var array  $trees
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $search
 */
$search = $search ?? '';
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-ink-950">Gestão de Árvores</h1>
            <p class="mt-1 text-sm text-ink-500"><?= number_format($total, 0, ',', '.') ?> árvore(s) no inventário</p>
        </div>

        <form method="GET" action="<?= url('admin/arvores') ?>" class="flex items-center gap-2">
            <input type="text" name="search" value="<?= e($search) ?>"
                   placeholder="Buscar espécie, endereço ou autor..."
                   class="w-64 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:outline-none">
            <button type="submit" class="rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                Buscar
            </button>
            <?php if ($search !== ''): ?>
                <a href="<?= url('admin/arvores') ?>" class="rounded-xl border border-stone-line bg-surface px-3 py-2 text-xs font-semibold text-ink-600 hover:bg-linen">
                    Limpar
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="plate-card overflow-hidden rounded-2xl">
        <?php if (empty($trees)): ?>
            <p class="py-12 text-center text-sm text-ink-400">Nenhuma árvore encontrada para esta consulta.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-line bg-canvas text-[11px] font-bold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th class="px-5 py-3.5">Espécime</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Contribuidor</th>
                            <th class="px-5 py-3.5">Data</th>
                            <th class="px-5 py-3.5 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-line">
                        <?php foreach ($trees as $tree): ?>
                            <?php $meta = tree_status_meta((string) $tree['status_name']); ?>
                            <tr class="hover:bg-canvas/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img src="<?= url('uploads/trees/' . $tree['photo']) ?>" alt="<?= e($tree['species_name']) ?>"
                                             class="h-11 w-11 shrink-0 rounded-lg object-cover bg-linen" loading="lazy">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink-950">
                                                <?= e($tree['species_name']) ?>
                                                <span class="ml-1 font-mono text-[10px] text-ink-400"><?= e(specimen_code((int) $tree['id'])) ?></span>
                                            </p>
                                            <p class="max-w-xs truncate text-xs text-ink-500">
                                                <?= e($tree['address'] ?: number_format((float) $tree['latitude'], 5) . ', ' . number_format((float) $tree['longitude'], 5)) ?>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $meta['badge'] ?>">
                                        <span class="h-1.5 w-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                        <?= e($tree['status_name']) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs font-medium text-ink-700"><?= e($tree['user_name']) ?></td>
                                <td class="px-5 py-3.5 font-mono text-xs text-ink-500"><?= date('d/m/Y', strtotime($tree['created_at'])) ?></td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="<?= url('arvore/' . $tree['id']) ?>" class="rounded-lg border border-stone-line bg-canvas px-2.5 py-1.5 text-xs font-semibold text-ink-700 hover:bg-linen">
                                            Ver
                                        </a>
                                        <a href="<?= url('editar-arvore/' . $tree['id']) ?>" class="rounded-lg border border-stone-line bg-canvas px-2.5 py-1.5 text-xs font-semibold text-canopy-800 hover:bg-linen">
                                            Editar
                                        </a>
                                        <?= island('confirm-button', [
                                            'actionUrl'    => url('admin/arvores/' . $tree['id'] . '/excluir'),
                                            'label'        => 'Excluir',
                                            'title'        => 'Excluir árvore ' . specimen_code((int) $tree['id']) . '?',
                                            'description'  => 'O registro e a foto física serão apagados permanentemente.',
                                            'confirmLabel' => 'Excluir permanentemente',
                                            'variant'      => 'danger-icon',
                                        ]) ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-center gap-2">
            <?php if ($page > 1): ?>
                <a href="<?= url('admin/arvores?' . http_build_query(array_filter(['search' => $search, 'page' => $page - 1]))) ?>"
                   class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                    ← Anterior
                </a>
            <?php endif; ?>
            <span class="rounded-xl bg-linen px-4 py-2 font-mono text-xs font-semibold text-ink-700">
                Página <?= $page ?> de <?= $totalPages ?>
            </span>
            <?php if ($page < $totalPages): ?>
                <a href="<?= url('admin/arvores?' . http_build_query(array_filter(['search' => $search, 'page' => $page + 1]))) ?>"
                   class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                    Próxima →
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
