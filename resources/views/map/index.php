<?php
/**
 * Mapa Interativo Geoespacial — Green Air v4.0
 * Hidrata a Ilha React MapExplorerIsland ocupando 100% da viewport útil
 *
 * @var array      $species
 * @var array      $statuses
 * @var array|null $currentUser
 */

$mapProps = [
    'species'         => array_map(static fn($sp) => [
        'id'              => (int) $sp['id'],
        'name'            => (string) $sp['name'],
        'scientific_name' => $sp['scientific_name'] ?: null,
    ], $species ?? []),
    'statuses'        => array_map(static fn($st) => [
        'id'          => (int) $st['id'],
        'name'        => (string) $st['name'],
        'description' => $st['description'] ?: null,
    ], $statuses ?? []),
    'isAuthenticated' => !empty($currentUser),
];
?>

<?= island('map-explorer', $mapProps, 'w-full') ?>
