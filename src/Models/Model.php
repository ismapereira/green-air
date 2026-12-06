<?php
namespace GreenAir\Models;

use Database;
use PDO;

/**
 * Model base — Repository genérico com proteção rigorosa contra SQL Injection
 * Todos os identificadores (tabela, colunas, ordenação) passam por validação estrita
 *
 * @package GreenAir\Models
 */
abstract class Model
{
    protected PDO $db;

    /** @var string Nome da tabela no banco */
    protected string $table = '';

    /** @var array Campos permitidos para inserção/atualização */
    protected array $fillable = [];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Valida nomes de coluna/tabela para prevenir SQL Injection em identificadores dinâmicos
     */
    protected function sanitizeIdentifier(string $identifier): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException("Identificador SQL inválido: {$identifier}");
        }
        return $identifier;
    }

    /**
     * Busca um registro pelo ID
     */
    public function findById(int $id): ?array
    {
        $table = $this->sanitizeIdentifier($this->table);
        $sql = "SELECT * FROM {$table} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retorna registros com filtros, ordenação e paginação seguros
     */
    public function findAll(
        array $filters = [],
        string $orderBy = 'id',
        string $direction = 'DESC',
        int $limit = 50,
        int $offset = 0
    ): array {
        $table = $this->sanitizeIdentifier($this->table);
        $orderColumn = $this->sanitizeIdentifier($orderBy);
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $sql = "SELECT * FROM {$table}";
        $params = [];

        if (!empty($filters)) {
            $conditions = [];
            foreach ($filters as $field => $value) {
                $col = $this->sanitizeIdentifier((string) $field);
                $conditions[] = "{$col} = :f_{$col}";
                $params["f_{$col}"] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY {$orderColumn} {$direction} LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Conta registros com filtros opcionais seguros
     */
    public function count(array $filters = []): int
    {
        $table = $this->sanitizeIdentifier($this->table);
        $sql = "SELECT COUNT(*) AS total FROM {$table}";
        $params = [];

        if (!empty($filters)) {
            $conditions = [];
            foreach ($filters as $field => $value) {
                $col = $this->sanitizeIdentifier((string) $field);
                $conditions[] = "{$col} = :f_{$col}";
                $params["f_{$col}"] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) ($stmt->fetch()['total'] ?? 0);
    }

    /**
     * Paginação com metadados padronizados
     */
    public function paginate(
        int $page = 1,
        int $perPage = 20,
        array $filters = [],
        string $orderBy = 'id'
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        $total = $this->count($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $data = $this->findAll($filters, $orderBy, 'DESC', $perPage, $offset);

        return [
            'data' => $data,
            'meta' => [
                'page'       => $page,
                'perPage'    => $perPage,
                'total'      => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }

    /**
     * Executa uma query preparada e retorna um único registro
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Executa uma query preparada e retorna todos os registros
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Executa uma query preparada de escrita (INSERT, UPDATE, DELETE)
     */
    protected function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}
