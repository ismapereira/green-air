<?php
use GreenAir\Services\CacheService;

/** @var TestRunner $runner */

$tmpCacheDir = STORAGE_PATH . '/cache/_test_suite';
$cache = new CacheService($tmpCacheDir);

$runner->test('CacheService grava, lê e evita recalcular callback no remember()', function (TestRunner $t) use ($cache) {
    $calls = 0;
    $first = $cache->remember('stats_unit_test', 60, function () use (&$calls) {
        $calls++;
        return ['total' => 123];
    });
    $second = $cache->remember('stats_unit_test', 60, function () use (&$calls) {
        $calls++;
        return ['total' => 999];
    });

    $t->assertEquals(1, $calls, 'Callback deve ser executado apenas uma vez no cache hit');
    $t->assertEquals(['total' => 123], $first);
    $t->assertEquals(['total' => 123], $second);
});

$runner->test('CacheService invalida chaves por prefixo e sanitiza nomes contra path traversal', function (TestRunner $t) use ($cache, $tmpCacheDir) {
    $cache->set('stats_a', 1, 60);
    $cache->set('stats_b', 2, 60);
    $cache->set('other_c', 3, 60);
    $cache->set('../../escape_attempt', 'safe', 60);

    $removed = $cache->forgetByPrefix('stats_');
    $t->assertTrue($removed >= 2);
    $t->assertEquals(null, $cache->get('stats_a'));
    $t->assertEquals(3, $cache->get('other_c'));
    $t->assertEquals('safe', $cache->get('../../escape_attempt'));

    // Limpeza do diretório temporário de teste
    foreach (glob($tmpCacheDir . '/*.json') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($tmpCacheDir);
});
