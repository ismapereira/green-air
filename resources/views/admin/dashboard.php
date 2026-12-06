<?php
/**
 * Dashboard Administrativo (/admin) — Green Air v4.0
 * Renderizado dentro de resources/views/layout/admin.php
 *
 * @var array $summary
 * @var array $impact
 * @var int   $totalUsers
 * @var int   $pendingSuggestions
 * @var int   $pendingTreeUpdates
 * @var array $recentTrees
 * @var array $recentActivity
 */
$totalPendingModeration = (int) $pendingSuggestions + (int) $pendingTreeUpdates;
?>

<div class="space-y-8">
    <!-- Cabeçalho -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-ink-950 sm:text-3xl">
                Visão Geral da Curadoria
            </h1>
            <p class="mt-1 text-sm text-ink-500">
                Saúde da plataforma, filas de moderação e últimas movimentações do acervo.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= url('api/arvores/export?format=csv') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 font-mono text-xs font-medium text-ink-700 hover:bg-linen">
                <?= icon('download', 'w-3.5 h-3.5') ?> Exportar CSV
            </a>
            <a href="<?= url('api/arvores/export?format=geojson') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 font-mono text-xs font-medium text-ink-700 hover:bg-linen">
                <?= icon('download', 'w-3.5 h-3.5') ?> GeoJSON
            </a>
        </div>
    </div>

    <!-- Cards de Métricas -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <a href="<?= url('admin/arvores') ?>" class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Árvores no Atlas</p>
            <p class="mt-2 font-mono text-3xl font-semibold text-canopy-900 tabular-nums">
                <?= number_format((int) ($summary['total_trees'] ?? 0), 0, ',', '.') ?>
            </p>
            <p class="mt-1 text-xs text-ink-500"><?= number_format((float) ($impact['healthRate'] ?? 0), 1, ',', '.') ?>% saudáveis</p>
        </a>

        <a href="<?= url('admin/usuarios') ?>" class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Contas Registradas</p>
            <p class="mt-2 font-mono text-3xl font-semibold text-ink-950 tabular-nums">
                <?= number_format($totalUsers, 0, ',', '.') ?>
            </p>
            <p class="mt-1 text-xs text-ink-500"><?= (int) ($summary['total_contributors'] ?? 0) ?> ativos mapeando</p>
        </a>

        <a href="<?= url('admin/especies') ?>" class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Espécies Ativas</p>
            <p class="mt-2 font-mono text-3xl font-semibold text-canopy-800 tabular-nums">
                <?= number_format((int) ($summary['total_species'] ?? 0), 0, ',', '.') ?>
            </p>
            <p class="mt-1 text-xs text-ink-500">Com ao menos 1 exemplar</p>
        </a>

        <a href="<?= url('admin/sugestoes') ?>" class="plate-card rounded-2xl p-5 <?= $totalPendingModeration > 0 ? 'border-terracotta-300 bg-terracotta-50/40' : '' ?>">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Fila de Moderação</p>
            <p class="mt-2 font-mono text-3xl font-semibold tabular-nums <?= $totalPendingModeration > 0 ? 'text-terracotta-600' : 'text-ink-400' ?>">
                <?= $totalPendingModeration ?>
            </p>
            <p class="mt-1 text-xs text-ink-500">
                <?= $pendingSuggestions ?> comunidade · <?= $pendingTreeUpdates ?> árvores
            </p>
        </a>
    </div>

    <!-- Árvores Recentes + Atividade -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="plate-card rounded-2xl p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display text-lg font-semibold text-ink-950">Últimas Árvores</h2>
                <a href="<?= url('admin/arvores') ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                    Gerenciar todas →
                </a>
            </div>
            <?php if (empty($recentTrees)): ?>
                <p class="py-8 text-center text-sm text-ink-400">Nenhuma árvore cadastrada.</p>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach ($recentTrees as $tree): ?>
                        <?php $meta = tree_status_meta((string) $tree['status_name']); ?>
                        <div class="flex items-center gap-3 rounded-xl border border-stone-line bg-canvas/70 p-2.5">
                            <img src="<?= url('uploads/trees/' . $tree['photo']) ?>" alt="<?= e($tree['species_name']) ?>"
                                 class="h-11 w-11 shrink-0 rounded-lg object-cover bg-linen" loading="lazy">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-950">
                                    <?= e($tree['species_name']) ?>
                                    <span class="ml-1 font-mono text-[10px] text-ink-400"><?= e(specimen_code((int) $tree['id'])) ?></span>
                                </p>
                                <p class="truncate text-xs text-ink-500">
                                    por <?= e($tree['user_name']) ?> · <?= date('d/m/Y', strtotime($tree['created_at'])) ?>
                                </p>
                            </div>
                            <span class="hidden sm:inline-block rounded-full border px-2 py-0.5 text-[10px] font-semibold <?= $meta['badge'] ?>">
                                <?= e($tree['status_name']) ?>
                            </span>
                            <a href="<?= url('arvore/' . $tree['id']) ?>" class="rounded-lg border border-stone-line bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-700 hover:bg-linen">
                                Ver
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="plate-card rounded-2xl p-6">
            <h2 class="mb-4 font-display text-lg font-semibold text-ink-950">Atividade Recente</h2>
            <?php if (empty($recentActivity)): ?>
                <p class="py-8 text-center text-sm text-ink-400">Nenhuma contribuição registrada.</p>
            <?php else: ?>
                <?php
                $actNames = [
                    'new_tree'   => 'catalogou uma nova árvore',
                    'edit_tree'  => 'atualizou uma ficha de árvore',
                    'suggestion' => 'enviou uma sugestão à comunidade',
                ];
                ?>
                <div class="divide-y divide-stone-line">
                    <?php foreach ($recentActivity as $act): ?>
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="text-sm text-ink-700">
                                    <strong class="font-semibold text-ink-950"><?= e($act['user_name']) ?></strong>
                                    <?= e($actNames[$act['action']] ?? $act['action']) ?>
                                </p>
                                <p class="mt-0.5 font-mono text-[11px] text-ink-400">
                                    <?= date('d/m/Y H:i', strtotime($act['created_at'])) ?>
                                </p>
                            </div>
                            <?php if ((int) $act['points_awarded'] > 0): ?>
                                <span class="shrink-0 rounded-full bg-canopy-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-canopy-800">
                                    +<?= (int) $act['points_awarded'] ?> pts
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
