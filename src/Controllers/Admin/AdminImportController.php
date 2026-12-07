<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Core\Response;
use GreenAir\Models\TreeSpecies;
use GreenAir\Models\TreeStatus;
use GreenAir\Services\ImportService;

/**
 * AdminImportController — Importação em Lote de Inventários CSV e GeoJSON (/admin/importar)
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminImportController extends Controller
{
    public function index(Request $request): void
    {
        $this->view('admin.import.index', [
            'pageTitle' => 'Importação em Lote — Admin Green Air',
            'preview'   => null,
            'result'    => null,
        ], 'admin');
    }

    /**
     * Baixa arquivo modelo pronto em CSV ou GeoJSON
     */
    public function sample(Request $request): void
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        if ($format === 'geojson') {
            Response::download(
                ImportService::sampleGeoJson(),
                'modelo-importacao-green-air.geojson',
                'application/geo+json; charset=utf-8'
            );
        }

        Response::download(
            ImportService::sampleCsv(),
            'modelo-importacao-green-air.csv',
            'text/csv; charset=utf-8'
        );
    }

    /**
     * Processa upload CSV/GeoJSON em modo pré-visualização (dry-run) ou importação definitiva
     */
    public function process(Request $request): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $mode = (string) $request->input('mode', 'preview');
        $createMissingSpecies = (string) $request->input('create_missing_species', '0') === '1';

        $file = $request->file('dataset');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['flash_error'] = 'Selecione um arquivo CSV ou GeoJSON válido.';
            $this->redirect('admin/importar');
            return;
        }

        if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
            $_SESSION['flash_error'] = 'O arquivo excede o limite de 3 MB por lote.';
            $this->redirect('admin/importar');
            return;
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'geojson', 'json', 'txt'], true)) {
            $_SESSION['flash_error'] = 'Formato não suportado. Envie um arquivo .csv ou .geojson.';
            $this->redirect('admin/importar');
            return;
        }

        $raw = @file_get_contents($file['tmp_name']);
        if (!is_string($raw) || trim($raw) === '') {
            $_SESSION['flash_error'] = 'Arquivo vazio ou ilegível.';
            $this->redirect('admin/importar');
            return;
        }

        $speciesList = (new TreeSpecies())->allSorted();
        $statusList  = (new TreeStatus())->allSorted();
        $service     = new ImportService();
        $parsed      = $service->parseContent($raw, $ext, $speciesList, $statusList);

        $commitResult = null;
        if ($mode === 'commit' && !empty($parsed['valid'])) {
            $commitResult = $service->commitRows(
                $parsed['valid'],
                (int) ($admin['id'] ?? 1),
                $createMissingSpecies
            );
            $_SESSION['flash_success'] = "Importação concluída: {$commitResult['inserted']} árvore(s) adicionada(s) ao atlas!";
        }

        $this->view('admin.import.index', [
            'pageTitle'            => 'Importação em Lote — Admin Green Air',
            'preview'              => $parsed,
            'result'               => $commitResult,
            'fileName'             => basename((string) ($file['name'] ?? '')),
            'createMissingSpecies' => $createMissingSpecies,
        ], 'admin');
    }
}
