<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Core\Response;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeSpecies;
use GreenAir\Models\TreeStatus;
use GreenAir\Services\ExportService;

/**
 * MapController — Mapa Interativo Geoespacial, API de árvores e Exportação de Dados Abertos
 *
 * @package GreenAir\Controllers
 */
class MapController extends Controller
{
    /**
     * Página do Mapa Interativo — Renderiza a Ilha React MapExplorerIsland
     */
    public function index(Request $request): void
    {
        $speciesModel = new TreeSpecies();
        $statusModel = new TreeStatus();

        $this->view('map.index', [
            'pageTitle'    => 'Mapa Interativo — Green Air',
            'species'      => $speciesModel->allSorted(),
            'statuses'     => $statusModel->allSorted(),
            'hideFooter'   => true, // Mapa ocupa 100% da viewport sem empurrar rodapé
        ]);
    }

    /**
     * API JSON — Lista árvores enriquecidas para o Mapa Interativo
     * Suporta filtros: species_id, status_id, size, q
     */
    public function apiTrees(Request $request): void
    {
        $treeModel = new Tree();
        $filters = $this->extractMapFilters($request);
        $trees = $treeModel->forMap($filters);

        $formatted = array_map(static function (array $tree): array {
            $statusMeta = tree_status_meta((string) ($tree['status_name'] ?? ''));

            return [
                'id'              => (int) $tree['id'],
                'code'            => specimen_code((int) $tree['id']),
                'latitude'        => (float) $tree['latitude'],
                'longitude'       => (float) $tree['longitude'],
                'species_id'      => (int) $tree['species_id'],
                'species_name'    => $tree['species_name'],
                'scientific_name' => $tree['scientific_name'] ?: null,
                'status_id'       => (int) $tree['status_id'],
                'status_name'     => $tree['status_name'],
                'status_slug'     => $statusMeta['slug'],
                'status_color'    => $statusMeta['color'],
                'size'            => $tree['size'] ?: null,
                'age_approx'      => $tree['age_approx'] !== null ? (int) $tree['age_approx'] : null,
                'address'         => $tree['address'] ?: null,
                'observations'    => $tree['observations'] ?: null,
                'user_name'       => $tree['user_name'],
                'created_at'      => date('d/m/Y', strtotime((string) $tree['created_at'])),
                'photo_url'       => tree_photo_url((string) $tree['photo']),
                'thumb_url'       => tree_thumb_url((string) $tree['photo']),
                'detail_url'      => url('arvore/' . $tree['id']),
            ];
        }, $trees);

        $this->json([
            'success' => true,
            'data'    => $formatted,
            'total'   => count($formatted),
        ]);
    }

    /**
     * Exportação de Dados Abertos em CSV ou GeoJSON (RFC 7946)
     * GET /api/arvores/export?format=csv|geojson
     */
    public function export(Request $request): void
    {
        $format = strtolower((string) $request->query('format', 'geojson'));
        $filters = $this->extractMapFilters($request);

        $trees = (new Tree())->forMap($filters);
        $exporter = new ExportService();
        $stamp = date('Y-m-d');

        if ($format === 'csv') {
            Response::download(
                $exporter->toCsv($trees),
                "green-air-arvores-{$stamp}.csv",
                'text/csv; charset=utf-8'
            );
        }

        Response::download(
            $exporter->toGeoJson($trees),
            "green-air-arvores-{$stamp}.geojson",
            'application/geo+json; charset=utf-8'
        );
    }

    /**
     * Extrai e sanitiza filtros de busca compartilhados entre mapa e exportação
     */
    private function extractMapFilters(Request $request): array
    {
        $filters = [];

        $speciesId = $request->query('species_id');
        if ($speciesId !== null && $speciesId !== '' && is_numeric($speciesId)) {
            $filters['species_id'] = (int) $speciesId;
        }

        $statusId = $request->query('status_id');
        if ($statusId !== null && $statusId !== '' && is_numeric($statusId)) {
            $filters['status_id'] = (int) $statusId;
        }

        $size = trim((string) $request->query('size', ''));
        if (in_array($size, ['Pequeno', 'Médio', 'Grande'], true)) {
            $filters['size'] = $size;
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $filters['q'] = mb_substr($q, 0, 120);
        }

        // Filtro rápido para gestão municipal: árvores em risco, queda, poda ou doentes
        $riskOnly = (string) $request->query('risk_only', '');
        if ($riskOnly === '1' || strtolower($riskOnly) === 'true') {
            $filters['risk_only'] = true;
        }

        // Filtro de Viewport Bounding Box: bounds=south,west,north,east
        $boundsRaw = trim((string) $request->query('bounds', ''));
        if ($boundsRaw !== '') {
            $parts = explode(',', $boundsRaw);
            if (count($parts) === 4 && array_reduce($parts, static fn(bool $ok, string $v) => $ok && is_numeric($v), true)) {
                $south = (float) $parts[0];
                $west  = (float) $parts[1];
                $north = (float) $parts[2];
                $east  = (float) $parts[3];

                if (
                    $south >= -90.0 && $north <= 90.0 && $south <= $north &&
                    $west >= -180.0 && $east <= 180.0 && $west <= $east
                ) {
                    $filters['bounds'] = [
                        'south' => $south,
                        'west'  => $west,
                        'north' => $north,
                        'east'  => $east,
                    ];
                }
            }
        }

        return $filters;
    }
}
