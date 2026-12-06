<?php
/**
 * CRUD de Espécies Botânicas (/admin/especies) — Green Air v4.0
 *
 * @var array  $species
 * @var string $csrfToken
 */
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-semibold text-ink-950">Espécies Botânicas</h1>
        <p class="mt-1 text-sm text-ink-500">Gerencie a taxonomia disponível nos formulários de cadastro e filtros do mapa.</p>
    </div>

    <!-- Adicionar Nova Espécie -->
    <form method="POST" action="<?= url('admin/especies') ?>" class="plate-card rounded-2xl p-5">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <h2 class="mb-3 font-display text-base font-semibold text-ink-950">Adicionar espécie ao catálogo</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
            <div class="sm:col-span-5">
                <input type="text" name="name" required placeholder="Nome popular (ex: Ipê-Roxo)"
                       class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
            </div>
            <div class="sm:col-span-5">
                <input type="text" name="scientific_name" placeholder="Nome científico (ex: Handroanthus impetiginosus)"
                       class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm italic text-ink-900 placeholder:not-italic placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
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
        <?php foreach ($species as $sp): ?>
            <div class="p-4 sm:px-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-display text-base font-semibold text-ink-950"><?= e($sp['name']) ?></p>
                        <p class="font-display text-xs italic text-ink-500">
                            <?= e($sp['scientific_name'] ?: 'Sem nome científico informado') ?>
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-full bg-linen px-2.5 py-0.5 font-mono text-xs font-semibold text-ink-700">
                            <?= (int) $sp['tree_count'] ?> árv.
                        </span>
                        <?php if ((int) $sp['tree_count'] === 0): ?>
                            <?= island('confirm-button', [
                                'actionUrl'    => url('admin/especies/' . $sp['id'] . '/excluir'),
                                'label'        => 'Excluir',
                                'title'        => 'Remover espécie "' . $sp['name'] . '"?',
                                'description'  => 'Esta espécie não possui árvores vinculadas e será removida do catálogo.',
                                'confirmLabel' => 'Remover espécie',
                                'variant'      => 'danger-icon',
                            ]) ?>
                        <?php endif; ?>
                    </div>
                </div>

                <details class="mt-2.5">
                    <summary class="cursor-pointer text-xs font-semibold text-canopy-800 hover:underline">
                        Editar nomenclatura
                    </summary>
                    <form method="POST" action="<?= url('admin/especies/' . $sp['id'] . '/editar') ?>" class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-12">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="text" name="name" value="<?= e($sp['name']) ?>" required
                               class="sm:col-span-5 rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-900">
                        <input type="text" name="scientific_name" value="<?= e($sp['scientific_name'] ?? '') ?>" placeholder="Nome científico"
                               class="sm:col-span-5 rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs italic text-ink-900">
                        <button type="submit" class="sm:col-span-2 rounded-xl bg-canopy-900 px-3 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                            Salvar
                        </button>
                    </form>
                </details>
            </div>
        <?php endforeach; ?>
    </div>
</div>
