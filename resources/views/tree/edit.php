<?php
/**
 * Estúdio de Edição de Árvore (/editar-arvore/{id}) — Green Air v4.0
 *
 * @var array       $tree
 * @var array       $species
 * @var array       $statuses
 * @var array       $errors
 * @var string|null $error
 */

$formProps = [
    'mode'         => 'edit',
    'actionUrl'    => url('editar-arvore/' . $tree['id']),
    'species'      => array_map(static fn($sp) => [
        'id'              => (int) $sp['id'],
        'name'            => (string) $sp['name'],
        'scientific_name' => $sp['scientific_name'] ?: null,
    ], $species ?? []),
    'statuses'     => array_map(static fn($st) => [
        'id'          => (int) $st['id'],
        'name'        => (string) $st['name'],
        'description' => $st['description'] ?: null,
    ], $statuses ?? []),
    'initial'      => [
        'species_id'   => (int) ($tree['species_id'] ?? 0),
        'status_id'    => (int) ($tree['status_id'] ?? 0),
        'latitude'     => (string) ($tree['latitude'] ?? ''),
        'longitude'    => (string) ($tree['longitude'] ?? ''),
        'address'      => (string) ($tree['address'] ?? ''),
        'size'         => (string) ($tree['size'] ?? ''),
        'age_approx'   => (string) ($tree['age_approx'] ?? ''),
        'observations' => (string) ($tree['observations'] ?? ''),
        'photo_url'    => $tree['photo_url'] ?? url('uploads/trees/' . ($tree['photo'] ?? '')),
    ],
    'errors'       => $errors ?? [],
    'generalError' => $error ?? null,
    'pointsReward' => 0,
];
?>

<section class="border-b border-stone-line bg-surface py-8">
    <div class="mx-auto flex max-w-6xl flex-wrap items-end justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div>
            <a href="<?= url('arvore/' . $tree['id']) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-canopy-800">
                <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar à ficha <?= e(specimen_code((int) $tree['id'])) ?>
            </a>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-ink-950">
                Editar Ficha Botânica
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Atualize a espécie, estado de conservação, coordenadas ou fotografia deste espécime.
            </p>
        </div>
        <span class="rounded-lg bg-linen px-3 py-1.5 font-mono text-xs font-semibold text-ink-700">
            <?= e(specimen_code((int) $tree['id'])) ?>
        </span>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <?= island('tree-form', $formProps) ?>
</section>
