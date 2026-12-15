<?php
/**
 * Ficha Botânica Completa da Árvore (/arvore/{id}) — Green Air v4.0
 *
 * @var array      $tree
 * @var bool       $isOwner
 * @var bool       $canEdit
 * @var array      $suggestions
 * @var array      $history
 * @var array|null $currentUser
 */

$statusMeta = $tree['status_meta'] ?? tree_status_meta((string) $tree['status_name']);

$detailIslandProps = [
    'treeId'             => (int) $tree['id'],
    'speciesName'        => (string) $tree['species_name'],
    'statusColor'        => (string) $statusMeta['color'],
    'latitude'           => (float) $tree['latitude'],
    'longitude'          => (float) $tree['longitude'],
    'photoUrl'           => (string) $tree['photo_url'],
    'isAuthenticated'    => !empty($currentUser),
    'initialFollowing'   => !empty($isFollowing),
    'initialFollowers'   => (int) ($followersCount ?? 0),
    'initialSuggestions' => array_map(static fn($s) => [
        'id'         => (int) $s['id'],
        'user_name'  => (string) $s['user_name'],
        'suggestion' => (string) $s['suggestion'],
        'status'     => (string) $s['status'],
        'created_at' => date('d/m/Y H:i', strtotime((string) $s['created_at'])),
    ], $suggestions ?? []),
    'history'            => array_map(static fn($h) => [
        'id'                   => (int) ($h['id'] ?? 0),
        'event_type'           => (string) ($h['event_type'] ?? 'updated'),
        'user_name'            => $h['user_name'] ?? null,
        'previous_status_name' => $h['previous_status_name'] ?? null,
        'new_status_name'      => $h['new_status_name'] ?? null,
        'notes'                => $h['notes'] ?? null,
        'photo_url'            => (!empty($h['photo']) && $h['photo'] !== 'imported-placeholder') ? tree_photo_url((string) $h['photo']) : null,
        'thumb_url'            => (!empty($h['photo']) && $h['photo'] !== 'imported-placeholder') ? tree_thumb_url((string) $h['photo']) : null,
        'created_at'           => date('d/m/Y H:i', strtotime((string) ($h['created_at'] ?? 'now'))),
    ], $history ?? []),
];
?>

<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Breadcrumb e Ações do Dono/Admin -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <nav class="flex items-center gap-2 text-xs font-medium text-ink-500" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>" class="hover:text-canopy-800">Início</a>
            <span>/</span>
            <a href="<?= url('arvores') ?>" class="hover:text-canopy-800">Catálogo</a>
            <span>/</span>
            <span class="font-mono text-ink-900"><?= e($tree['code']) ?></span>
        </nav>

        <div class="flex flex-wrap items-center gap-2">
            <?php
            $sizeLower = mb_strtolower((string) ($tree['size'] ?? ''));
            $treeCo2 = str_contains($sizeLower, 'grande') ? 38 : (str_contains($sizeLower, 'méd') || str_contains($sizeLower, 'med') ? 22 : (str_contains($sizeLower, 'peq') ? 10 : 18));
            $treeShade = str_contains($sizeLower, 'grande') ? 45 : (str_contains($sizeLower, 'méd') || str_contains($sizeLower, 'med') ? 24 : (str_contains($sizeLower, 'peq') ? 9 : 18));
            echo island('social-card', [
                'buttonLabel' => 'Card Stories',
                'payload' => [
                    'kind'           => 'tree',
                    'title'          => (string) $tree['species_name'],
                    'subtitle'       => $tree['scientific_name'] ?: null,
                    'badgeText'      => (string) $tree['status_name'],
                    'badgeColor'     => (string) $statusMeta['color'],
                    'code'           => (string) $tree['code'],
                    'photoUrl'       => str_starts_with((string) $tree['photo_url'], 'data:image/svg') ? null : (string) $tree['photo_url'],
                    'shareUrl'       => url('arvore/' . $tree['id']),
                    'locationOrMeta' => $tree['address'] ?: ('Coordenadas ' . number_format((float) $tree['latitude'], 4) . ', ' . number_format((float) $tree['longitude'], 4)),
                    'metrics'        => [
                        ['label' => 'CO₂ / Ano', 'value' => $treeCo2 . ' kg'],
                        ['label' => 'Sombra Est.', 'value' => $treeShade . ' m²'],
                        ['label' => 'Porte', 'value' => (string) ($tree['size'] ?: 'Urbano')],
                    ],
                ],
            ], 'inline-block');
            ?>
            <a href="<?= url('arvore/' . $tree['id'] . '/placa') ?>"
               class="inline-flex items-center gap-1.5 rounded-xl border border-canopy-200 bg-canopy-50 px-3.5 py-2 text-xs font-semibold text-canopy-900 hover:bg-canopy-100">
                <?= icon('document', 'w-3.5 h-3.5 text-canopy-700') ?>
                Placa QR
            </a>
            <?php if (!empty($canEdit)): ?>
                <a href="<?= url('editar-arvore/' . $tree['id']) ?>"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                    <?= icon('edit', 'w-3.5 h-3.5 text-canopy-700') ?>
                    Editar ficha
                </a>
                <?= island('confirm-button', [
                    'actionUrl'    => url('excluir-arvore/' . $tree['id']),
                    'label'        => 'Excluir',
                    'title'        => 'Remover árvore ' . $tree['code'] . '?',
                    'description'  => 'Esta ação arquiva o registro da árvore com segurança.',
                    'confirmLabel' => 'Sim, remover árvore',
                    'variant'      => 'danger-outline',
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Prancha Principal da Árvore -->
    <div class="plate-card mb-8 overflow-hidden rounded-3xl">
        <div class="grid grid-cols-1 lg:grid-cols-12">
            <!-- Fotografia Principal (abre Lightbox na Ilha React) -->
            <div class="relative bg-linen lg:col-span-6">
                <button type="button" id="tree-photo-lightbox-trigger"
                        class="group relative block h-full min-h-80 w-full cursor-zoom-in overflow-hidden text-left"
                        title="Clique para ampliar a fotografia">
                    <img src="<?= e($tree['photo_url']) ?>"
                         alt="<?= e($tree['species_name']) ?>"
                         class="h-full max-h-[520px] w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]">
                    <span class="absolute left-4 top-4 rounded-lg bg-ink-950/75 px-2.5 py-1 font-mono text-xs font-semibold text-canvas">
                        <?= e($tree['code']) ?>
                    </span>
                    <span class="absolute bottom-4 right-4 rounded-xl bg-ink-950/70 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-sm opacity-90 group-hover:opacity-100">
                        Ampliar imagem
                    </span>
                </button>
            </div>

            <!-- Metadados Botânicos -->
            <div class="flex flex-col justify-between p-6 sm:p-8 lg:col-span-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold <?= $statusMeta['badge'] ?>">
                            <span class="h-2 w-2 rounded-full <?= $statusMeta['dot'] ?>"></span>
                            <?= e($tree['status_name']) ?>
                        </span>
                        <?php if (!empty($tree['size'])): ?>
                            <span class="rounded-full border border-stone-line bg-canvas px-3 py-1 text-xs font-semibold text-ink-700">
                                Porte <?= e($tree['size']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h1 class="mt-4 font-display text-3xl font-semibold leading-tight text-ink-950 sm:text-4xl">
                        <?= e($tree['species_name']) ?>
                    </h1>

                    <?php if (!empty($tree['scientific_name'])): ?>
                        <p class="mt-1 font-display text-base italic text-ink-500">
                            <?= e($tree['scientific_name']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($tree['status_description'])): ?>
                        <p class="mt-3 text-xs leading-relaxed text-ink-500">
                            <?= e($tree['status_description']) ?>
                        </p>
                    <?php endif; ?>

                    <!-- Tabela de Atributos -->
                    <dl class="mt-6 grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                            <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Idade estimada</dt>
                            <dd class="mt-1 font-mono text-sm font-semibold text-ink-900">
                                <?= !empty($tree['age_approx']) ? (int) $tree['age_approx'] . ' anos' : 'Não informada' ?>
                            </dd>
                        </div>
                        <div class="rounded-xl border border-stone-line bg-canvas p-3.5">
                            <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Porte arbóreo</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink-900">
                                <?= !empty($tree['size']) ? e($tree['size']) : 'Não informado' ?>
                            </dd>
                        </div>
                        <div class="col-span-2 rounded-xl border border-stone-line bg-canvas p-3.5">
                            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-ink-400">
                                <?= icon('pin', 'w-3.5 h-3.5 text-canopy-700') ?> Endereço / Referência
                            </dt>
                            <dd class="mt-1 text-sm text-ink-800">
                                <?= !empty($tree['address']) ? e($tree['address']) : 'Apenas coordenadas geográficas registradas' ?>
                            </dd>
                        </div>
                    </dl>

                    <?php if (!empty($tree['observations'])): ?>
                        <div class="mt-4 rounded-xl border border-stone-line bg-canvas p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Observações de campo</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-ink-700">
                                <?= nl2br(e($tree['observations'])) ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Assinatura do Contribuidor -->
                <div class="mt-6 flex items-center justify-between gap-4 border-t border-stone-line pt-5">
                    <div class="flex items-center gap-3">
                        <?php if (!empty($tree['user_photo'])): ?>
                            <img src="<?= url('uploads/users/' . $tree['user_photo']) ?>" alt="<?= e($tree['user_name']) ?>"
                                 class="h-10 w-10 rounded-full object-cover ring-1 ring-stone-line">
                        <?php else: ?>
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-canopy-900 font-display text-sm font-semibold text-canvas">
                                <?= e(mb_strtoupper(mb_substr($tree['user_name'], 0, 1))) ?>
                            </span>
                        <?php endif; ?>
                        <div>
                            <p class="text-xs text-ink-400">Catalogada por</p>
                            <p class="text-sm font-semibold text-ink-900">
                                <a href="<?= url('guardiao/' . $tree['user_id']) ?>" class="hover:text-canopy-800 hover:underline">
                                    <?= e($tree['user_name']) ?>
                                </a>
                                <?php if (!empty($tree['user_level_name'])): ?>
                                    <span class="ml-1 rounded-md bg-linen px-1.5 py-0.5 font-mono text-[10px] text-ink-600">
                                        <?= e($tree['user_level_name']) ?>
                                    </span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-ink-400">Data</p>
                        <p class="font-mono text-xs font-medium text-ink-700">
                            <?= date('d/m/Y', strtotime($tree['created_at'])) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ilha React: Mapa Interativo + Lightbox + Sugestões de Atualização -->
    <?= island('tree-detail', $detailIslandProps) ?>

    <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-stone-line pt-6">
        <a href="<?= url('mapa') ?>"
           class="inline-flex items-center gap-2 rounded-xl border border-stone-line bg-surface px-4 py-2.5 text-xs font-semibold text-ink-800 hover:bg-linen">
            <?= icon('arrow-left', 'w-4 h-4') ?> Voltar ao Mapa
        </a>
        <a href="<?= url('arvores') ?>"
           class="inline-flex items-center gap-2 text-xs font-semibold text-canopy-800 hover:underline">
            Explorar outras árvores no catálogo <?= icon('arrow-right', 'w-4 h-4') ?>
        </a>
    </div>
</section>
