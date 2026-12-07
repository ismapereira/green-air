<?php
/**
 * Estúdio de Placa Botânica com QR Code (/arvore/{id}/placa) — Green Air v5.1
 *
 * @var array  $tree
 * @var string $treeUrl
 */

$statusMeta = $tree['status_meta'] ?? tree_status_meta((string) $tree['status_name']);
$plateProps = [
    'code'           => (string) $tree['code'],
    'speciesName'    => (string) $tree['species_name'],
    'scientificName' => $tree['scientific_name'] ?: null,
    'statusName'     => (string) $tree['status_name'],
    'statusColor'    => (string) $statusMeta['color'],
    'size'           => $tree['size'] ?: null,
    'address'        => $tree['address'] ?: null,
    'latitude'       => (float) $tree['latitude'],
    'longitude'      => (float) $tree['longitude'],
    'treeUrl'        => (string) $treeUrl,
    'backUrl'        => url('arvore/' . $tree['id']),
];
?>

<section class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:p-0">
    <div class="mb-6 print:hidden">
        <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
            Educação Ambiental & Identificação em Campo
        </p>
        <h1 class="mt-1 font-display text-2xl font-semibold text-ink-950 sm:text-3xl">
            Placa Botânica com QR Code · <?= e($tree['code']) ?>
        </h1>
        <p class="mt-1 text-sm text-ink-500">
            Escolha o formato ideal, imprima em papel resistente ou salve em PDF para identificar esta árvore em praças, parques e escolas.
        </p>
    </div>

    <?= island('botanical-plate', $plateProps) ?>
</section>
