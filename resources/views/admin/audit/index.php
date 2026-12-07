<?php
/**
 * Trilha de Auditoria (/admin/auditoria) — Green Air v5.0
 *
 * @var bool   $available
 * @var array  $logs
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $entity
 * @var string $q
 */
$actionLabels = [
    'tree.create'         => ['Cadastro de árvore',    'bg-emerald-50 text-emerald-800 border-emerald-200'],
    'tree.update'         => ['Edição de árvore',      'bg-sky-50 text-sky-800 border-sky-200'],
    'tree.soft_delete'    => ['Arquivamento (lixeira)','bg-amber-50 text-amber-800 border-amber-200'],
    'tree.restore'        => ['Restauração de árvore', 'bg-canopy-50 text-canopy-800 border-canopy-200'],
    'tree.force_delete'   => ['Exclusão definitiva',   'bg-red-50 text-red-800 border-red-200'],
    'user.role_change'    => ['Alteração de cargo',    'bg-purple-50 text-purple-800 border-purple-200'],
    'suggestion.review'   => ['Moderação comunidade',  'bg-linen text-ink-800 border-stone-line'],
    'tree_update.review'  => ['Revisão fitossanitária','bg-canopy-50 text-canopy-800 border-canopy-200'],
];
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-ink-950">Trilha de Auditoria</h1>
            <p class="mt-1 text-sm text-ink-500">
                <?= number_format($total, 0, ',', '.') ?> evento(s) registrado(s) de governança e moderação
            </p>
        </div>

        <form method="GET" action="<?= url('admin/auditoria') ?>" class="flex flex-wrap items-center gap-2">
            <select name="entity" aria-label="Entidade"
                    class="rounded-xl border border-stone-line bg-surface px-3 py-2 text-xs font-medium text-ink-800 focus:border-canopy-600 focus:outline-none">
                <option value="">Todas entidades</option>
                <?php foreach (['tree' => 'Árvores', 'user' => 'Usuários', 'suggestion' => 'Sugestões', 'species' => 'Espécies', 'status' => 'Status'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $entity === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= e($q) ?>"
                   placeholder="Filtrar ação, autor ou detalhe..."
                   class="w-56 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:outline-none">
            <button type="submit" class="rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                Filtrar
            </button>
            <?php if ($entity !== '' || $q !== ''): ?>
                <a href="<?= url('admin/auditoria') ?>" class="rounded-xl border border-stone-line bg-surface px-3 py-2 text-xs font-semibold text-ink-600 hover:bg-linen">
                    Limpar
                </a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!$available): ?>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="font-semibold">Tabela <code>audit_logs</code> ainda não criada neste banco.</p>
            <p class="mt-1 text-xs">
                Execute <code>php database/migrate.php</code> no terminal ou importe <code>database/migrations/2026_12_06_v5_evolution.sql</code> para ativar a trilha de auditoria e o soft-delete.
            </p>
        </div>
    <?php else: ?>
        <div class="plate-card overflow-hidden rounded-2xl">
            <?php if (empty($logs)): ?>
                <p class="py-12 text-center text-sm text-ink-400">Nenhum evento de auditoria encontrado.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-stone-line bg-canvas text-[11px] font-bold uppercase tracking-wider text-ink-500">
                            <tr>
                                <th class="px-4 py-3">Data / Hora</th>
                                <th class="px-4 py-3">Ação</th>
                                <th class="px-4 py-3">Alvo</th>
                                <th class="px-4 py-3">Ator</th>
                                <th class="px-4 py-3">Detalhes</th>
                                <th class="px-4 py-3">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-line">
                            <?php foreach ($logs as $row): ?>
                                <?php
                                $meta = $actionLabels[$row['action']] ?? [$row['action'], 'bg-linen text-ink-700 border-stone-line'];
                                $decoded = !empty($row['details']) ? json_decode((string) $row['details'], true) : null;
                                ?>
                                <tr class="hover:bg-canvas/60">
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-ink-500">
                                        <?= date('d/m/Y H:i', strtotime((string) $row['created_at'])) ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $meta[1] ?>">
                                            <?= e($meta[0]) ?>
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-ink-700">
                                        <?= e($row['entity_type']) ?><?= !empty($row['entity_id']) ? ' #' . (int) $row['entity_id'] : '' ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-ink-900"><?= e($row['actor_name'] ?: 'Sistema') ?></p>
                                        <?php if (!empty($row['actor_email'])): ?>
                                            <p class="text-[11px] text-ink-400"><?= e($row['actor_email']) ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="max-w-xs px-4 py-3 text-ink-600">
                                        <?php if (is_array($decoded) && !empty($decoded)): ?>
                                            <div class="flex flex-wrap gap-1.5">
                                                <?php foreach ($decoded as $k => $v): ?>
                                                    <?php if ($v === null || $v === '') continue; ?>
                                                    <span class="rounded bg-linen px-1.5 py-0.5 font-mono text-[10px] text-ink-700">
                                                        <?= e($k) ?>: <?= e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-ink-400">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-ink-400">
                                        <?= e($row['ip_address'] ?: '—') ?>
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
                    <a href="<?= url('admin/auditoria?' . http_build_query(array_filter(['entity' => $entity, 'q' => $q, 'page' => $page - 1]))) ?>"
                       class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                        ← Anterior
                    </a>
                <?php endif; ?>
                <span class="rounded-xl bg-linen px-4 py-2 font-mono text-xs font-semibold text-ink-700">
                    Página <?= $page ?> de <?= $totalPages ?>
                </span>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= url('admin/auditoria?' . http_build_query(array_filter(['entity' => $entity, 'q' => $q, 'page' => $page + 1]))) ?>"
                       class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                        Próxima →
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
