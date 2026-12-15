<?php
use GreenAir\Core\Request;
use GreenAir\Core\Router;
use GreenAir\Services\BotanicalGuideService;
use GreenAir\Services\CacheService;
use GreenAir\Services\SpeciesIdentificationService;
use GreenAir\Services\StatsService;

/** @var TestRunner $runner */

$runner->test('BotanicalGuideService enriquece espécies nativas/exóticas e gera fallback dinâmico limpo', function (TestRunner $t) {
    $ipe = BotanicalGuideService::profileFor('Ipê-Amarelo', 'Handroanthus chrysotrichus');
    $t->assertTrue($ipe['curated']);
    $t->assertEquals('nativa', $ipe['origin_slug']);
    $t->assertEquals('Bignoniaceae', $ipe['family']);

    $flam = BotanicalGuideService::profileFor('Flamboyant', 'Delonix regia');
    $t->assertTrue($flam['curated']);
    $t->assertEquals('exotica', $flam['origin_slug']);

    $custom = BotanicalGuideService::profileFor('Árvore Rara Local', 'Ficus urbana');
    $t->assertFalse($custom['curated']);
    $t->assertContains('Árvore Rara Local', $custom['summary']);
    $t->assertContains('Ficus', $custom['family']);
});

$runner->test('StatsService extrai bairros de endereços Nominatim/manuais e calcula comparativo regional', function (TestRunner $t) {
    $t->assertEquals('Bela Vista', StatsService::extractRegionFromAddress('Avenida Paulista, Bela Vista, São Paulo, Região Sudeste, 01310-100, Brasil'));
    $t->assertEquals('Jardim América', StatsService::extractRegionFromAddress('Rua das Flores, 120 - Jardim América, SP'));
    $t->assertEquals('Parque Ibirapuera', StatsService::extractRegionFromAddress('Parque Ibirapuera, Vila Mariana, São Paulo'));
    $t->assertEquals(null, StatsService::extractRegionFromAddress(''));

    $rows = [
        ['address' => 'Av. Paulista, Bela Vista, São Paulo, Brasil', 'status_name' => 'Saudável'],
        ['address' => 'Rua Augusta, bela vista, SP', 'status_name' => 'Risco de Queda'],
        ['address' => 'Rua Oscar Freire, Pinheiros, São Paulo', 'status_name' => 'Saudável'],
    ];

    $agg = StatsService::aggregateNeighborhoods($rows, 10);
    $t->assertEquals(2, count($agg));
    $t->assertEquals('Bela Vista', $agg[0]['region']);
    $t->assertEquals(2, $agg[0]['total']);
    $t->assertEquals(1, $agg[0]['healthy']);
    $t->assertEquals(1, $agg[0]['risk']);
    $t->assertEquals(50.0, $agg[0]['health_rate']);
});

$runner->test('SpeciesIdentificationService reutiliza cache SHA-256 sem refazer chamada externa', function (TestRunner $t) {
    $tmp = STORAGE_PATH . '/cache/_test_ai_sha_cache.jpg';
    file_put_contents($tmp, 'imagem-teste-green-air-v54');

    $cache = new CacheService();
    $key = SpeciesIdentificationService::cacheKeyForFile($tmp);
    $t->assertTrue(is_string($key) && str_starts_with($key, 'ai_species_'));

    // Pré-aquece cache simulando resultado prévio do provedor externo
    $cache->set($key, [
        'provider'        => 'plantnet',
        'raw_suggestions' => [
            ['common_name' => 'Sibipiruna', 'scientific_name' => 'Cenostigma pluviosum', 'confidence' => 91],
        ],
    ], 120);

    $service = new SpeciesIdentificationService('fake-key-cached', '', null, $cache);
    $catalog = [['id' => 9, 'name' => 'Sibipiruna', 'scientific_name' => 'Cenostigma pluviosum']];
    $res = $service->identify($tmp, 'image/jpeg', $catalog);

    $t->assertTrue($res['success']);
    $t->assertTrue($res['cached'] ?? false);
    $t->assertEquals('plantnet', $res['provider']);
    $t->assertEquals(9, $res['suggestions'][0]['local_species_id'] ?? null);

    $cache->forget($key);
    @unlink($tmp);
});

$runner->test('Rotas v5.4 de Enciclopédia e Central de Alertas resolvem com segurança adequada', function (TestRunner $t) {
    $router = new Router();
    require ROOT_PATH . '/routes/web.php';

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/Desenvolvimentos/green-air/especie/4';
    $matchSpecies = $router->resolve(new Request());
    $t->assertTrue($matchSpecies !== null);
    $t->assertEquals('4', $matchSpecies['params']['id']);

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/Desenvolvimentos/green-air/admin/alertas/22/acao';
    $matchAlert = $router->resolve(new Request());
    $t->assertTrue($matchAlert !== null);
    $t->assertTrue(in_array('auth', $matchAlert['middlewares'], true));
    $t->assertTrue(in_array('admin', $matchAlert['middlewares'], true));
    $t->assertTrue(in_array('csrf', $matchAlert['middlewares'], true));
    $t->assertEquals('22', $matchAlert['params']['id']);
});
