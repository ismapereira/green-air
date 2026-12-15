<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\Tree;
use GreenAir\Services\CacheService;

/**
 * SeoController — Sitemap XML dinâmico (/sitemap.xml) e diretivas /robots.txt
 * Melhora indexação territorial de todas as fichas botânicas (/arvore/{id})
 *
 * @package GreenAir\Controllers
 */
class SeoController extends Controller
{
    /**
     * Gera Sitemap XML 0.9 com páginas institucionais e todas as árvores ativas
     */
    public function sitemap(Request $request): void
    {
        $cache = new CacheService();
        $xml = $cache->remember('seo_sitemap_xml', 600, function (): string {
            $staticRoutes = [
                ['loc' => url(''),              'changefreq' => 'daily',  'priority' => '1.0'],
                ['loc' => url('mapa'),          'changefreq' => 'daily',  'priority' => '0.9'],
                ['loc' => url('arvores'),       'changefreq' => 'daily',  'priority' => '0.9'],
                ['loc' => url('especies'),      'changefreq' => 'weekly', 'priority' => '0.8'],
                ['loc' => url('estatisticas'),  'changefreq' => 'daily',  'priority' => '0.8'],
                ['loc' => url('ranking'),       'changefreq' => 'weekly', 'priority' => '0.6'],
                ['loc' => url('termos'),        'changefreq' => 'yearly', 'priority' => '0.3'],
                ['loc' => url('privacidade'),   'changefreq' => 'yearly', 'priority' => '0.3'],
            ];

            $trees = [];
            try {
                $trees = (new Tree())->forSitemap(5000);
            } catch (\Throwable) {
                $trees = [];
            }

            return self::buildSitemapXml($staticRoutes, $trees);
        });

        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=600');
        echo $xml;
        exit;
    }

    /**
     * Gera robots.txt apontando para o sitemap dinâmico
     */
    public function robots(Request $request): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /api/\n";
        echo "Disallow: /painel\n";
        echo "Disallow: /perfil\n\n";
        echo 'Sitemap: ' . url('sitemap.xml') . "\n";
        exit;
    }

    /**
     * Função pura testável para montar o XML escapado corretamente
     */
    public static function buildSitemapXml(array $staticRoutes, array $trees): string
    {
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($staticRoutes as $r) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>' . $esc((string) $r['loc']) . '</loc>';
            $lines[] = '    <changefreq>' . $esc((string) ($r['changefreq'] ?? 'weekly')) . '</changefreq>';
            $lines[] = '    <priority>' . $esc((string) ($r['priority'] ?? '0.5')) . '</priority>';
            $lines[] = '  </url>';
        }

        foreach ($trees as $t) {
            $id = (int) ($t['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $lastModRaw = (string) ($t['last_mod'] ?? '');
            $lastMod = $lastModRaw !== '' ? date('Y-m-d', strtotime($lastModRaw)) : date('Y-m-d');

            $lines[] = '  <url>';
            $lines[] = '    <loc>' . $esc(url('arvore/' . $id)) . '</loc>';
            $lines[] = '    <lastmod>' . $esc($lastMod) . '</lastmod>';
            $lines[] = '    <changefreq>monthly</changefreq>';
            $lines[] = '    <priority>0.7</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';
        return implode("\n", $lines);
    }
}
