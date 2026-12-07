<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Services\AuditService;

/**
 * AdminAuditController — Visualização da Trilha de Auditoria (/admin/auditoria)
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminAuditController extends Controller
{
    public function index(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $entity = trim((string) $request->query('entity', ''));
        $q = trim((string) $request->query('q', ''));

        $audit = new AuditService();
        $result = $audit->listPaginated($page, 30, $entity, $q);

        $this->view('admin.audit.index', [
            'pageTitle'  => 'Trilha de Auditoria — Admin Green Air',
            'available'  => $result['available'],
            'logs'       => $result['data'],
            'total'      => $result['total'],
            'page'       => $result['page'],
            'totalPages' => $result['totalPages'],
            'entity'     => $entity,
            'q'          => $q,
        ], 'admin');
    }
}
