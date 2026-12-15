<?php
/**
 * Central de Alertas & Manejo Fitossanitário (/admin/alertas) — Green Air v5.4
 *
 * @var array  $alerts
 * @var array  $counts
 * @var string $priority
 * @var string $search
 * @var string $csrfToken
 */
?>

<div class="space-y-6">
    <!-- Cabeçalho Operacional -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-ink-950">Central de Alertas & Manejo Urbano</h1>
            <p class="mt-1 text-sm text-ink-500">
                Fila priorizada por risco fitossanitário com registro de protocolo técnico, atualização no prontuário e notificação automática aos guardiões.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= url('admin/alertas/exportar?priority=' . urlencode($priority) . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                <?= icon('download', 'w-3.5 h-3.5 text-canopy-700') ?> Exportar CSV (Prefeitura)
            </a>
            <a href="<?= url('estatisticas/relatorio') ?>" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-3.5 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                <?= icon('document', 'w-3.5 h-3.5') ?> Boletim Técnico PDF
            </a>
        </div>
    </div>

    <!-- KPIs de Urgência (também atuam como filtros rápidos) -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <a href="<?= url('admin/alertas?priority=risk' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="plate-card rounded-2xl p-5 <?= $priority === 'risk' ? 'ring-2 ring-status-risk' : '' ?>">
            <p class="text-[11px] font-bold uppercase tracking-wider text-status-risk">Crítica · Risco de Queda</p>
            <p class="mt-1.5 font-mono text-2xl font-semibold text-status-risk tabular-nums"><?= (int) $counts['risk'] ?></p>
        </a>
        <a href="<?= url('admin/alertas?priority=sick' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="plate-card rounded-2xl p-5 <?= $priority === 'sick' ? 'ring-2 ring-status-sick' : '' ?>">
            <p class="text-[11px] font-bold uppercase tracking-wider text-status-sick">Alta · Doentes</p>
            <p class="mt-1.5 font-mono text-2xl font-semibold text-status-sick tabular-nums"><?= (int) $counts['sick'] ?></p>
        </a>
        <a href="<?= url('admin/alertas?priority=pruning' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="plate-card rounded-2xl p-5 <?= $priority === 'pruning' ? 'ring-2 ring-status-pruning' : '' ?>">
            <p class="text-[11px] font-bold uppercase tracking-wider text-status-pruning">Moderada · Poda</p>
            <p class="mt-1.5 font-mono text-2xl font-semibold text-status-pruning tabular-nums"><?= (int) $counts['pruning'] ?></p>
        </a>
        <a href="<?= url('admin/alertas?priority=all' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="plate-card rounded-2xl p-5 <?= $priority === 'all' ? 'ring-2 ring-canopy-700' : '' ?>">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Total na Fila</p>
            <p class="mt-1.5 font-mono text-2xl font-semibold text-ink-950 tabular-nums"><?= (int) $counts['all'] ?></p>
        </a>
    </div>

    <!-- Busca Textual + Link para Mapa de Risco -->
    <form method="GET" action="<?= url('admin/alertas') ?>" class="flex flex-wrap items-center gap-3">
        <input type="hidden" name="priority" value="<?= e($priority) ?>">
        <div class="relative flex-1 min-w-[240px]">
            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400">
                <?= icon('search', 'w-4 h-4') ?>
            </span>
            <input type="text" name="q" value="<?= e($search) ?>"
                   placeholder="Filtrar por endereço, bairro, espécie ou código (#GA-0001)..."
                   class="w-full rounded-xl border border-stone-line bg-surface py-2.5 pl-10 pr-4 text-xs text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:outline-none">
        </div>
        <button type="submit" class="rounded-xl bg-canopy-900 px-4 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
            Filtrar fila
        </button>
        <a href="<?= url('mapa?risk_only=1') ?>" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2.5 text-xs font-semibold text-ink-700 hover:bg-linen">
            <?= icon('map', 'w-3.5 h-3.5 text-terracotta-600') ?> Abrir camada de risco no mapa
        </a>
    </form>

    <!-- Fila de Ocorrências Fitossanitárias -->
    <?php if (empty($alerts)): ?>
        <div class="plate-card rounded-2xl py-16 text-center">
            <p class="font-display text-lg font-semibold text-status-healthy">Nenhuma pendência neste filtro</p>
            <p class="mt-1 text-xs text-ink-500">Todas as árvores correspondentes estão saudáveis ou já foram atendidas.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($alerts as $tree): ?>
                <?php
                $meta = $tree['status_meta'];
                $code = specimen_code((int) $tree['id']);
                $lastAction = $tree['last_action'] ?? null;
                ?>
                <article class="plate-card rounded-2xl p-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
                        <a href="<?= url('arvore/' . $tree['id']) ?>" target="_blank" rel="noopener noreferrer"
                           class="h-24 w-full shrink-0 overflow-hidden rounded-xl border border-stone-line bg-linen lg:w-32">
                            <img src="<?= e(tree_thumb_url((string) $tree['photo'])) ?>"
                                 alt="<?= e($tree['species_name']) ?>"
                                 loading="lazy"
                                 class="h-full w-full object-cover">
                        </a>

                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="<?= url('arvore/' . $tree['id']) ?>" target="_blank" rel="noopener noreferrer"
                                       class="font-display text-lg font-semibold text-ink-950 hover:text-canopy-800 hover:underline">
                                        <?= e($tree['species_name']) ?>
                                    </a>
                                    <span class="font-mono text-xs text-ink-400"><?= e($code) ?></span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $meta['badge'] ?>">
                                        <span class="h-1.5 w-1.5 rounded-full <?= $meta['dot'] ?>"></span>
                                        <?= e($tree['status_name']) ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 text-xs">
                                    <a href="https://www.google.com/maps?q=<?= e($tree['latitude']) ?>,<?= e($tree['longitude']) ?>"
                                       target="_blank" rel="noopener noreferrer"
                                       class="font-semibold text-canopy-800 hover:underline">
                                        GPS / Maps ↗
                                    </a>
                                    <a href="<?= url('editar-arvore/' . $tree['id']) ?>" class="font-semibold text-ink-600 hover:underline">
                                        Editar ficha
                                    </a>
                                </div>
                            </div>

                            <p class="text-xs text-ink-600">
                                <strong>Endereço:</strong> <?= e($tree['address'] ?: 'Somente coordenadas (' . number_format((float) $tree['latitude'], 5) . ', ' . number_format((float) $tree['longitude'], 5) . ')') ?>
                                <?php if (!empty($tree['size'])): ?>
                                    · <strong>Porte:</strong> <?= e($tree['size']) ?>
                                <?php endif; ?>
                            </p>

                            <?php if (!empty($tree['observations'])): ?>
                                <p class="rounded-lg border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-700">
                                    <?= e(mb_strimwidth((string) $tree['observations'], 0, 220, '...')) ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($lastAction): ?>
                                <p class="text-[11px] text-ink-500">
                                    <strong class="text-ink-700">Último marco (<?= date('d/m/Y H:i', strtotime((string) $lastAction['created_at'])) ?>):</strong>
                                    <?= e((string) ($lastAction['notes'] ?? $lastAction['event_type'])) ?>
                                </p>
                            <?php endif; ?>

                            <!-- Formulário Rápido de Ação / Protocolo Técnico -->
                            <form method="POST" action="<?= url('admin/alertas/' . $tree['id'] . '/acao') ?>"
                                  class="mt-3 grid grid-cols-1 gap-2.5 border-t border-stone-line pt-3 sm:grid-cols-12">
                                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

                                <div class="sm:col-span-3">
                                    <select name="action_type"
                                            class="w-full rounded-xl border border-stone-line bg-canvas px-2.5 py-2 text-xs font-semibold text-ink-900">
                                        <option value="vistoria_agendada">Agendar vistoria técnica</option>
                                        <option value="poda_realizada">Poda realizada (marcar Saudável)</option>
                                        <option value="tratamento_fitossanitario">Tratamento fitossanitário</option>
                                        <option value="marcar_saudavel">Resolver · Marcar como Saudável</option>
                                        <option value="nota_tecnica">Nota técnica no prontuário</option>
                                    </select>
                                    <input type="hidden" name="mark_healthy" value="1">
                                </div>

                                <div class="sm:col-span-2">
                                    <input type="text" name="protocol_code" maxlength="50"
                                           placeholder="Protocolo (opcional)"
                                           class="w-full rounded-xl border border-stone-line bg-canvas px-3 py-2 font-mono text-xs text-ink-900 placeholder:text-ink-400">
                                </div>

                                <div class="sm:col-span-5">
                                    <input type="text" name="notes" maxlength="800"
                                           placeholder="Detalhes da vistoria, equipe responsável ou prazo..."
                                           class="w-full rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-900 placeholder:text-ink-400">
                                </div>

                                <div class="sm:col-span-2">
                                    <button type="submit"
                                            class="w-full rounded-xl bg-canopy-900 px-3 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                                        Registrar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
