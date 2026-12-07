<?php
use GreenAir\Services\CacheService;
use GreenAir\Services\RateLimitService;

/** @var TestRunner $runner */

$tmpRlDir = STORAGE_PATH . '/cache/_test_ratelimit';
$limiter = new RateLimitService($tmpRlDir);

$runner->test('RateLimitService bloqueia após atingir o limite e informa remaining/availableIn', function (TestRunner $t) use ($limiter) {
    $id = '192.168.0.55';
    $t->assertFalse($limiter->tooManyAttempts('forgot_ip', $id, 3, 900));
    $t->assertEquals(3, $limiter->remaining('forgot_ip', $id, 3, 900));

    $limiter->hit('forgot_ip', $id, 900);
    $limiter->hit('forgot_ip', $id, 900);
    $t->assertFalse($limiter->tooManyAttempts('forgot_ip', $id, 3, 900));
    $t->assertEquals(1, $limiter->remaining('forgot_ip', $id, 3, 900));

    $limiter->hit('forgot_ip', $id, 900);
    $t->assertTrue($limiter->tooManyAttempts('forgot_ip', $id, 3, 900));
    $t->assertEquals(0, $limiter->remaining('forgot_ip', $id, 3, 900));
    $t->assertTrue($limiter->availableIn('forgot_ip', $id, 900) > 0);
});

$runner->test('RateLimitService isola buckets e preserva contadores ao limpar cache de estatísticas', function (TestRunner $t) use ($limiter, $tmpRlDir) {
    $limiter->hit('forgot_email', 'teste@greenair.org', 900);
    $t->assertEquals(2, $limiter->remaining('forgot_email', 'teste@greenair.org', 3, 900));

    // Limpar cache stats_ não deve afetar rate limits isolados
    (new CacheService())->forgetByPrefix('stats_');
    $t->assertEquals(2, $limiter->remaining('forgot_email', 'teste@greenair.org', 3, 900));

    $limiter->clear('forgot_email', 'teste@greenair.org');
    $t->assertEquals(3, $limiter->remaining('forgot_email', 'teste@greenair.org', 3, 900));

    // Limpeza de arquivos temporários de teste
    foreach (glob($tmpRlDir . '/*.json') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($tmpRlDir);
});
