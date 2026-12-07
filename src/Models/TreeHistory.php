<?php
namespace GreenAir\Models;

use PDO;

/**
 * TreeHistory — Histórico fitossanitário e linha do tempo de fotografias da árvore
 * Tabela aditiva `tree_history` com degradação graciosa caso a migration ainda não tenha rodado
 *
 * @package GreenAir\Models
 */
class TreeHistory extends Model
{
    protected string $table = 'tree_history';
    protected array $fillable = [
        'tree_id', 'user_id', 'event_type',
        'previous_status_id', 'new_status_id', 'notes', 'photo',
    ];

    private static ?bool $tableAvailable = null;

    /**
     * Verifica se a tabela tree_history existe no banco atual
     */
    public function isAvailable(): bool
    {
        if (self::$tableAvailable !== null) {
            return self::$tableAvailable;
        }
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'tree_history'");
            self::$tableAvailable = (bool) $stmt->fetchColumn();
        } catch (\Throwable) {
            self::$tableAvailable = false;
        }
        return self::$tableAvailable;
    }

    /**
     * Registra um marco na linha do tempo fitossanitária da árvore
     */
    public function record(
        int $treeId,
        ?int $userId,
        string $eventType,
        ?int $previousStatusId = null,
        ?int $newStatusId = null,
        ?string $notes = null,
        ?string $photo = null
    ): bool {
        if (!$this->isAvailable()) {
            return false;
        }

        try {
            return $this->execute(
                "INSERT INTO tree_history (tree_id, user_id, event_type, previous_status_id, new_status_id, notes, photo)
                 VALUES (:tree_id, :user_id, :event_type, :prev_status, :new_status, :notes, :photo)",
                [
                    'tree_id'     => $treeId,
                    'user_id'     => $userId,
                    'event_type'  => mb_substr($eventType, 0, 40),
                    'prev_status' => $previousStatusId,
                    'new_status'  => $newStatusId,
                    'notes'       => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                    'photo'       => $photo,
                ]
            );
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Lista a linha do tempo completa de uma árvore (mais recentes primeiro)
     */
    public function getForTree(int $treeId, int $limit = 30): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $sql = "SELECT h.id, h.tree_id, h.event_type, h.notes, h.photo, h.created_at,
                       u.name AS user_name,
                       ps.name AS previous_status_name,
                       ns.name AS new_status_name
                FROM tree_history h
                LEFT JOIN users u ON h.user_id = u.id
                LEFT JOIN tree_status ps ON h.previous_status_id = ps.id
                LEFT JOIN tree_status ns ON h.new_status_id = ns.id
                WHERE h.tree_id = :tree_id
                ORDER BY h.created_at DESC, h.id DESC
                LIMIT :lim";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('tree_id', $treeId, PDO::PARAM_INT);
        $stmt->bindValue('lim', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
