<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Core\Response;
use GreenAir\Models\Notification;
use GreenAir\Models\Tree;
use GreenAir\Models\TreeFollower;
use GreenAir\Models\TreeHistory;
use GreenAir\Services\AuditService;
use GreenAir\Services\ExportService;
use GreenAir\Services\StatsService;
use Database;
use PDO;

/**
 * AdminAlertsController — Central Operacional de Alertas & Manejo Fitossanitário (/admin/alertas)
 * Consolida árvores em Risco de Queda, Doentes e Necessitando Poda com registro de protocolo técnico,
 * histórico fitossanitário, notificação de guardiões e exportação CSV para gestão pública.
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminAlertsController extends Controller
{
    /**
     * Lista fila prioritária de manejo urbano com filtros por urgência e busca textual
     */
    public function index(Request $request): void
    {
        $priority = trim((string) $request->query('priority', 'all'));
        $search   = trim((string) $request->query('q', ''));

        $allAlerts = $this->fetchPriorityQueue($search);

        $counts = ['all' => 0, 'risk' => 0, 'sick' => 0, 'pruning' => 0];
        $filtered = [];

        foreach ($allAlerts as $row) {
            $meta = tree_status_meta((string) $row['status_name']);
            $slug = $meta['slug'];
            $counts['all']++;
            if (isset($counts[$slug])) {
                $counts[$slug]++;
            }

            if ($priority !== 'all' && $slug !== $priority) {
                continue;
            }
            $row['status_meta'] = $meta;
            $filtered[] = $row;
        }

        // Busca o último registro técnico no tree_history em 1 única consulta (evita N+1)
        $latestActions = $this->fetchLatestHistoryMap(array_column($filtered, 'id'));
        foreach ($filtered as &$item) {
            $item['last_action'] = $latestActions[(int) $item['id']] ?? null;
        }
        unset($item);

        $this->view('admin.alerts.index', [
            'pageTitle' => 'Central de Alertas Fitossanitários — Admin Green Air',
            'alerts'    => $filtered,
            'counts'    => $counts,
            'priority'  => $priority,
            'search'    => $search,
        ], 'admin');
    }

    /**
     * Registra ação operacional / protocolo técnico para uma árvore da fila de alertas
     * POST /admin/alertas/{id}/acao
     */
    public function registerAction(Request $request, string $id): void
    {
        $this->validateCsrf();
        $admin = $this->auth();
        $treeId = (int) $id;
        $db = Database::getConnection();

        $treeModel = new Tree();
        $tree = $treeModel->findWithDetails($treeId);
        if (!$tree) {
            $_SESSION['flash_error'] = 'Árvore não encontrada na fila de alertas.';
            $this->redirect('admin/alertas');
            return;
        }

        $actionType   = trim((string) $request->input('action_type', 'vistoria_agendada'));
        $protocolCode = trim((string) preg_replace('/[^\p{L}\p{N}\/\-_.# ]/u', '', (string) $request->input('protocol_code', '')));
        $protocolCode = mb_substr($protocolCode, 0, 50);
        $notes        = mb_substr(trim((string) $request->input('notes', '')), 0, 800);

        $actionLabels = [
            'vistoria_agendada'         => 'Vistoria técnica agendada',
            'poda_realizada'            => 'Poda preventiva/corretiva executada',
            'tratamento_fitossanitario' => 'Tratamento fitossanitário aplicado',
            'marcar_saudavel'           => 'Espécime recuperado — marcado como Saudável',
            'nota_tecnica'              => 'Registro operacional da equipe',
        ];
        if (!isset($actionLabels[$actionType])) {
            $_SESSION['flash_error'] = 'Tipo de ação operacional inválido.';
            $this->redirect('admin/alertas');
            return;
        }

        $headline = $actionLabels[$actionType];
        $parts = [$headline];
        if ($protocolCode !== '') {
            $parts[] = "Protocolo: {$protocolCode}";
        }
        if ($notes !== '') {
            $parts[] = $notes;
        }
        $fullNote = implode(' · ', $parts);

        $previousStatusId = (int) $tree['status_id'];
        $newStatusId = null;
        $eventType = 'updated';
        $resolvedToHealthy = in_array($actionType, ['marcar_saudavel', 'poda_realizada'], true)
            && ($actionType === 'marcar_saudavel' || $request->input('mark_healthy') === '1');

        if ($resolvedToHealthy) {
            $healthyId = (int) $db->query(
                "SELECT id FROM tree_status WHERE LOWER(name) LIKE '%saud%' ORDER BY id ASC LIMIT 1"
            )->fetchColumn();

            if ($healthyId > 0 && $healthyId !== $previousStatusId) {
                $db->prepare("UPDATE trees SET status_id = :sid WHERE id = :tid")
                    ->execute(['sid' => $healthyId, 'tid' => $treeId]);
                $newStatusId = $healthyId;
                $eventType = 'status_change';
            }
        }

        // Grava no prontuário fitossanitário (tree_history)
        (new TreeHistory())->record(
            $treeId,
            (int) $admin['id'],
            $eventType,
            $newStatusId !== null ? $previousStatusId : null,
            $newStatusId,
            $fullNote
        );

        // Notifica autor e guardiões que acompanham a árvore
        $code = specimen_code($treeId);
        $notifTitle = $newStatusId !== null
            ? "Árvore {$code} marcada como Saudável"
            : "Ação técnica registrada em {$code}";

        if (!empty($tree['user_id']) && (int) $tree['user_id'] !== (int) $admin['id']) {
            (new Notification())->create(
                (int) $tree['user_id'],
                'tree_update',
                $notifTitle,
                $fullNote,
                'arvore/' . $treeId
            );
        }
        (new TreeFollower())->notifyFollowers(
            $treeId,
            $notifTitle,
            $fullNote,
            (int) $admin['id']
        );

        AuditService::log($newStatusId !== null ? 'alert.resolve' : 'alert.action', 'tree', $treeId, [
            'action_type'   => $actionType,
            'protocol_code' => $protocolCode ?: null,
            'resolved'      => $newStatusId !== null,
        ]);

        if ($newStatusId !== null) {
            StatsService::invalidateCache();
        }

        $_SESSION['flash_success'] = $newStatusId !== null
            ? "Ação registrada e {$code} movida para Saudável com sucesso!"
            : "Registro operacional gravado no prontuário da árvore {$code}.";
        $this->redirect('admin/alertas');
    }

    /**
     * Exporta a fila atual de alertas em CSV UTF-8 seguro para secretarias/subprefeituras
     * GET /admin/alertas/exportar
     */
    public function exportCsv(Request $request): void
    {
        $priority = trim((string) $request->query('priority', 'all'));
        $search   = trim((string) $request->query('q', ''));
        $rows     = $this->fetchPriorityQueue($search);

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Codigo', 'Prioridade', 'Status', 'Especie', 'Nome Cientifico',
            'Porte', 'Endereco', 'Latitude', 'Longitude', 'Mapa Google', 'Data Registro',
        ], ';');

        foreach ($rows as $row) {
            $meta = tree_status_meta((string) $row['status_name']);
            if ($priority !== 'all' && $meta['slug'] !== $priority) {
                continue;
            }
            $prioLabel = match ($meta['slug']) {
                'risk'    => 'CRITICA',
                'sick'    => 'ALTA',
                'pruning' => 'MODERADA',
                default   => 'ATENCAO',
            };
            fputcsv($out, [
                ExportService::safeCsvCell(specimen_code((int) $row['id'])),
                $prioLabel,
                ExportService::safeCsvCell((string) $row['status_name']),
                ExportService::safeCsvCell((string) $row['species_name']),
                ExportService::safeCsvCell((string) ($row['scientific_name'] ?? '')),
                ExportService::safeCsvCell((string) ($row['size'] ?? '')),
                ExportService::safeCsvCell((string) ($row['address'] ?? '')),
                (string) $row['latitude'],
                (string) $row['longitude'],
                'https://www.google.com/maps?q=' . $row['latitude'] . ',' . $row['longitude'],
                date('d/m/Y', strtotime((string) $row['created_at'])),
            ], ';');
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        Response::download($csv, 'green-air-alertas-manejo-' . date('Y-m-d') . '.csv', 'text/csv; charset=utf-8');
    }

    /**
     * Consulta árvores ativas não saudáveis ordenadas por gravidade operacional
     */
    private function fetchPriorityQueue(string $search = ''): array
    {
        $db = Database::getConnection();
        $activeT = (new Tree())->activeClause('t');

        $where = [
            $activeT,
            "LOWER(st.name) NOT LIKE '%saud%'",
        ];
        $params = [];

        if ($search !== '') {
            $where[] = "(sp.name LIKE :q1 OR t.address LIKE :q2 OR CONCAT('#GA-', LPAD(t.id, 4, '0')) LIKE :q3)";
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $sql = "SELECT t.*, sp.name AS species_name, sp.scientific_name,
                       st.name AS status_name, u.name AS user_name
                FROM trees t
                JOIN tree_species sp ON t.species_id = sp.id
                JOIN tree_status st ON t.status_id = st.id
                JOIN users u ON t.user_id = u.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY
                    CASE
                        WHEN LOWER(st.name) LIKE '%risco%' OR LOWER(st.name) LIKE '%queda%' THEN 1
                        WHEN LOWER(st.name) LIKE '%doent%' THEN 2
                        WHEN LOWER(st.name) LIKE '%poda%' THEN 3
                        ELSE 4
                    END ASC,
                    t.updated_at DESC
                LIMIT 150";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Carrega a última nota do prontuário fitossanitário para um conjunto de árvores (zero N+1)
     *
     * @param array<int, int|string> $treeIds
     * @return array<int, array>
     */
    private function fetchLatestHistoryMap(array $treeIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $treeIds), static fn(int $v): bool => $v > 0)));
        if (empty($ids)) {
            return [];
        }

        $historyModel = new TreeHistory();
        if (!$historyModel->isAvailable()) {
            return [];
        }

        $db = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT h.tree_id, h.event_type, h.notes, h.created_at, u.name AS actor_name
                FROM tree_history h
                LEFT JOIN users u ON h.user_id = u.id
                INNER JOIN (
                    SELECT tree_id, MAX(id) AS max_id
                    FROM tree_history
                    WHERE tree_id IN ({$placeholders})
                    GROUP BY tree_id
                ) latest ON latest.max_id = h.id";

        $stmt = $db->prepare($sql);
        $stmt->execute($ids);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['tree_id']] = $row;
        }
        return $map;
    }
}
