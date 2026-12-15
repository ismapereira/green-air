<?php
namespace GreenAir\Models;

use PDO;

/**
 * Model de Notificações
 * Gerencia notificações in-app para usuários
 * 
 * @package GreenAir\Models
 */
class Notification extends Model
{
    protected string $table = 'notifications';

    /**
     * Retorna notificações de um usuário com paginação
     */
    public function getUserNotifications(int $userId, int $limit = 30, int $offset = 0): array
    {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :uid 
                ORDER BY created_at DESC 
                LIMIT :lim OFFSET :off";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Conta notificações não lidas
     */
    public function countUnread(int $userId): int
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM notifications WHERE user_id = :uid AND is_read = 0",
            ['uid' => $userId]
        );
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Marca uma notificação como lida (verificando ownership)
     */
    public function markAsRead(int $id, int $userId): bool
    {
        return $this->execute(
            "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid",
            ['id' => $id, 'uid' => $userId]
        );
    }

    /**
     * Marca todas as notificações do usuário como lidas
     */
    public function markAllRead(int $userId): bool
    {
        return $this->execute(
            "UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0",
            ['uid' => $userId]
        );
    }

    /**
     * Marca como lidas todas as notificações não lidas de um determinado tipo (para leitura de grupos em 1 clique)
     */
    public function markTypeAsRead(int $userId, string $type): bool
    {
        $cleanType = trim((string) preg_replace('/[^a-zA-Z0-9_-]/', '', $type));
        if ($cleanType === '') {
            return false;
        }

        return $this->execute(
            "UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND type = :type AND is_read = 0",
            ['uid' => $userId, 'type' => mb_substr($cleanType, 0, 50)]
        );
    }

    /**
     * Cria uma nova notificação
     * 
     * @param int $userId Destinatário
     * @param string $type Tipo (badge, suggestion, system, etc.)
     * @param string $title Título curto
     * @param string $message Mensagem completa
     * @param string|null $link Link para ação
     * @return bool Sucesso
     */
    public function create(int $userId, string $type, string $title, string $message, ?string $link = null): bool
    {
        return $this->execute(
            "INSERT INTO notifications (user_id, type, title, message, link) 
             VALUES (:uid, :type, :title, :message, :link)",
            [
                'uid'     => $userId,
                'type'    => $type,
                'title'   => $title,
                'message' => $message,
                'link'    => $link,
            ]
        );
    }

    /**
     * Envia notificação interna para todos os administradores e moderadores ativos
     * (opcionalmente excluindo o autor da ação para evitar auto-notificação)
     */
    public function notifyAdmins(
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        ?int $excludeUserId = null
    ): int {
        try {
            $sql = "SELECT id FROM users WHERE role IN ('admin', 'moderator')";
            $params = [];
            if ($excludeUserId !== null && $excludeUserId > 0) {
                $sql .= " AND id <> :exclude_id";
                $params['exclude_id'] = $excludeUserId;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $adminIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $sent = 0;
            foreach ($adminIds as $aid) {
                if ($this->create((int) $aid, $type, $title, $message, $link)) {
                    $sent++;
                }
            }
            return $sent;
        } catch (\Throwable) {
            return 0;
        }
    }
}
