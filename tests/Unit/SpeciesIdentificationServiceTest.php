<?php
use GreenAir\Services\SpeciesIdentificationService;

/** @var TestRunner $runner */

$runner->test('SpeciesIdentificationService pareia espécie por nome científico, popular (sem acento) e gênero', function (TestRunner $t) {
    $service = new SpeciesIdentificationService('', '');
    $catalog = [
        ['id' => 1, 'name' => 'Não identificada', 'scientific_name' => null],
        ['id' => 2, 'name' => 'Ipê-Amarelo', 'scientific_name' => 'Handroanthus chrysotrichus'],
        ['id' => 3, 'name' => 'Jacarandá-Mimoso', 'scientific_name' => 'Jacaranda mimosifolia'],
        ['id' => 4, 'name' => 'Sibipiruna', 'scientific_name' => 'Cenostigma pluviosum'],
    ];

    // 1. Match por nome científico exato
    $m1 = $service->matchLocalSpecies('Jacaranda mimosifolia', 'Blue Jacaranda', $catalog);
    $t->assertEquals(3, $m1['id'] ?? null);

    // 2. Match por nome popular ignorando acentos e hífens
    $m2 = $service->matchLocalSpecies('Unknown sp.', 'Ipe Amarelo', $catalog);
    $t->assertEquals(2, $m2['id'] ?? null);

    // 3. Fallback por gênero botânico
    $m3 = $service->matchLocalSpecies('Handroanthus impetiginosus', 'Ipê-Roxo', $catalog);
    $t->assertEquals(2, $m3['id'] ?? null);
});

$runner->test('SpeciesIdentificationService degrada graciosamente quando nenhuma chave de IA está configurada', function (TestRunner $t) {
    $tmp = STORAGE_PATH . '/cache/_test_ai_sample.jpg';
    file_put_contents($tmp, 'stub');

    $service = new SpeciesIdentificationService('', '');
    $res = $service->identify($tmp, 'image/jpeg', []);

    $t->assertTrue($res['success']);
    $t->assertFalse($res['configured']);
    $t->assertEquals([], $res['suggestions']);

    @unlink($tmp);
});

$runner->test('SpeciesIdentificationService extrai JSON do Gemini mesmo com cerca markdown e mapeia MIME corretamente', function (TestRunner $t) {
    $fenced = "```json\n{\"results\":[{\"common_name\":\"Ipê-Roxo\",\"scientific_name\":\"Handroanthus impetiginosus\",\"confidence\":92}]}\n```";
    $parsed = SpeciesIdentificationService::parseGeminiJsonText($fenced);

    $t->assertEquals(1, count($parsed));
    $t->assertEquals('Ipê-Roxo', $parsed[0]['common_name']);
    $t->assertEquals('Handroanthus impetiginosus', $parsed[0]['scientific_name']);
    $t->assertEquals(92.0, $parsed[0]['confidence']);

    $t->assertEquals('png', SpeciesIdentificationService::extensionForMime('image/png'));
    $t->assertEquals('webp', SpeciesIdentificationService::extensionForMime('image/webp'));
    $t->assertEquals('jpg', SpeciesIdentificationService::extensionForMime('image/jpeg'));
});
