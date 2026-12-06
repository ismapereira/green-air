<?php
/**
 * Estúdio de Cadastro de Árvore (/cadastrar-arvore) — Green Air v4.0
 *
 * @var array       $species
 * @var array       $statuses
 * @var array       $errors
 * @var string|null $error
 * @var array       $old
 */

$formProps = [
    'mode'         => 'create',
    'actionUrl'    => url('cadastrar-arvore'),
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
        'species_id'   => $old['species_id'] ?? '',
        'status_id'    => $old['status_id'] ?? '',
        'latitude'     => (string) ($old['latitude'] ?? ''),
        'longitude'    => (string) ($old['longitude'] ?? ''),
        'address'      => (string) ($old['address'] ?? ''),
        'size'         => (string) ($old['size'] ?? ''),
        'age_approx'   => (string) ($old['age_approx'] ?? ''),
        'observations' => (string) ($old['observations'] ?? ''),
        'photo_url'    => null,
    ],
    'errors'       => $errors ?? [],
    'generalError' => $error ?? null,
    'pointsReward' => POINTS_NEW_TREE,
];
?>

<section class="border-b border-stone-line bg-surface py-8">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <a href="<?= url('painel') ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-canopy-800">
            <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar ao painel
        </a>
        <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-ink-950">
            Catalogar Nova Árvore
        </h1>
        <p class="mt-1 text-sm text-ink-600">
            Marque o ponto no mapa, registre uma fotografia nítida e informe os dados botânicos observados em campo.
        </p>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <?= island('tree-form', $formProps) ?>
</section>
