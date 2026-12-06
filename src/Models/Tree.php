<?php
namespace GreenAir\Models;

use PDO;

/**
 * Model de Árvores — Consultas geoespaciais, catálogo paginado, estatísticas e remoção segura
 *
 * @package GreenAir\Models
 */
class Tree extends Model
{
    protected string $table = 'trees';
    protected array $fillable = [
        'user_id', 'species_id', 'status_id',
        'latitude', 'longitude', 'address',
        'size', 'age_approx', 'observations', 'photo',
    ];

    /**
     * Busca uma árvore pelo ID com dados completos de espécie, status e autor
     */
    public function findWithDetails(int $id): ?array
    {
        $sql = "SELECT t.*,
                    ts.name AS species_name, ts.scientific_name,
                    tst.name AS status_name, tst.description AS status_description,
                    u.name AS user_name, u.photo AS user_photo,
                    ul.name AS user_level_name
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                JOIN users u ON t.user_id = u.id
                JOIN user_levels ul ON u.level_id = ul.id
                WHERE t.id = :id
                LIMIT 1";

        return $this->fetchOne($sql, ['id' => $id]);
    }

    /**
     * Retorna árvores enriquecidas para o Mapa Interativo e Exportação de Dados Abertos
     * Suporta filtros por espécie, status, porte e busca textual (q)
     */
    public function forMap(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterQuery($filters);

        $sql = "SELECT t.id, t.user_id, t.species_id, t.status_id,
                    t.latitude, t.longitude, t.address, t.size,
                    t.age_approx, t.observations, t.photo, t.created_at,
                    ts.name AS species_name, ts.scientific_name,
                    tst.name AS status_name,
                    u.name AS user_name
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                JOIN users u ON t.user_id = u.id
                {$whereSql}
                ORDER BY t.created_at DESC";

        return $this->fetchAll($sql, $params);
    }

    /**
     * Retorna catálogo paginado e filtrável para a galeria pública (/arvores)
     */
    public function catalogPaginated(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));
        $offset = ($page - 1) * $perPage;

        [$whereSql, $params] = $this->buildFilterQuery($filters);

        // Ordenação controlada por allowlist
        $orderBy = match ($filters['sort'] ?? 'recent') {
            'oldest'  => 't.created_at ASC',
            'species' => 'ts.name ASC, t.created_at DESC',
            default   => 't.created_at DESC',
        };

        // Contagem total para paginação
        $countSql = "SELECT COUNT(*) AS total
                     FROM trees t
                     JOIN tree_species ts ON t.species_id = ts.id
                     JOIN tree_status tst ON t.status_id = tst.id
                     JOIN users u ON t.user_id = u.id
                     {$whereSql}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) ($countStmt->fetch()['total'] ?? 0);
        $totalPages = max(1, (int) ceil($total / $perPage));

        // Busca paginada
        $sql = "SELECT t.id, t.latitude, t.longitude, t.address, t.size, t.age_approx,
                    t.photo, t.created_at,
                    ts.name AS species_name, ts.scientific_name,
                    tst.name AS status_name,
                    u.name AS user_name
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                JOIN users u ON t.user_id = u.id
                {$whereSql}
                ORDER BY {$orderBy}
                LIMIT :lim OFFSET :off";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'meta' => [
                'page'       => $page,
                'perPage'    => $perPage,
                'total'      => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }

    /**
     * Retorna árvores completas para exportação aberta (CSV / GeoJSON)
     */
    public function forExport(array $filters = []): array
    {
        return $this->forMap($filters);
    }

    /**
     * Retorna distribuição de árvores por espécie
     */
    public function countBySpecies(): array
    {
        $sql = "SELECT ts.name AS species_name, ts.scientific_name, COUNT(*) AS total
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                GROUP BY ts.id, ts.name, ts.scientific_name
                ORDER BY total DESC";

        return $this->fetchAll($sql);
    }

    /**
     * Retorna distribuição de árvores por status de preservação
     */
    public function countByStatus(): array
    {
        $sql = "SELECT tst.name AS status_name, COUNT(*) AS total
                FROM trees t
                JOIN tree_status tst ON t.status_id = tst.id
                GROUP BY tst.id, tst.name
                ORDER BY total DESC";

        return $this->fetchAll($sql);
    }

    /**
     * Retorna distribuição de árvores por porte
     */
    public function countBySize(): array
    {
        $sql = "SELECT COALESCE(NULLIF(TRIM(size), ''), 'Não informado') AS size_label, COUNT(*) AS total
                FROM trees
                GROUP BY size_label
                ORDER BY total DESC";

        return $this->fetchAll($sql);
    }

    /**
     * Retorna cadastros agrupados por mês (últimos 12 meses)
     */
    public function countByMonth(): array
    {
        $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
                FROM trees
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY month
                ORDER BY month ASC";

        return $this->fetchAll($sql);
    }

    /**
     * Retorna as últimas árvores cadastradas com dados básicos enriquecidos
     */
    public function latest(int $limit = 6): array
    {
        $sql = "SELECT t.id, t.photo, t.created_at, t.address, t.size, t.latitude, t.longitude,
                    ts.name AS species_name, ts.scientific_name,
                    tst.name AS status_name,
                    u.name AS user_name
                FROM trees t
                JOIN tree_species ts ON t.species_id = ts.id
                JOIN tree_status tst ON t.status_id = tst.id
                JOIN users u ON t.user_id = u.id
                ORDER BY t.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Conta o número de espécies distintas efetivamente catalogadas
     */
    public function countDistinctSpecies(): int
    {
        $result = $this->fetchOne("SELECT COUNT(DISTINCT species_id) AS total FROM trees");
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Remove uma árvore e todos os registros dependentes de forma limpa
     */
    public function deleteWithRelations(int $id): ?string
    {
        $tree = $this->findById($id);
        if (!$tree) {
            return null;
        }

        $this->execute("DELETE FROM contributions_log WHERE tree_id = :id", ['id' => $id]);
        $this->execute("DELETE FROM tree_suggestions WHERE tree_id = :id", ['id' => $id]);
        $this->execute("DELETE FROM trees WHERE id = :id", ['id' => $id]);

        return $tree['photo'] ?? null;
    }

    /**
     * Constrói cláusula WHERE e parâmetros preparados para filtros de busca
     *
     * @return array{0: string, 1: array}
     */
    private function buildFilterQuery(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['species_id'])) {
            $conditions[] = 't.species_id = :species_id';
            $params['species_id'] = (int) $filters['species_id'];
        }

        if (!empty($filters['status_id'])) {
            $conditions[] = 't.status_id = :status_id';
            $params['status_id'] = (int) $filters['status_id'];
        }

        if (!empty($filters['size'])) {
            $conditions[] = 't.size = :size';
            $params['size'] = trim((string) $filters['size']);
        }

        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $conditions[] = '(ts.name LIKE :q1 OR ts.scientific_name LIKE :q2 OR t.address LIKE :q3 OR t.observations LIKE :q4)';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
        }

        // Filtro espacial por Viewport Bounding Box (utiliza idx_trees_lat_lng)
        if (!empty($filters['bounds']) && is_array($filters['bounds'])) {
            $b = $filters['bounds'];
            $conditions[] = '(t.latitude BETWEEN :b_south AND :b_north AND t.longitude BETWEEN :b_west AND :b_east)';
            $params['b_south'] = (float) $b['south'];
            $params['b_north'] = (float) $b['north'];
            $params['b_west']  = (float) $b['west'];
            $params['b_east']  = (float) $b['east'];
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$whereSql, $params];
    }
}
