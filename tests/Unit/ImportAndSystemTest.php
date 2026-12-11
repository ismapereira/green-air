<?php
use GreenAir\Services\ImportService;
use GreenAir\Services\SystemDiagnosticsService;

/** @var TestRunner $runner */

$runner->test('ImportService analisa CSV com ponto-e-vírgula (Excel PT-BR) e rejeita coordenadas inválidas', function (TestRunner $t) {
    $species = [
        ['id' => 1, 'name' => 'Não identificada', 'scientific_name' => null],
        ['id' => 2, 'name' => 'Ipê-Amarelo', 'scientific_name' => 'Handroanthus chrysotrichus'],
    ];
    $statuses = [
        ['id' => 1, 'name' => 'Saudável'],
        ['id' => 2, 'name' => 'Necessita Poda'],
    ];

    $csv = "\xEF\xBB\xBFespecie;status;porte;idade_aprox;latitude;longitude;endereco\n"
         . "Ipe Amarelo;Necessita Poda;Grande;15;-23.5505;-46.6333;Av. Paulista\n"
         . "Desconhecida;Saudável;Pequeno;3;99.999;-46.6333;Inválida\n";

    $service = new ImportService();
    $parsed = $service->parseContent($csv, 'csv', $species, $statuses);

    $t->assertEquals('csv', $parsed['format']);
    $t->assertEquals(2, $parsed['total_rows']);
    $t->assertEquals(1, count($parsed['valid']));
    $t->assertEquals(1, count($parsed['errors']));
    $t->assertEquals(2, $parsed['valid'][0]['species_id']);
    $t->assertEquals(2, $parsed['valid'][0]['status_id']);
    $t->assertEquals('Grande', $parsed['valid'][0]['size']);
});

$runner->test('ImportService analisa GeoJSON RFC 7946 extraindo [lng, lat] corretamente', function (TestRunner $t) {
    $species = [['id' => 5, 'name' => 'Ipê-Amarelo', 'scientific_name' => 'Handroanthus chrysotrichus']];
    $statuses = [['id' => 1, 'name' => 'Saudável']];

    $service = new ImportService();
    $parsed = $service->parseContent(ImportService::sampleGeoJson(), 'geojson', $species, $statuses);

    $t->assertEquals('geojson', $parsed['format']);
    $t->assertEquals(1, count($parsed['valid']));
    $t->assertEquals(0, count($parsed['errors']));
    $t->assertEquals(-23.55052, $parsed['valid'][0]['latitude']);
    $t->assertEquals(-46.633308, $parsed['valid'][0]['longitude']);
    $t->assertEquals(5, $parsed['valid'][0]['species_id']);
});

$runner->test('ImportService::parseBatchRows valida lotes JSON assíncronos (até 250 linhas/lote)', function (TestRunner $t) {
    $species = [
        ['id' => 1, 'name' => 'Não identificada', 'scientific_name' => null],
        ['id' => 7, 'name' => 'Sibipiruna', 'scientific_name' => 'Cenostigma pluviosum'],
    ];
    $statuses = [
        ['id' => 1, 'name' => 'Saudável'],
        ['id' => 3, 'name' => 'Risco de Queda'],
    ];

    $service = new ImportService();
    $batch = $service->parseBatchRows([
        ['line' => 1, 'especie' => 'Sibipiruna', 'status' => 'Risco de Queda', 'porte' => 'Grande', 'latitude' => -23.55, 'longitude' => -46.63, 'endereco' => 'Parque Ibirapuera'],
        ['line' => 2, 'especie' => 'Sibipiruna', 'status' => 'Saudável', 'latitude' => 120.5, 'longitude' => -46.63],
    ], $species, $statuses, 200);

    $t->assertEquals(2, $batch['total_rows']);
    $t->assertEquals(1, count($batch['valid']));
    $t->assertEquals(1, count($batch['errors']));
    $t->assertEquals(7, $batch['valid'][0]['species_id']);
    $t->assertEquals(3, $batch['valid'][0]['status_id']);
});

$runner->test('SystemDiagnosticsService gera thumbnails WebP faltantes em lote (backfill)', function (TestRunner $t) {
    if (!extension_loaded('gd')) {
        $t->assertTrue(true);
        return;
    }

    $tmpDir = STORAGE_PATH . '/cache/_test_backfill';
    @mkdir($tmpDir, 0755, true);

    $img = imagecreatetruecolor(800, 600);
    imagejpeg($img, $tmpDir . '/legacy_tree.jpg', 85);
    imagedestroy($img);

    $diag = new SystemDiagnosticsService();
    $before = $diag->inspectThumbnails($tmpDir);
    $t->assertEquals(1, $before['total']);
    $t->assertEquals(1, $before['missing']);

    $res = $diag->generateMissingThumbnails(10, $tmpDir);
    $t->assertEquals(1, $res['generated']);
    $t->assertEquals(0, $res['remaining']);

    $after = $diag->inspectThumbnails($tmpDir);
    $t->assertEquals(0, $after['missing']);

    foreach (glob($tmpDir . '/thumbs/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($tmpDir . '/thumbs');
    @unlink($tmpDir . '/legacy_tree.jpg');
    @rmdir($tmpDir);
});
