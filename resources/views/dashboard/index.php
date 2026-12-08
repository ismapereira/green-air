<?php
/**
 * Painel do Contribuidor (/painel) — Green Air v4.0
 *
 * @var array $user
 * @var int   $totalTrees
 * @var array $myTrees
 * @var array $recentBadges
 * @var int   $totalBadges
 * @var array $nextLevel
 * @var int   $unreadNotifications
 */

$firstName = explode(' ', trim((string) $user['name']))[0] ?: 'Guardião';
$initials = mb_strtoupper(mb_substr(trim((string) $user['name']), 0, 2));
?>

<!-- Cabeçalho Editorial do Painel -->
<section class="border-b border-stone-line bg-surface py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
            <div class="flex items-center gap-4">
                <?php if (!empty($user['photo'])): ?>
                    <img src="<?= url('uploads/users/' . $user['photo']) ?>"
                         alt="<?= e($user['name']) ?>"
                         class="h-16 w-16 rounded-2xl object-cover ring-1 ring-stone-line">
                <?php else: ?>
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-canopy-900 font-display text-xl font-semibold text-canvas">
                        <?= e($initials) ?>
                    </div>
                <?php endif; ?>

                <div>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                        Nível <?= e($user['level_name'] ?? 'Bronze') ?>
                    </p>
                    <h1 class="mt-0.5 font-display text-2xl font-semibold text-ink-950 sm:text-3xl">
                        Olá, <?= e($firstName) ?>
                    </h1>
                    <p class="mt-0.5 text-xs text-ink-500">
                        <?= number_format((int) ($user['points'] ?? 0), 0, ',', '.') ?> pontos acumulados no inventário urbano
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="<?= url('guardiao/' . $user['id']) ?>"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-4 py-2.5 text-xs font-semibold text-ink-800 hover:bg-linen">
                    <?= icon('user', 'w-4 h-4 text-canopy-700') ?> Perfil público
                </a>
                <a href="<?= url('perfil') ?>"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-4 py-2.5 text-xs font-semibold text-ink-800 hover:bg-linen">
                    <?= icon('edit', 'w-4 h-4 text-ink-500') ?> Editar perfil
                </a>
                <a href="<?= url('cadastrar-arvore') ?>"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-5 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                    <?= icon('plus', 'w-4 h-4') ?> Catalogar árvore
                </a>
            </div>
        </div>

        <!-- Barra de Progresso de Nível -->
        <div class="mt-7 rounded-2xl border border-stone-line bg-canvas p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-semibold text-ink-800">
                    Evolução de Nível · <strong class="text-canopy-800"><?= e($nextLevel['currentName'] ?? 'Bronze') ?></strong>
                </span>
                <?php if (!empty($nextLevel['nextName'])): ?>
                    <span class="text-ink-500">
                        Faltam <strong class="font-mono text-ink-900"><?= (int) $nextLevel['remaining'] ?> pts</strong> para <strong><?= e($nextLevel['nextName']) ?></strong>
                    </span>
                <?php else: ?>
                    <span class="font-semibold text-terracotta-600">Nível máximo alcançado</span>
                <?php endif; ?>
            </div>
            <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-linen">
                <div class="h-full rounded-full bg-canopy-700 transition-all duration-500"
                     style="width: <?= (int) ($nextLevel['percent'] ?? 0) ?>%"></div>
            </div>
        </div>
    </div>
</section>

<!-- Conteúdo do Painel -->
<section class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
    <?php if (isset($emailVerified) && !$emailVerified): ?>
        <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-amber-300 bg-amber-50 p-5 sm:flex-row sm:items-center">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 text-amber-700"><?= icon('mail', 'w-5 h-5') ?></span>
                <div>
                    <p class="text-sm font-semibold text-amber-950">Confirme seu endereço de e-mail</p>
                    <p class="mt-0.5 text-xs text-amber-900/85">
                        Enviamos um link de confirmação para <strong><?= e($user['email']) ?></strong>. Confirmar seu e-mail protege sua conta e libera todos os recursos de colaboração.
                    </p>
                </div>
            </div>
            <form method="POST" action="<?= url('verificar-email/reenviar') ?>" class="shrink-0">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken ?? '') ?>">
                <button type="submit"
                        class="rounded-xl bg-amber-900 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-800">
                    Reenviar confirmação
                </button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Métricas e Atalhos -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Árvores Mapeadas</p>
            <p class="mt-2 font-mono text-3xl font-semibold text-canopy-900 tabular-nums"><?= $totalTrees ?></p>
        </div>
        <div class="plate-card rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Pontuação</p>
            <p class="mt-2 font-mono text-3xl font-semibold text-ink-950 tabular-nums"><?= number_format((int) ($user['points'] ?? 0), 0, ',', '.') ?></p>
        </div>
        <a href="<?= url('badges') ?>" class="plate-card group rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400 group-hover:text-canopy-700">Conquistas</p>
            <p class="mt-2 font-mono text-3xl font-semibold text-terracotta-600 tabular-nums"><?= (int) ($totalBadges ?? 0) ?></p>
        </a>
        <a href="<?= url('notificacoes') ?>" class="plate-card group rounded-2xl p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400 group-hover:text-canopy-700">Notificações</p>
            <p class="mt-2 font-mono text-3xl font-semibold text-ink-950 tabular-nums"><?= (int) ($unreadNotifications ?? 0) ?> <span class="font-sans text-xs font-medium text-ink-400">não lidas</span></p>
        </a>
    </div>

    <!-- Navegação Rápida -->
    <div class="flex flex-wrap gap-2">
        <a href="<?= url('badges') ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
            <?= icon('award', 'w-4 h-4 text-terracotta-600') ?> Minhas Conquistas
        </a>
        <a href="<?= url('comunidade/sugestoes') ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
            <?= icon('bulb', 'w-4 h-4 text-canopy-700') ?> Comunidade & Sugestões
        </a>
        <a href="<?= url('ranking') ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
            <?= icon('trophy', 'w-4 h-4 text-terracotta-600') ?> Ranking Global
        </a>
        <a href="<?= url('mapa') ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
            <?= icon('map', 'w-4 h-4 text-canopy-700') ?> Mapa Interativo
        </a>
        <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a href="<?= url('admin') ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-terracotta-200 bg-terracotta-50 px-3.5 py-2 text-xs font-semibold text-terracotta-700 hover:bg-terracotta-100">
                <?= icon('shield', 'w-4 h-4') ?> Painel Administrativo
            </a>
        <?php endif; ?>
    </div>

    <!-- Conquistas Recentes -->
    <?php if (!empty($recentBadges)): ?>
        <div class="plate-card rounded-2xl p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display text-lg font-semibold text-ink-950">Conquistas Desbloqueadas</h2>
                <a href="<?= url('badges') ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                    Ver todas →
                </a>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($recentBadges as $badge): ?>
                    <div class="flex items-center gap-3 rounded-xl border border-stone-line bg-canvas p-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-canopy-900 text-canvas">
                            <?= icon('award', 'w-5 h-5') ?>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink-950"><?= e($badge['name']) ?></p>
                            <p class="truncate text-[11px] text-ink-500"><?= e($badge['description']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Minhas Árvores -->
    <div class="plate-card rounded-2xl p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-stone-line pb-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-ink-950">Minhas Árvores Catalogadas</h2>
                <p class="text-xs text-ink-500"><?= $totalTrees ?> registro(s) vinculados à sua conta</p>
            </div>
            <a href="<?= url('cadastrar-arvore') ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                + Cadastrar nova árvore
            </a>
        </div>

        <?php if (empty($myTrees)): ?>
            <div class="py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-canopy-50 text-canopy-800">
                    <?= icon('seedling', 'w-6 h-6') ?>
                </span>
                <p class="mt-4 font-display text-lg font-semibold text-ink-900">
                    Sua coleção botânica ainda está vazia
                </p>
                <p class="mx-auto mt-1 max-w-sm text-xs text-ink-500">
                    Comece registrando uma árvore perto de você para ganhar +<?= POINTS_NEW_TREE ?> pontos e desbloquear sua primeira conquista.
                </p>
                <a href="<?= url('cadastrar-arvore') ?>"
                   class="mt-5 inline-flex items-center gap-2 rounded-xl bg-canopy-900 px-5 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                    <?= icon('plus', 'w-4 h-4') ?> Catalogar primeira árvore
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <?php foreach ($myTrees as $tree): ?>
                    <?php $meta = tree_status_meta((string) $tree['status_name']); ?>
                    <div class="flex items-center gap-4 rounded-2xl border border-stone-line bg-canvas/70 p-3.5 transition-colors hover:border-canopy-300 hover:bg-surface">
                        <a href="<?= url('arvore/' . $tree['id']) ?>" class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-linen">
                            <img src="<?= e(tree_thumb_url((string) $tree['photo'])) ?>"
                                 alt="<?= e($tree['species_name']) ?>"
                                 loading="lazy"
                                 class="h-full w-full object-cover">
                        </a>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <a href="<?= url('arvore/' . $tree['id']) ?>"
                                   class="truncate font-display text-base font-semibold text-ink-950 hover:text-canopy-800">
                                    <?= e($tree['species_name']) ?>
                                </a>
                                <span class="font-mono text-[10px] text-ink-400">
                                    <?= e(specimen_code((int) $tree['id'])) ?>
                                </span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-ink-500">
                                <span class="inline-flex items-center gap-1 font-medium">
                                    <span class="h-2 w-2 rounded-full <?= $meta['dot'] ?>"></span>
                                    <?= e($tree['status_name']) ?>
                                </span>
                                <span>·</span>
                                <span class="font-mono text-[11px]"><?= date('d/m/Y', strtotime($tree['created_at'])) ?></span>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <a href="<?= url('editar-arvore/' . $tree['id']) ?>"
                               class="rounded-xl border border-stone-line bg-surface px-3 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                                Editar
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Árvores Apadrinhadas / Acompanhadas -->
    <?php if (!empty($followedTrees)): ?>
        <div class="plate-card rounded-2xl p-6">
            <div class="mb-4 border-b border-stone-line pb-3">
                <h2 class="font-display text-lg font-semibold text-ink-950">Árvores que Acompanho (Apadrinhadas)</h2>
                <p class="text-xs text-ink-500">Você recebe alertas sempre que houver mudança fitossanitária ou nova foto nestes espécimes</p>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($followedTrees as $ft): ?>
                    <a href="<?= url('arvore/' . $ft['id']) ?>"
                       class="flex items-center gap-3 rounded-xl border border-stone-line bg-canvas/70 p-2.5 hover:border-canopy-300 hover:bg-surface">
                        <img src="<?= e(tree_thumb_url((string) $ft['photo'])) ?>" alt="<?= e($ft['species_name']) ?>"
                             loading="lazy" class="h-12 w-12 shrink-0 rounded-lg object-cover bg-linen">
                        <div class="min-w-0">
                            <p class="truncate font-display text-sm font-semibold text-ink-950"><?= e($ft['species_name']) ?></p>
                            <p class="truncate font-mono text-[10px] text-ink-400"><?= e(specimen_code((int) $ft['id'])) ?> · <?= e($ft['status_name']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
