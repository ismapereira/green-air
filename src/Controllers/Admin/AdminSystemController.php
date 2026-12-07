<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Services\AuditService;
use GreenAir\Services\MigrationService;
use GreenAir\Services\SystemDiagnosticsService;

/**
 * AdminSystemController — Diagnóstico de ambiente, migrations sem SSH, cache e backfill WebP (/admin/sistema)
 * Ideal para operação e manutenção na InfinityFree sem acesso terminal
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminSystemController extends Controller
{
    public function index(Request $request): void
    {
        $diag = (new SystemDiagnosticsService())->collect();

        $this->view('admin.system.index', [
            'pageTitle' => 'Diagnóstico & Sistema — Admin Green Air',
            'diag'      => $diag,
        ], 'admin');
    }

    /**
     * Executa todas as migrations aditivas pendentes de forma idempotente
     */
    public function runMigrations(Request $request): void
    {
        $this->validateCsrf();

        try {
            $results = (new MigrationService())->runAll();
            AuditService::log('system.migrate', 'system', null, $results);
            $_SESSION['flash_success'] = 'Migrations aditivas verificadas e aplicadas com sucesso!';
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = 'Falha ao executar migrations: ' . $e->getMessage();
        }

        $this->redirect('admin/sistema');
    }

    /**
     * Limpa caches de estatísticas, clima e sitemap (preservando rate limits)
     */
    public function clearCache(Request $request): void
    {
        $this->validateCsrf();
        $removed = (new SystemDiagnosticsService())->clearCaches();
        AuditService::log('system.cache_clear', 'system', null, ['removed_files' => $removed]);

        $_SESSION['flash_success'] = "Cache limpo com sucesso ({$removed} arquivo(s) removidos).";
        $this->redirect('admin/sistema');
    }

    /**
     * Gera thumbnails WebP (400px) em lote para fotos legadas em uploads/trees/
     */
    public function generateThumbs(Request $request): void
    {
        $this->validateCsrf();
        $res = (new SystemDiagnosticsService())->generateMissingThumbnails(40);
        AuditService::log('system.thumbs_backfill', 'system', null, $res);

        if ($res['generated'] > 0) {
            $msg = "{$res['generated']} thumbnail(s) WebP gerado(s) com sucesso.";
            if ($res['remaining'] > 0) {
                $msg .= " Ainda restam {$res['remaining']} foto(s) — clique novamente para continuar o lote.";
            }
            $_SESSION['flash_success'] = $msg;
        } elseif ($res['failed'] > 0) {
            $_SESSION['flash_error'] = "Não foi possível gerar {$res['failed']} thumbnail(s). Verifique permissões de uploads/trees/thumbs/.";
        } else {
            $_SESSION['flash_success'] = 'Todas as fotografias já possuem thumbnail otimizado!';
        }

        $this->redirect('admin/sistema');
    }
}
