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
