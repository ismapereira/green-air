<?php
/**
 * Ranking Público de Guardiões (/ranking) — Green Air v4.0
 *
 * @var array      $contributors
 * @var array      $summary
 * @var array|null $currentUser
 */
$topThree = array_slice($contributors, 0, 3);
?>

<section class="border-b border-stone-line bg-surface py-10">
    <div class="mx-auto flex max-w-6xl flex-col justify-between gap-4 px-4 sm:flex-row sm:items-end sm:px-6 lg:px-8">
        <div>
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-terracotta-600">
                Reconhecimento Comunitário
            </p>
            <h1 class="mt-1.5 font-display text-3xl font-semibold text-ink-950 sm:text-4xl">
                Ranking de Guardiões
            </h1>
            <p class="mt-1.5 text-sm text-ink-600">
                Os cidadãos que mais contribuíram para expandir o atlas botânico urbano.
            </p>
        </div>
        <a href="<?= url($currentUser ? 'cadastrar-arvore' : 'registro') ?>"
           class="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
            <?= icon('plus', 'w-4 h-4') ?>
            <?= $currentUser ? 'Subir no ranking' : 'Participar do ranking' ?>
        </a>
    </div>
</section>

<section class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
    <?php if (empty($contributors)): ?>
        <div class="plate-card rounded-2xl py-16 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-linen text-ink-500">
                <?= icon('trophy', 'w-6 h-6') ?>
            </span>
            <p class="mt-4 font-display text-xl font-semibold text-ink-900">Ranking aguardando o primeiro registro</p>
            <p class="mt-1 text-sm text-ink-500">Cadastre a primeira árvore e inaugure o pódio da plataforma.</p>
        </div>
    <?php else: ?>
        <!-- Pódio Top 3 -->
        <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
            <?php foreach ($topThree as $idx => $person): ?>
                <?php
                $isFirst = $idx === 0;
                $rankBadge = $isFirst
                    ? 'bg-canopy-950 text-canvas'
                    : ($idx === 1 ? 'bg-terracotta-500 text-white' : 'bg-linen text-ink-900');
                $initials = mb_strtoupper(mb_substr(trim((string) $person['name']), 0, 2));
                ?>
                <article class="plate-card relative flex flex-col items-center rounded-2xl p-6 text-center <?= $isFirst ? 'border-canopy-400 ring-1 ring-canopy-200' : '' ?>">
                    <span class="rounded-full px-3 py-1 font-mono text-xs font-semibold <?= $rankBadge ?>">
                        #<?= $idx + 1 ?> Lugar
                    </span>

                    <?php if (!empty($person['photo'])): ?>
                        <img src="<?= url('uploads/users/' . $person['photo']) ?>"
                             alt="<?= e($person['name']) ?>"
                             class="mt-4 h-16 w-16 rounded-2xl object-cover ring-1 ring-stone-line">
                    <?php else: ?>
                        <span class="mt-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-canopy-50 font-display text-lg font-semibold text-canopy-900">
                            <?= e($initials) ?>
                        </span>
                    <?php endif; ?>

                    <h2 class="mt-3 font-display text-lg font-semibold text-ink-950">
                        <a href="<?= url('guardiao/' . $person['id']) ?>" class="hover:text-canopy-800 hover:underline">
                            <?= e($person['name']) ?>
                        </a>
                    </h2>
                    <p class="text-xs font-medium text-canopy-700"><?= e($person['level_name'] ?? 'Bronze') ?></p>

                    <div class="mt-5 grid w-full grid-cols-2 divide-x divide-stone-line rounded-xl border border-stone-line bg-canvas py-2.5">
                        <div>
                            <p class="font-mono text-base font-semibold text-ink-950 tabular-nums"><?= number_format((int) $person['points'], 0, ',', '.') ?></p>
                            <p class="text-[10px] uppercase tracking-wider text-ink-400">Pontos</p>
                        </div>
                        <div>
                            <p class="font-mono text-base font-semibold text-canopy-800 tabular-nums"><?= (int) $person['total_trees'] ?></p>
                            <p class="text-[10px] uppercase tracking-wider text-ink-400">Árvores</p>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Tabela Completa -->
        <div class="plate-card overflow-hidden rounded-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-line bg-canvas text-[11px] font-bold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th class="px-5 py-3.5 w-16">Pos.</th>
                            <th class="px-5 py-3.5">Guardião</th>
                            <th class="px-5 py-3.5">Nível</th>
                            <th class="px-5 py-3.5 text-right">Árvores</th>
                            <th class="px-5 py-3.5 text-right">Pontos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-line">
                        <?php foreach ($contributors as $idx => $person): ?>
                            <?php $isMe = $currentUser && ((int) $currentUser['id'] === (int) $person['id']); ?>
                            <tr class="<?= $isMe ? 'bg-canopy-50/70' : 'hover:bg-canvas/60' ?>">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-ink-500">
                                    #<?= $idx + 1 ?>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-ink-950">
                                    <a href="<?= url('guardiao/' . $person['id']) ?>" class="hover:text-canopy-800 hover:underline">
                                        <?= e($person['name']) ?>
                                    </a>
                                    <?php if ($isMe): ?>
                                        <span class="ml-1.5 rounded-full bg-canopy-900 px-2 py-0.5 text-[10px] font-semibold text-canvas">Você</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-ink-600">
                                    <?= e($person['level_name'] ?? 'Bronze') ?>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-semibold text-canopy-800 tabular-nums">
                                    <?= (int) $person['total_trees'] ?>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-semibold text-ink-950 tabular-nums">
                                    <?= number_format((int) $person['points'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
