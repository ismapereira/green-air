<?php
namespace GreenAir\Services;

use Database;
use PDO;

/**
 * AuditService — Trilha de auditoria operacional e administrativa (tabela audit_logs)
 * Registra ações críticas (exclusões, restaurações, mudanças de cargo e moderação)
 * Falha de forma silenciosa se a tabela ainda não foi migrada (zero interrupção)
 *
 * @package GreenAir\Services
 */
class AuditService
{
    private static ?bool $tableAvailable = null;

    /**
     * Registra um evento na trilha de auditoria
     *
     * @param string   $action     Ex.: 'tree.soft_delete', 'tree.restore', 'user.role_change'
     * @param string   $entityType Ex.: 'tree', 'user', 'suggestion', 'species', 'status'
     * @param int|null $entityId   ID do registro afetado
     * @param array    $details    Metadados estruturados serializados em JSON
     * @param int|null $userId     ID do ator (padrão: usuário da sessão atual)
     */
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $details = [],
        ?int $userId = null
    ): void {
        try {
            $db = Database::getConnection();
            if (!self::isAvailable($db)) {
                return;
            }

            $actorId = $userId ?? (!empty($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null);
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $ua = isset($_SERVER['HTTP_USER_AGENT'])
                ? mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 250)
                : null;

            $jsonDetails = !empty($details)
                ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;

            $stmt = $db->prepare(
                "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, user_agent)
                 VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip, :ua)"
            );
            $stmt->execute([
                'user_id'     => $actorId,
                'action'      => mb_substr($action, 0, 80),
                'entity_type' => mb_substr($entityType, 0, 50),
                'entity_id'   => $entityId,
                'details'     => $jsonDetails,
                'ip'          => $ip ? mb_substr($ip, 0, 45) : null,
                'ua'          => $ua,
            ]);
        } catch (\Throwable) {
            // Auditoria nunca deve derrubar a operação principal
        }
    }

    /**
     * Lista eventos de auditoria paginados para o Painel Administrativo (/admin/auditoria)
     */
    public function listPaginated(int $page = 1, int $perPage = 30, string $entityFilter = '', string $actionSearch = ''): array
    {
        $db = Database::getConnection();
        if (!self::isAvailable($db)) {
            return [
                'available'  => false,
                'data'       => [],
                'total'      => 0,
                'page'       => 1,
                'totalPages' => 1,
            ];
        }

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];

        $allowedEntities = ['tree', 'user', 'species', 'status', 'suggestion'];
        if ($entityFilter !== '' && in_array($entityFilter, $allowedEntities, true)) {
            $conditions[] = 'a.entity_type = :entity_type';
            $params['entity_type'] = $entityFilter;
        }

        if ($actionSearch !== '') {
            $conditions[] = '(a.action LIKE :q1 OR u.name LIKE :q2 OR a.details LIKE :q3)';
            $term = '%' . mb_substr($actionSearch, 0, 80) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));

        $sql = "SELECT a.*, u.name AS actor_name, u.email AS actor_email
                FROM audit_logs a
                LEFT JOIN users u ON a.user_id = u.id
                {$where}
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT :lim OFFSET :off";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'available'  => true,
            'data'       => $stmt->fetchAll(),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Verifica (com cache por requisição) se a tabela audit_logs já foi migrada
     */
    public static function isAvailable(?PDO $db = null): bool
    {
        if (self::$tableAvailable !== null) {
            return self::$tableAvailable;
        }
        try {
            $conn = $db ?? Database::getConnection();
            $stmt = $conn->query("SHOW TABLES LIKE 'audit_logs'");
            self::$tableAvailable = (bool) $stmt->fetchColumn();
        } catch (\Throwable) {
            self::$tableAvailable = false;
        }
        return self::$tableAvailable;
    }
}
