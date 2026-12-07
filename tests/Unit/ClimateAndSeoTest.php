<?php
use GreenAir\Controllers\SeoController;
use GreenAir\Services\ClimateService;

/** @var TestRunner $runner */

$runner->test('ClimateService classifica AQI em escala 1-5 e converte European AQI corretamente', function (TestRunner $t) {
    $good = ClimateService::classifyAqi(1);
    $t->assertEquals('Boa', $good['label']);

    $mod = ClimateService::classifyAqi(3);
    $t->assertEquals('Moderada', $mod['label']);

    $t->assertEquals(1, ClimateService::europeanAqiToScale(15.0));
    $t->assertEquals(2, ClimateService::europeanAqiToScale(35.0));
    $t->assertEquals(3, ClimateService::europeanAqiToScale(52.0));
    $t->assertEquals(4, ClimateService::europeanAqiToScale(75.0));
    $t->assertEquals(5, ClimateService::europeanAqiToScale(110.0));
});

$runner->test('SeoController::buildSitemapXml gera XML válido escapado com rotas públicas e espécimes', function (TestRunner $t) {
    $xml = SeoController::buildSitemapXml(
        [['loc' => 'http://localhost/mapa', 'changefreq' => 'daily', 'priority' => '0.9']],
        [['id' => 42, 'last_mod' => '2026-12-06 10:00:00']]
    );

    $t->assertContains('<?xml version="1.0" encoding="UTF-8"?>', $xml);
    $t->assertContains('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
    $t->assertContains('<loc>http://localhost/mapa</loc>', $xml);
    $t->assertContains('arvore/42</loc>', $xml);
    $t->assertContains('<lastmod>2026-12-06</lastmod>', $xml);
});
