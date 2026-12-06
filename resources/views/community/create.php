<?php
/**
 * Formulário de Nova Sugestão (/comunidade/sugestao) — Green Air v4.0
 *
 * @var string      $csrfToken
 * @var array       $errors
 * @var string|null $error
 * @var array       $old
 */
$errors = $errors ?? [];
$old = $old ?? [];
$selectedCat = $old['category'] ?? 'species';

$categories = [
    'species'     => ['label' => 'Nova espécie',    'desc' => 'Solicitar inclusão de espécie botânica no catálogo'],
    'feature'     => ['label' => 'Funcionalidade',  'desc' => 'Sugerir novo recurso para o mapa ou plataforma'],
    'improvement' => ['label' => 'Melhoria',        'desc' => 'Aprimoramento de usabilidade ou dados abertos'],
    'bug'         => ['label' => 'Problema técnico','desc' => 'Reportar erro encontrado durante o uso'],
    'other'       => ['label' => 'Outro',           'desc' => 'Parcerias, educação ambiental ou feedback geral'],
];
?>

<section class="border-b border-stone-line bg-surface py-8">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        <a href="<?= url('comunidade/sugestoes') ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-canopy-800">
            <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar para sugestões
        </a>
        <h1 class="mt-2 font-display text-3xl font-semibold text-ink-950">Enviar Sugestão</h1>
        <p class="mt-1 text-sm text-ink-500">Ajude a moldar a evolução do Green Air e ganhe pontos ao contribuir.</p>
    </div>
</section>

<section class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
    <form method="POST" action="<?= url('comunidade/sugestao') ?>" class="plate-card space-y-6 rounded-2xl p-6 sm:p-8">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <?php if (!empty($error)): ?>
            <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <?= icon('warning', 'w-4 h-4 text-status-risk') ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <div>
            <span class="mb-2.5 block text-xs font-semibold text-ink-700">Categoria *</span>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <?php foreach ($categories as $key => $cat): ?>
                    <label class="cursor-pointer rounded-xl border border-stone-line bg-canvas p-3.5 transition-colors has-[:checked]:border-canopy-800 has-[:checked]:bg-canopy-50/70">
                        <input type="radio" name="category" value="<?= $key ?>" class="sr-only" <?= $selectedCat === $key ? 'checked' : '' ?>>
                        <span class="block text-xs font-semibold text-ink-950"><?= e($cat['label']) ?></span>
                        <span class="mt-0.5 block text-[11px] text-ink-500"><?= e($cat['desc']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div>
            <label for="title" class="mb-1.5 block text-xs font-semibold text-ink-700">Título *</label>
            <input type="text" id="title" name="title" value="<?= e($old['title'] ?? '') ?>" required
                   placeholder="Ex: Incluir Araucária (Araucaria angustifolia) no catálogo"
                   class="w-full rounded-xl border <?= isset($errors['title']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
            <?php if (isset($errors['title'])): ?>
                <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['title']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label for="description" class="mb-1.5 block text-xs font-semibold text-ink-700">Descrição detalhada *</label>
            <textarea id="description" name="description" rows="5" required
                      placeholder="Explique o contexto, nome científico se aplicável, ou como a melhoria ajuda a comunidade..."
                      class="w-full rounded-xl border <?= isset($errors['description']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none"><?= e($old['description'] ?? '') ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['description']) ?></p>
            <?php endif; ?>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="<?= url('comunidade/sugestoes') ?>" class="rounded-xl border border-stone-line bg-canvas px-5 py-2.5 text-sm font-semibold text-ink-700 hover:bg-linen">
                Cancelar
            </a>
            <button type="submit" class="rounded-xl bg-canopy-900 px-6 py-2.5 text-sm font-semibold text-canvas hover:bg-canopy-800">
                Publicar sugestão
            </button>
        </div>
    </form>
</section>
