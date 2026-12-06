<?php
/**
 * Comunidade & Sugestões (/comunidade/sugestoes) — Green Air v4.0
 *
 * @var array $suggestions
 * @var array $publicSuggestions
 */

$categoryLabels = [
    'feature'     => 'Nova funcionalidade',
    'species'     => 'Nova espécie botânica',
    'improvement' => 'Melhoria de interface',
    'bug'         => 'Relato de problema',
    'other'       => 'Outro assunto',
];

$statusMap = [
    'pending'     => ['label' => 'Pendente',     'cls' => 'bg-amber-50 text-amber-800 border-amber-200'],
    'reviewed'    => ['label' => 'Em análise',   'cls' => 'bg-sky-50 text-sky-800 border-sky-200'],
    'accepted'    => ['label' => 'Aceita',       'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
    'implemented' => ['label' => 'Implementada', 'cls' => 'bg-canopy-900 text-canvas border-canopy-900'],
    'rejected'    => ['label' => 'Arquivada',    'cls' => 'bg-stone-100 text-stone-700 border-stone-200'],
];
?>

<section class="border-b border-stone-line bg-surface py-10">
    <div class="mx-auto flex max-w-6xl flex-col justify-between gap-4 px-4 sm:flex-row sm:items-end sm:px-6 lg:px-8">
        <div>
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                Governança Aberta
            </p>
            <h1 class="mt-1.5 font-display text-3xl font-semibold text-ink-950">Comunidade & Sugestões</h1>
            <p class="mt-1 text-sm text-ink-600">
                Proponha novas espécies para o catálogo, melhorias no mapa ou funcionalidades para a plataforma.
            </p>
        </div>
        <a href="<?= url('comunidade/sugestao') ?>"
           class="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-5 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
            <?= icon('plus', 'w-4 h-4') ?> Enviar sugestão
        </a>
    </div>
</section>

<section class="mx-auto max-w-6xl space-y-10 px-4 py-10 sm:px-6 lg:px-8">
    <!-- Minhas Sugestões -->
    <div>
        <h2 class="mb-4 font-display text-xl font-semibold text-ink-950">Minhas Contribuições</h2>

        <?php if (empty($suggestions)): ?>
            <div class="plate-card rounded-2xl py-12 text-center px-6">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-linen text-ink-500">
                    <?= icon('bulb', 'w-5 h-5') ?>
                </span>
                <p class="mt-3 font-display text-lg font-semibold text-ink-900">Você ainda não enviou nenhuma sugestão</p>
                <p class="mt-1 text-xs text-ink-500">Sentiu falta de uma espécie nativa da sua cidade? Conte para a equipe.</p>
                <a href="<?= url('comunidade/sugestao') ?>"
                   class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                    <?= icon('plus', 'w-3.5 h-3.5') ?> Criar primeira sugestão
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($suggestions as $sug): ?>
                    <?php $st = $statusMap[$sug['status']] ?? $statusMap['pending']; ?>
                    <article class="plate-card rounded-2xl p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-md bg-linen px-2.5 py-0.5 text-[11px] font-semibold text-ink-700">
                                <?= e($categoryLabels[$sug['category']] ?? 'Outro') ?>
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-[11px] text-ink-400">
                                    <?= date('d/m/Y', strtotime($sug['created_at'])) ?>
                                </span>
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $st['cls'] ?>">
                                    <?= e($st['label']) ?>
                                </span>
                            </div>
                        </div>

                        <h3 class="mt-3 font-display text-lg font-semibold text-ink-950">
                            <?= e($sug['title']) ?>
                        </h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-600">
                            <?= nl2br(e($sug['description'])) ?>
                        </p>

                        <?php if (!empty($sug['admin_response'])): ?>
                            <div class="mt-4 rounded-xl border border-canopy-200 bg-canopy-50/60 p-4 text-xs text-canopy-900">
                                <p class="font-bold uppercase tracking-wider text-canopy-700">Resposta da Curadoria</p>
                                <p class="mt-1 leading-relaxed"><?= nl2br(e($sug['admin_response'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Roadmap Comunitário (Sugestões Aceitas/Implementadas) -->
    <?php if (!empty($publicSuggestions)): ?>
        <div>
            <h2 class="mb-4 font-display text-xl font-semibold text-ink-950">Aceitas e Implementadas pela Comunidade</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <?php foreach ($publicSuggestions as $pub): ?>
                    <?php $st = $statusMap[$pub['status']] ?? $statusMap['accepted']; ?>
                    <article class="plate-card rounded-2xl p-5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-ink-500">
                                <?= e($categoryLabels[$pub['category']] ?? 'Comunidade') ?>
                            </span>
                            <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-semibold <?= $st['cls'] ?>">
                                <?= e($st['label']) ?>
                            </span>
                        </div>
                        <h3 class="mt-2 font-display text-base font-semibold text-ink-950"><?= e($pub['title']) ?></h3>
                        <p class="mt-1 text-xs leading-relaxed text-ink-600 line-clamp-2"><?= e($pub['description']) ?></p>
                        <p class="mt-3 text-[11px] text-ink-400">Proposto por <strong class="text-ink-700"><?= e($pub['user_name']) ?></strong></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
