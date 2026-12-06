<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeSpecies;
use GreenAir\Models\TreeStatus;

/**
 * CatalogController — Catálogo editorial pesquisável e paginado de árvores (/arvores)
 *
 * @package GreenAir\Controllers
 */
class CatalogController extends Controller
{
    /**
     * Galeria filtrável de espécimes catalogados
     */
    public function index(Request $request): void
    {
        $treeModel = new Tree();
        $page = max(1, (int) $request->query('page', 1));

        $filters = [
            'q'          => trim((string) $request->query('q', '')),
            'species_id' => $request->query('species_id') ? (int) $request->query('species_id') : '',
            'status_id'  => $request->query('status_id') ? (int) $request->query('status_id') : '',
            'size'       => trim((string) $request->query('size', '')),
            'sort'       => trim((string) $request->query('sort', 'recent')),
        ];

        $result = $treeModel->catalogPaginated($filters, $page, 12);

        $this->view('catalog.index', [
            'pageTitle' => 'Catálogo Botânico — Green Air',
            'trees'     => $result['data'],
            'meta'      => $result['meta'],
            'filters'   => $filters,
            'species'   => (new TreeSpecies())->allSorted(),
            'statuses'  => (new TreeStatus())->allSorted(),
        ]);
    }
}
