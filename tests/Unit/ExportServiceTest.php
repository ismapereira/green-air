<?php
use GreenAir\Services\ExportService;

/** @var TestRunner $runner */

$sampleTrees = [
    [
        'id'              => 42,
        'species_name'    => 'Ipê-Amarelo',
        'scientific_name' => 'Handroanthus albus',
        'status_name'     => 'Saudável',
        'size'            => 'Grande',
        'age_approx'      => 25,
        'latitude'        => '-23.55052000',
        'longitude'       => '-46.63330800',
        'address'         => '=HYPERLINK("http://evil.test","Clique")',
        'observations'    => '+SUM(1,2) árvore frondosa',
        'user_name'       => 'Maria Botânica',
        'created_at'      => '2026-12-01 10:00:00',
        'photo'           => 'tree_42.jpg',
    ],
];

$runner->test('ExportService::toCsv inclui BOM UTF-8 e neutraliza CSV Formula Injection', function (TestRunner $t) use ($sampleTrees) {
    $csv = (new ExportService())->toCsv($sampleTrees);

    $t->assertTrue(str_starts_with($csv, "\xEF\xBB\xBF"), 'CSV deve começar com BOM UTF-8');
    $t->assertContains('#GA-0042', $csv);
    $t->assertContains("'=HYPERLINK", $csv, 'Célula iniciada por = deve ser prefixada com apóstrofo');
    $t->assertContains("'+SUM(1,2)", $csv, 'Célula iniciada por + deve ser prefixada com apóstrofo');
});

$runner->test('ExportService::toGeoJson gera FeatureCollection RFC 7946 com [lng, lat]', function (TestRunner $t) use ($sampleTrees) {
    $json = (new ExportService())->toGeoJson($sampleTrees);
    $data = json_decode($json, true);

    $t->assertTrue(is_array($data));
    $t->assertEquals('FeatureCollection', $data['type']);
    $t->assertEquals(1, $data['metadata']['total']);
    $t->assertEquals('Point', $data['features'][0]['geometry']['type']);
    // RFC 7946 exige ordem [longitude, latitude]
    $t->assertEquals(-46.633308, $data['features'][0]['geometry']['coordinates'][0]);
    $t->assertEquals(-23.55052, $data['features'][0]['geometry']['coordinates'][1]);
    $t->assertEquals('#GA-0042', $data['features'][0]['properties']['code']);
});
