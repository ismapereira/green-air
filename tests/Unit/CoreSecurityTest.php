<?php
use GreenAir\Core\Request;
use GreenAir\Core\Router;
use GreenAir\Models\PasswordReset;
use GreenAir\Services\MailService;

/** @var TestRunner $runner */

$runner->test('Router injeta CSRF automaticamente em POST e extrai parâmetros dinâmicos', function (TestRunner $t) {
    $router = new Router();
    $router->get('/arvore/{id}', ['TreeCtrl', 'show']);
    $router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function (Router $r) {
        $r->post('/arvores/{id}/excluir', ['AdminCtrl', 'delete']);
    });

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/Desenvolvimentos/green-air/arvore/77?ref=mapa';
    $matchGet = $router->resolve(new Request());
    $t->assertTrue($matchGet !== null);
    $t->assertEquals('77', $matchGet['params']['id']);
    $t->assertEquals([], $matchGet['middlewares']);

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/Desenvolvimentos/green-air/admin/arvores/77/excluir';
    $matchPost = $router->resolve(new Request());
    $t->assertTrue($matchPost !== null);
    $t->assertTrue(in_array('csrf', $matchPost['middlewares'], true), 'POST deve incluir middleware csrf');
    $t->assertTrue(in_array('admin', $matchPost['middlewares'], true));
});

$runner->test('Request separa query GET de input POST e reconhece API JSON', function (TestRunner $t) {
    $_GET = ['page' => '3', 'search' => 'ipê'];
    $_POST = ['role' => 'admin'];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/Desenvolvimentos/green-air/api/mapa/arvores?page=3';
    $_SERVER['HTTP_ACCEPT'] = 'text/html';

    $req = new Request();
    $t->assertEquals('3', $req->query('page'));
    $t->assertEquals('ipê', $req->query('search'));
    $t->assertEquals('admin', $req->input('role'));
    $t->assertTrue($req->wantsJson(), 'Rotas /api/* devem ser reconhecidas como JSON');
});

$runner->test('Helpers previnem XSS em HTML e em props JSON de Ilhas React', function (TestRunner $t) {
    $escaped = e('<script>alert("xss")</script>');
    $t->assertNotContains('<script>', $escaped);

    $htmlIsland = island('demo', ['title' => '</script><img src=x onerror=alert(1)>']);
    $t->assertNotContains('</script>', $htmlIsland);
    $t->assertContains('data-island="demo"', $htmlIsland);
});

$runner->test('MailService sanitiza cabeçalhos SMTP contra Header Injection e PasswordReset gera SHA-256', function (TestRunner $t) {
    $mail = new MailService();
    $sanitized = $mail->sanitizeHeader("user@test.com\r\nBcc: attacker@evil.com");
    $t->assertNotContains("\r", $sanitized);
    $t->assertNotContains("\n", $sanitized);

    $hash = PasswordReset::hashToken(str_repeat('a', 64));
    $t->assertEquals(64, strlen($hash));
    $t->assertEquals($hash, PasswordReset::hashToken(str_repeat('a', 64)));
});

$runner->test('Helpers de domínio formatam código editorial e semântica de status', function (TestRunner $t) {
    $t->assertEquals('#GA-0007', specimen_code(7));
    $t->assertEquals('#GA-1234', specimen_code(1234));
    $t->assertEquals('healthy', tree_status_meta('Saudável')['slug']);
    $t->assertEquals('pruning', tree_status_meta('Necessita Poda')['slug']);
    $t->assertEquals('risk', tree_status_meta('Risco de Queda')['slug']);
    $t->assertEquals('sick', tree_status_meta('Doente')['slug']);
});

$runner->test('Rotas críticas de curadoria e leitura por tipo exigem Auth, Admin e CSRF', function (TestRunner $t) {
    $router = new Router();
    require ROOT_PATH . '/routes/web.php';

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/Desenvolvimentos/green-air/api/notificacoes/ler-tipo';
    $matchNotif = $router->resolve(new Request());
    $t->assertTrue($matchNotif !== null);
    $t->assertTrue(in_array('auth', $matchNotif['middlewares'], true));
    $t->assertTrue(in_array('csrf', $matchNotif['middlewares'], true));

    $_SERVER['REQUEST_URI'] = '/Desenvolvimentos/green-air/admin/sugestoes/15/aprovar-especie';
    $matchApprove = $router->resolve(new Request());
    $t->assertTrue($matchApprove !== null);
    $t->assertTrue(in_array('auth', $matchApprove['middlewares'], true));
    $t->assertTrue(in_array('admin', $matchApprove['middlewares'], true));
    $t->assertTrue(in_array('csrf', $matchApprove['middlewares'], true));
    $t->assertEquals('15', $matchApprove['params']['id']);
});
