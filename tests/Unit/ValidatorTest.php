<?php
use GreenAir\Core\Validator;

/** @var TestRunner $runner */

$runner->test('Validator aceita coordenadas geográficas válidas e campos obrigatórios', function (TestRunner $t) {
    $v = (new Validator())
        ->required('name', 'Ipê-Amarelo', 'Obrigatório')
        ->email('email', 'guardiao@greenair.org')
        ->latitude('lat', '-23.550520')
        ->longitude('lng', '-46.633308')
        ->in('size', 'Médio', ['Pequeno', 'Médio', 'Grande'], 'Inválido')
        ->optionalIntRange('age', '15', 0, 1000, 'Idade inválida');

    $t->assertFalse($v->fails(), 'Validação deveria passar sem erros');
    $t->assertEquals([], $v->errors());
});

$runner->test('Validator rejeita coordenadas fora dos limites mundiais e e-mail inválido', function (TestRunner $t) {
    $v = (new Validator())
        ->email('email', 'email-invalido')
        ->latitude('lat', '95.12')
        ->longitude('lng', '-185.0')
        ->optionalIntRange('age', '-5', 0, 1000, 'Idade inválida');

    $t->assertTrue($v->fails());
    $errors = $v->errors();
    $t->assertTrue(isset($errors['email'], $errors['lat'], $errors['lng'], $errors['age']));
});

$runner->test('Validator bloqueia tabelas não autorizadas em existsInTable (anti-SQLi)', function (TestRunner $t) {
    $thrown = false;
    try {
        (new Validator())->existsInTable('id', 1, 'users; DROP TABLE trees;--', 'Erro');
    } catch (InvalidArgumentException) {
        $thrown = true;
    }
    $t->assertTrue($thrown, 'Deveria lançar InvalidArgumentException para tabela fora da allowlist');
});
