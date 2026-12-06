<?php
/**
 * CRUD de Status de Conservação (/admin/status) — Green Air v4.0
 *
 * @var array  $statuses
 * @var string $csrfToken
 */
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-semibold text-ink-950">Status de Conservação</h1>
        <p class="mt-1 text-sm text-ink-500">Configure os estados fitossanitários exibidos nas fichas, gráficos e cores dos marcadores no mapa.</p>
    </div>

    <!-- Novo Status -->
    <form method="POST" action="<?= url('admin/status') ?>" class="plate-card rounded-2xl p-5">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <h2 class="mb-3 font-display text-base font-semibold text-ink-950">Adicionar status</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
            <div class="sm:col-span-4">
                <input type="text" name="name" required placeholder="Nome (ex: Em Recuperação)"
                       class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
            </div>
            <div class="sm:col-span-6">
                <input type="text" name="description" placeholder="Descrição orientativa para os contribuidores"
                       class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-xl bg-canopy-900 px-4 py-2.5 text-sm font-semibold text-canvas hover:bg-canopy-800">
                    Adicionar
                </button>
            </div>
        </div>
    </form>

    <!-- Lista -->
    <div class="plate-card divide-y divide-stone-line overflow-hidden rounded-2xl">
        <?php foreach ($statuses as $st): ?>
            <?php $meta = tree_status_meta((string) $st['name']); ?>
            <div class="p-4 sm:px-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= $meta['badge'] ?>">
                            <span class="h-2 w-2 rounded-full <?= $meta['dot'] ?>"></span>
                            <?= e($st['name']) ?>
                        </span>
                        <?php if (!empty($st['description'])): ?>
                            <p class="mt-1.5 text-xs text-ink-500"><?= e($st['description']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-full bg-linen px-2.5 py-0.5 font-mono text-xs font-semibold text-ink-700">
                            <?= (int) $st['tree_count'] ?> árv.
                        </span>
                        <?php if ((int) $st['tree_count'] === 0): ?>
                            <?= island('confirm-button', [
                                'actionUrl'    => url('admin/status/' . $st['id'] . '/excluir'),
                                'label'        => 'Excluir',
                                'title'        => 'Remover status "' . $st['name'] . '"?',
                                'description'  => 'Nenhum registro utiliza este status no momento.',
                                'confirmLabel' => 'Remover status',
                                'variant'      => 'danger-icon',
                            ]) ?>
                        <?php endif; ?>
                    </div>
                </div>

                <details class="mt-2.5">
                    <summary class="cursor-pointer text-xs font-semibold text-canopy-800 hover:underline">
                        Editar status
                    </summary>
                    <form method="POST" action="<?= url('admin/status/' . $st['id'] . '/editar') ?>" class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-12">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="text" name="name" value="<?= e($st['name']) ?>" required
                               class="sm:col-span-4 rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-900">
                        <input type="text" name="description" value="<?= e($st['description'] ?? '') ?>" placeholder="Descrição"
                               class="sm:col-span-6 rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-900">
                        <button type="submit" class="sm:col-span-2 rounded-xl bg-canopy-900 px-3 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                            Salvar
                        </button>
                    </form>
                </details>
            </div>
        <?php endforeach; ?>
    </div>
</div>
