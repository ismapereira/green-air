<?php
/**
 * Coleção de Conquistas / Badges (/badges) — Green Air v4.0
 *
 * @var array $allBadges
 * @var int   $unlockedCount
 * @var int   $totalBadges
 */

$pct = $totalBadges > 0 ? (int) round(($unlockedCount / $totalBadges) * 100) : 0;

$badgeIconName = static function (array $badge): string {
    $type = (string) ($badge['criteria_type'] ?? '');
    return match ($type) {
        'trees_count'                 => 'tree',
        'distinct_species_count'      => 'leaf',
        'points'                      => 'star',
        'suggestions_count',
        'community_suggestions_count' => 'bulb',
        'accepted_suggestions_count'  => 'check-circle',
        'tree_suggestions_count'      => 'eye',
        'streak_days'                 => 'sparkles',
        default                       => 'award',
    };
};
?>

<section class="border-b border-stone-line bg-surface py-10">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <a href="<?= url('painel') ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-canopy-800">
            <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar ao painel
        </a>
        <div class="mt-3 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-terracotta-600">
                    Coleção de Guardião
                </p>
                <h1 class="mt-1 font-display text-3xl font-semibold text-ink-950">Minhas Conquistas</h1>
            </div>
            <div class="text-left sm:text-right">
                <p class="font-mono text-2xl font-semibold text-canopy-900 tabular-nums">
                    <?= $unlockedCount ?> / <?= $totalBadges ?>
                </p>
                <p class="text-xs text-ink-500"><?= $pct ?>% da coleção completa</p>
            </div>
        </div>
        <div class="mt-5 h-2 w-full overflow-hidden rounded-full bg-linen">
            <div class="h-full rounded-full bg-canopy-700" style="width: <?= $pct ?>%"></div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <?php if (empty($allBadges)): ?>
        <div class="plate-card rounded-2xl py-16 text-center">
            <p class="font-display text-lg font-semibold text-ink-900">Nenhuma conquista configurada</p>
            <p class="mt-1 text-xs text-ink-500">Execute os seeds de badges no banco de dados para ativar a coleção.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($allBadges as $badge): ?>
                <?php
                $unlocked = !empty($badge['unlocked_at']);
                $currentVal = (int) ($badge['progress_current'] ?? 0);
                $targetVal = max(1, (int) ($badge['progress_target'] ?? $badge['criteria_value'] ?? 1));
                $barPct = $unlocked ? 100 : (int) ($badge['progress_percent'] ?? min(100, round(($currentVal / $targetVal) * 100)));
                ?>
                <article class="plate-card flex flex-col justify-between rounded-2xl p-6 <?= $unlocked ? 'border-canopy-300 bg-surface' : 'bg-canvas/80 opacity-85' ?>">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl <?= $unlocked ? 'bg-canopy-900 text-canvas' : 'bg-linen text-ink-400' ?>">
                                <?= icon($badgeIconName($badge), 'w-6 h-6') ?>
                            </span>
                            <?php if ($unlocked): ?>
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 border border-emerald-200">
                                    <?= icon('check', 'w-3 h-3') ?> Desbloqueada
                                </span>
                            <?php else: ?>
                                <span class="rounded-full bg-linen px-2.5 py-0.5 font-mono text-[11px] font-medium text-ink-500">
                                    <?= $currentVal ?>/<?= $targetVal ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h2 class="mt-4 font-display text-lg font-semibold text-ink-950">
                            <?= e($badge['name']) ?>
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-ink-600">
                            <?= e($badge['description']) ?>
                        </p>
                    </div>

                    <div class="mt-5 pt-4 border-t border-stone-line">
                        <?php if ($unlocked): ?>
                            <p class="font-mono text-[11px] text-canopy-700">
                                Conquistada em <?= date('d/m/Y', strtotime((string) $badge['unlocked_at'])) ?>
                            </p>
                        <?php else: ?>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-linen">
                                <div class="h-full rounded-full bg-canopy-600" style="width: <?= $barPct ?>%"></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
