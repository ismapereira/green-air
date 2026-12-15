<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\TreeSpecies;
use GreenAir\Services\BotanicalGuideService;

/**
 * SpeciesController — Enciclopédia / Guia Interativo de Espécies (/especies e /especie/{id})
 * Exibe fichas botânicas curadas, indicadores reais de arborização e galeria de espécimes por espécie
 *
 * @package GreenAir\Controllers
 */
class SpeciesController extends Controller
{
    /**
     * Guia pesquisável e filtrável de todas as espécies catalogadas (/especies)
     */
    public function index(Request $request): void
    {
        $search = trim((string) $request->query('q', ''));
        $originFilter = trim((string) $request->query('origem', 'todas'));

        $rawList = (new TreeSpecies())->catalogWithStats($search);

        $enriched = [];
        $totalCatalogedTrees = 0;
        $nativeCount = 0;

        foreach ($rawList as $row) {
            // Oculta a categoria genérica "Não identificada" da vitrine enciclopédica (exceto se pesquisada)
            $lowerName = mb_strtolower((string) $row['name']);
            if ($search === '' && (str_contains($lowerName, 'não identificada') || str_contains($lowerName, 'nao identificada'))) {
                continue;
            }

            $guide = BotanicalGuideService::profileFor((string) $row['name'], $row['scientific_name'] ?? null);
            $total = (int) ($row['total_trees'] ?? 0);
            $healthy = (int) ($row['healthy_trees'] ?? 0);
            $totalCatalogedTrees += $total;

            if ($guide['origin_slug'] === 'nativa') {
                $nativeCount++;
            }

            if ($originFilter === 'nativa' && $guide['origin_slug'] !== 'nativa') {
                continue;
            }
            if ($originFilter === 'exotica' && $guide['origin_slug'] !== 'exotica') {
                continue;
            }

            $enriched[] = [
                'id'              => (int) $row['id'],
                'name'            => (string) $row['name'],
                'scientific_name' => $row['scientific_name'] ?: null,
                'total_trees'     => $total,
                'healthy_trees'   => $healthy,
                'health_rate'     => $total > 0 ? round(($healthy / $total) * 100, 1) : 0.0,
                'thumb_url'       => !empty($row['sample_photo']) ? tree_thumb_url((string) $row['sample_photo']) : tree_placeholder_svg_uri(),
                'has_photo'       => !empty($row['sample_photo']),
                'guide'           => $guide,
            ];
        }

        $this->view('species.index', [
            'pageTitle'           => 'Guia Botânico de Espécies — Green Air',
            'metaDescription'     => 'Enciclopédia colaborativa das árvores urbanas catalogadas no Green Air: origem nativa/exótica, floração, porte, calçadas e exemplares no mapa.',
            'canonicalUrl'        => url('especies'),
            'speciesList'         => $enriched,
            'search'              => $search,
            'originFilter'        => $originFilter,
            'totalSpecies'        => count($enriched),
            'nativeCount'         => $nativeCount,
            'totalCatalogedTrees' => $totalCatalogedTrees,
        ]);
    }

    /**
     * Ficha enciclopédica individual de uma espécie (/especie/{id})
     */
    public function show(Request $request, string $id): void
    {
        $speciesId = (int) $id;
        $details = (new TreeSpecies())->findWithDetails($speciesId, 24);

        if (!$details) {
            http_response_code(404);
            $this->view('errors.404', [
                'pageTitle' => 'Espécie não encontrada — Green Air',
            ]);
            return;
        }

        $sp = $details['species'];
        $guide = BotanicalGuideService::profileFor((string) $sp['name'], $sp['scientific_name'] ?? null);
        $heroUrl = !empty($details['sample_photo'])
            ? tree_photo_url((string) $details['sample_photo'])
            : tree_placeholder_svg_uri();

        $sciPart = !empty($sp['scientific_name']) ? " ({$sp['scientific_name']})" : '';
        $metaDescription = "{$sp['name']}{$sciPart} — {$guide['origin']}. {$details['stats']['total']} exemplar(es) mapeado(s) no atlas urbano Green Air.";

        $this->view('species.show', [
            'pageTitle'       => $sp['name'] . ' — Guia de Espécies Green Air',
            'metaDescription' => $metaDescription,
            'ogImage'         => !empty($details['sample_photo']) ? $heroUrl : null,
            'canonicalUrl'    => url('especie/' . $sp['id']),
            'species'         => $sp,
            'guide'           => $guide,
            'heroUrl'         => $heroUrl,
            'hasPhoto'        => !empty($details['sample_photo']),
            'stats'           => $details['stats'],
            'trees'           => $details['trees'],
        ]);
    }
}
