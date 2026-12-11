<?php
use GreenAir\Services\SpeciesCuratorService;

/** @var TestRunner $runner */

$runner->test('SpeciesCuratorService sanitiza propostas da IA e rejeita nomes inválidos ou genéricos', function (TestRunner $t) {
    $valid = SpeciesCuratorService::sanitizeProposal("  <b>Flamboyant</b>\n ", 'Delonix   regia', 142);
    $t->assertTrue(is_array($valid));
    $t->assertEquals('Flamboyant', $valid['common_name']);
    $t->assertEquals('Delonix regia', $valid['scientific_name']);
    $t->assertEquals(100, $valid['confidence']);

    // Rejeita espécie genérica e entradas vazias/curtas
    $t->assertEquals(null, SpeciesCuratorService::sanitizeProposal('Não identificada', '', 90));
    $t->assertEquals(null, SpeciesCuratorService::sanitizeProposal('A', '', 50));
    $t->assertEquals(null, SpeciesCuratorService::sanitizeProposal('', '', 0));
});

$runner->test('SpeciesCuratorService gera descrição estruturada, extrai tree_id e evita nota duplicada', function (TestRunner $t) {
    $proposal = [
        'common_name'     => 'Flamboyant',
        'scientific_name' => 'Delonix regia',
        'confidence'      => 94,
    ];

    $title = SpeciesCuratorService::buildSuggestionTitle($proposal);
    $desc  = SpeciesCuratorService::buildSuggestionDescription($proposal, 42);

    $t->assertContains('Flamboyant', $title);
    $t->assertContains('#GA-0042', $desc);
    $t->assertContains('Delonix regia', $desc);

    $extracted = SpeciesCuratorService::extractProposalFromSuggestion([
        'category'    => 'species',
        'title'       => $title,
        'description' => $desc,
    ]);

    $t->assertTrue(is_array($extracted));
    $t->assertEquals('Flamboyant', $extracted['common_name']);
    $t->assertEquals('Delonix regia', $extracted['scientific_name']);
    $t->assertEquals(42, $extracted['tree_id']);

    // Categorias diferentes de 'species' não devem ativar o fluxo de curadoria botânica
    $t->assertEquals(null, SpeciesCuratorService::extractProposalFromSuggestion([
        'category'    => 'feature',
        'title'       => 'Modo escuro',
        'description' => 'Adicionar tema escuro',
    ]));

    // Não duplica nota caso já esteja presente nas observações
    $obs1 = SpeciesCuratorService::appendObservationNote('Árvore florida na praça.', $proposal);
    $obs2 = SpeciesCuratorService::appendObservationNote($obs1, $proposal);
    $t->assertContains('Identificação sugerida por IA', $obs1);
    $t->assertEquals($obs1, $obs2);
});

$runner->test('SpeciesCuratorService identifica propostas irmãs equivalentes para aprovação em lote', function (TestRunner $t) {
    $target = [
        'common_name'     => 'Ipê-Branco',
        'scientific_name' => 'Tabebuia roseoalba',
    ];

    $t->assertTrue(SpeciesCuratorService::proposalsMatch($target, [
        'common_name'     => 'Ipe Branco',
        'scientific_name' => '',
    ]));
    $t->assertTrue(SpeciesCuratorService::proposalsMatch($target, [
        'common_name'     => 'White Trumpet Tree',
        'scientific_name' => 'Tabebuia roseoalba',
    ]));
    $t->assertFalse(SpeciesCuratorService::proposalsMatch($target, [
        'common_name'     => 'Flamboyant',
        'scientific_name' => 'Delonix regia',
    ]));

    $pool = [
        [
            'id'          => 10,
            'category'    => 'species',
            'title'       => 'Nova espécie sugerida (IA): Ipê-Branco',
            'description' => "Nome popular: Ipê-Branco\nNome científico: Tabebuia roseoalba\nÁrvore vinculada: #GA-0010 (ID: 10)",
        ],
        [
            'id'          => 11,
            'category'    => 'species',
            'title'       => 'Nova espécie sugerida (IA): Ipe Branco',
            'description' => "Nome popular: Ipe Branco\nÁrvore vinculada: #GA-0011 (ID: 11)",
        ],
        [
            'id'          => 12,
            'category'    => 'species',
            'title'       => 'Nova espécie sugerida (IA): White Trumpet Tree',
            'description' => "Nome popular: White Trumpet Tree\nNome científico: Tabebuia roseoalba\nÁrvore vinculada: #GA-0012 (ID: 12)",
        ],
        [
            'id'          => 13,
            'category'    => 'species',
            'title'       => 'Nova espécie sugerida (IA): Flamboyant',
            'description' => "Nome popular: Flamboyant\nNome científico: Delonix regia\nÁrvore vinculada: #GA-0013 (ID: 13)",
        ],
    ];

    // Exclui o ID 10 (proposta principal) e captura 11 (nome popular sem acento) e 12 (mesmo nome científico)
    $siblings = SpeciesCuratorService::filterMatchingSiblings($pool, 10, [$target]);
    $t->assertEquals(2, count($siblings));
    $t->assertEquals(11, $siblings[0]['row']['id']);
    $t->assertEquals(11, $siblings[0]['proposal']['tree_id']);
    $t->assertEquals(12, $siblings[1]['row']['id']);
    $t->assertEquals(12, $siblings[1]['proposal']['tree_id']);
});
