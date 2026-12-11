<?php
/**
 * Central de Moderação (/admin/sugestoes) — Green Air v4.0
 * Duas abas: Sugestões da Comunidade + Atualizações Colaborativas de Árvores
 *
 * @var string $tab
 * @var array  $suggestions
 * @var array  $treeUpdates
 * @var int    $pendingTreeUpdates
 * @var string $statusFilter
 * @var array  $statusCounts
 * @var string $csrfToken
 */

$pendingCommunity = (int) ($statusCounts['pending'] ?? 0);
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-semibold text-ink-950">Central de Moderação</h1>
        <p class="mt-1 text-sm text-ink-500">Avalie sugestões de espécies/funcionalidades e valide atualizações enviadas em fichas de árvores.</p>
    </div>

    <!-- Abas -->
    <div class="flex flex-wrap items-center gap-2 border-b border-stone-line pb-3">
        <a href="<?= url('admin/sugestoes?tab=community') ?>"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition-colors <?= $tab === 'community' ? 'bg-canopy-900 text-canvas' : 'bg-surface border border-stone-line text-ink-700 hover:bg-linen' ?>">
            Sugestões da Comunidade
            <?php if ($pendingCommunity > 0): ?>
                <span class="rounded-full bg-terracotta-500 px-1.5 py-0.2 font-mono text-[10px] text-white"><?= $pendingCommunity ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= url('admin/sugestoes?tab=trees') ?>"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition-colors <?= $tab === 'trees' ? 'bg-canopy-900 text-canvas' : 'bg-surface border border-stone-line text-ink-700 hover:bg-linen' ?>">
            Atualizações de Árvores
            <?php if ($pendingTreeUpdates > 0): ?>
                <span class="rounded-full bg-terracotta-500 px-1.5 py-0.2 font-mono text-[10px] text-white"><?= $pendingTreeUpdates ?></span>
            <?php endif; ?>
        </a>
    </div>

    <?php if ($tab === 'community'): ?>
        <!-- Filtros de Status (GET query corrigido!) -->
        <div class="flex flex-wrap gap-1.5">
            <?php
            $filterLabels = [
                'all'         => 'Todas',
                'pending'     => 'Pendentes',
                'reviewed'    => 'Em análise',
                'accepted'    => 'Aceitas',
                'implemented' => 'Implementadas',
                'rejected'    => 'Arquivadas',
            ];
            foreach ($filterLabels as $k => $lbl):
                $active = $statusFilter === $k;
                $cnt = $k === 'all' ? array_sum($statusCounts) : (int) ($statusCounts[$k] ?? 0);
            ?>
                <a href="<?= url('admin/sugestoes?tab=community&status=' . $k) ?>"
                   class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors <?= $active ? 'border-canopy-900 bg-canopy-900 text-canvas' : 'border-stone-line bg-surface text-ink-700 hover:bg-linen' ?>">
                    <?= $lbl ?> <span class="ml-1 font-mono opacity-75">(<?= $cnt ?>)</span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($suggestions)): ?>
            <div class="plate-card rounded-2xl py-12 text-center text-sm text-ink-400">
                Nenhuma sugestão encontrada neste filtro.
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($suggestions as $sug): ?>
                    <article class="plate-card rounded-2xl p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-md bg-linen px-2.5 py-0.5 text-[11px] font-semibold uppercase text-ink-700">
                                <?= e($sug['category']) ?>
                            </span>
                            <span class="font-mono text-xs text-ink-400">
                                <?= e($sug['user_name']) ?> (<?= e($sug['user_email']) ?>) · <?= date('d/m/Y H:i', strtotime($sug['created_at'])) ?>
                            </span>
                        </div>

                        <h2 class="mt-2.5 font-display text-lg font-semibold text-ink-950"><?= e($sug['title']) ?></h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-600"><?= nl2br(e($sug['description'])) ?></p>

                        <?php
                        $speciesProposal = $sug['species_proposal'] ?? null;
                        $siblingCount = (int) ($sug['sibling_count'] ?? 0);
                        $canQuickApproveSpecies = $speciesProposal !== null
                            && in_array($sug['status'], ['pending', 'reviewed'], true);
                        ?>
                        <?php if ($canQuickApproveSpecies): ?>
                            <form method="POST" action="<?= url('admin/sugestoes/' . $sug['id'] . '/aprovar-especie') ?>"
                                  class="mt-4 space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">
                                        Curadoria de Nova Espécie (1 clique)
                                    </p>
                                    <?php if (!empty($speciesProposal['tree_id'])): ?>
                                        <a href="<?= url('arvore/' . (int) $speciesProposal['tree_id']) ?>"
                                           target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-canopy-900 underline">
                                            Ver foto da árvore <?= e(specimen_code((int) $speciesProposal['tree_id'])) ?> →
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                                    <div class="sm:col-span-4">
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-emerald-900">
                                            Nome popular *
                                        </label>
                                        <input type="text" name="species_name" required maxlength="100"
                                               value="<?= e($speciesProposal['common_name']) ?>"
                                               class="w-full rounded-lg border border-emerald-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-950 focus:border-canopy-700 focus:outline-none">
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-emerald-900">
                                            Nome científico
                                        </label>
                                        <input type="text" name="scientific_name" maxlength="100"
                                               value="<?= e($speciesProposal['scientific_name']) ?>"
                                               placeholder="Ex: Delonix regia"
                                               class="w-full rounded-lg border border-emerald-200 bg-surface px-3 py-1.5 font-display text-xs italic text-ink-900 focus:border-canopy-700 focus:outline-none">
                                    </div>
                                    <div class="flex items-end sm:col-span-4">
                                        <button type="submit"
                                                class="w-full rounded-lg bg-canopy-900 px-3 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                                            <?= $siblingCount > 0
                                                ? 'Aprovar em Lote (' . ($siblingCount + 1) . ' propostas)'
                                                : (!empty($speciesProposal['tree_id'])
                                                    ? 'Aprovar, Cadastrar e Vincular Árvore'
                                                    : 'Aprovar e Cadastrar no Catálogo') ?>
                                        </button>
                                    </div>
                                </div>
                                <?php if ($siblingCount > 0): ?>
                                    <label class="flex items-center gap-2 rounded-lg border border-emerald-200/80 bg-white/75 px-3 py-2 text-xs text-emerald-950">
                                        <input type="checkbox" name="approve_siblings" value="1" checked
                                               class="rounded border-emerald-300 text-canopy-800 focus:ring-canopy-600">
                                        <span>
                                            Aprovar e re-vincular também <strong>+<?= $siblingCount ?></strong> outra(s) proposta(s) pendente(s) desta mesma espécie (notificando todos os autores).
                                        </span>
                                    </label>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>

                        <form method="POST" action="<?= url('admin/sugestoes/' . $sug['id'] . '/status') ?>"
                              class="mt-4 grid grid-cols-1 gap-3 border-t border-stone-line pt-4 sm:grid-cols-12">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <div class="sm:col-span-3">
                                <select name="status" class="w-full rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs font-semibold text-ink-900">
                                    <?php foreach (['pending' => 'Pendente', 'reviewed' => 'Em análise', 'accepted' => 'Aceita', 'implemented' => 'Implementada', 'rejected' => 'Arquivada'] as $val => $txt): ?>
                                        <option value="<?= $val ?>" <?= $sug['status'] === $val ? 'selected' : '' ?>><?= $txt ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="sm:col-span-7">
                                <input type="text" name="admin_response" value="<?= e($sug['admin_response'] ?? '') ?>"
                                       placeholder="Resposta da curadoria (enviada na notificação ao autor)..."
                                       class="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2 text-xs text-ink-900 placeholder:text-ink-400">
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="w-full rounded-xl bg-canopy-900 px-3 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                                    Atualizar
                                </button>
                            </div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <!-- Aba 2: Atualizações de Árvores (tree_suggestions) -->
        <?php if (empty($treeUpdates)): ?>
            <div class="plate-card rounded-2xl py-12 text-center text-sm text-ink-400">
                Nenhuma sugestão de atualização de árvore enviada ainda.
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($treeUpdates as $upd): ?>
                    <article class="plate-card rounded-2xl p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <a href="<?= url('arvore/' . $upd['tree_id']) ?>" class="font-display text-base font-semibold text-canopy-900 hover:underline">
                                    <?= e($upd['species_name']) ?> <?= e(specimen_code((int) $upd['tree_id'])) ?>
                                </a>
                                <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-semibold <?= $upd['status'] === 'approved' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($upd['status'] === 'rejected' ? 'border-stone-200 bg-stone-100 text-stone-600' : 'border-amber-200 bg-amber-50 text-amber-800') ?>">
                                    <?= e($upd['status']) ?>
                                </span>
                            </div>
                            <span class="font-mono text-xs text-ink-400">
                                por <?= e($upd['user_name']) ?> · <?= date('d/m/Y H:i', strtotime($upd['created_at'])) ?>
                            </span>
                        </div>

                        <p class="mt-2 text-sm leading-relaxed text-ink-700"><?= nl2br(e($upd['suggestion'])) ?></p>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-stone-line pt-3">
                            <a href="<?= url('editar-arvore/' . $upd['tree_id']) ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                                Editar ficha da árvore →
                            </a>
                            <?php if ($upd['status'] === 'pending'): ?>
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="<?= url('admin/atualizacoes/' . $upd['id'] . '/revisar') ?>">
                                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="rounded-lg bg-canopy-900 px-3 py-1.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                                            Aprovar (+<?= POINTS_TREE_SUGGESTION ?> pts)
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= url('admin/atualizacoes/' . $upd['id'] . '/revisar') ?>">
                                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="rounded-lg border border-stone-line bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-700 hover:bg-linen">
                                            Arquivar
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
