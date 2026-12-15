<?php
namespace GreenAir\Models;

use PDO;

/**
 * Model de Espécies de Árvores
 * Fornece listagem simples para selects e consultas enriquecidas para a Enciclopédia Botânica (/especies)
 *
 * @package GreenAir\Models
 */
class TreeSpecies extends Model
{
    protected string $table = 'tree_species';
    protected array $fillable = ['name', 'scientific_name'];

    /**
     * Retorna todas as espécies ordenadas por nome
     */
    public function allSorted(): array
    {
        return $this->fetchAll(
            "SELECT * FROM {$this->table} ORDER BY name ASC"
        );
    }

    /**
     * Lista espécies com contagem real de espécimes ativos, taxa de saúde e foto representativa
     * Compatível com MySQL ONLY_FULL_GROUP_BY e soft-delete opcional
     */
    public function catalogWithStats(string $search = ''): array
    {
        $treeModel = new Tree();
        $activeT  = $treeModel->activeClause('t');
        $activeT2 = $treeModel->activeClause('t2');

        $where = [];
        $params = [];
        if (trim($search) !== '') {
            $where[] = "(sp.name LIKE :q1 OR sp.scientific_name LIKE :q2)";
            $like = '%' . trim($search) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT sp.id, sp.name, sp.scientific_name,
                       COUNT(t.id) AS total_trees,
                       SUM(CASE WHEN LOWER(COALESCE(st.name, '')) LIKE '%saud%' THEN 1 ELSE 0 END) AS healthy_trees,
                       (
                           SELECT t2.photo
                           FROM trees t2
                           WHERE t2.species_id = sp.id
                             AND {$activeT2}
                             AND t2.photo IS NOT NULL
                             AND t2.photo <> ''
                             AND t2.photo <> 'imported-placeholder'
                           ORDER BY t2.created_at DESC
                           LIMIT 1
                       ) AS sample_photo
                FROM tree_species sp
                LEFT JOIN trees t ON t.species_id = sp.id AND {$activeT}
                LEFT JOIN tree_status st ON t.status_id = st.id
                {$whereSql}
                GROUP BY sp.id, sp.name, sp.scientific_name
                ORDER BY total_trees DESC, sp.name ASC";

        return $this->fetchAll($sql, $params);
    }

    /**
     * Retorna detalhes completos de uma espécie + estatísticas agregadas e espécimes catalogados
     */
    public function findWithDetails(int $speciesId, int $treeLimit = 24): ?array
    {
        $species = $this->findById($speciesId);
        if (!$species) {
            return null;
        }

        $treeModel = new Tree();
        $activeT = $treeModel->activeClause('t');

        $stmt = $this->db->prepare(
            "SELECT t.*, st.name AS status_name, u.name AS user_name
             FROM trees t
             JOIN tree_status st ON t.status_id = st.id
             JOIN users u ON t.user_id = u.id
             WHERE t.species_id = :sid AND {$activeT}
             ORDER BY t.created_at DESC
             LIMIT :lim"
        );
        $stmt->bindValue('sid', $speciesId, PDO::PARAM_INT);
        $stmt->bindValue('lim', max(1, min(60, $treeLimit)), PDO::PARAM_INT);
        $stmt->execute();
        $trees = $stmt->fetchAll();

        $statStmt = $this->db->prepare(
            "SELECT
                COUNT(t.id) AS total_trees,
                SUM(CASE WHEN LOWER(st.name) LIKE '%saud%' THEN 1 ELSE 0 END) AS healthy_trees,
                SUM(CASE WHEN LOWER(COALESCE(t.size, '')) LIKE '%grande%' THEN 1 ELSE 0 END) AS size_large,
                SUM(CASE WHEN LOWER(COALESCE(t.size, '')) LIKE '%méd%' OR LOWER(COALESCE(t.size, '')) LIKE '%med%' THEN 1 ELSE 0 END) AS size_medium,
                SUM(CASE WHEN LOWER(COALESCE(t.size, '')) LIKE '%peq%' THEN 1 ELSE 0 END) AS size_small
             FROM trees t
             JOIN tree_status st ON t.status_id = st.id
             WHERE t.species_id = :sid AND {$activeT}"
        );
        $statStmt->execute(['sid' => $speciesId]);
        $agg = $statStmt->fetch() ?: [];

        $total = (int) ($agg['total_trees'] ?? 0);
        $healthy = (int) ($agg['healthy_trees'] ?? 0);
        $large = (int) ($agg['size_large'] ?? 0);
        $medium = (int) ($agg['size_medium'] ?? 0);
        $small = (int) ($agg['size_small'] ?? 0);
        $other = max(0, $total - $large - $medium - $small);

        $co2PerYear = ($large * 38) + ($medium * 22) + ($small * 10) + ($other * 18);
        $shadeM2    = ($large * 45) + ($medium * 24) + ($small * 9) + ($other * 18);

        $samplePhoto = null;
        foreach ($trees as $tr) {
            if (!empty($tr['photo']) && $tr['photo'] !== 'imported-placeholder') {
                $samplePhoto = (string) $tr['photo'];
                break;
            }
        }

        return [
            'species'      => $species,
            'trees'        => $trees,
            'sample_photo' => $samplePhoto,
            'stats'        => [
                'total'       => $total,
                'healthy'     => $healthy,
                'health_rate' => $total > 0 ? round(($healthy / $total) * 100, 1) : 0.0,
                'co2_kg_year' => $co2PerYear,
                'shade_m2'    => $shadeM2,
                'sizes'       => [
                    'Grande'        => $large,
                    'Médio'         => $medium,
                    'Pequeno'       => $small,
                    'Não informado' => $other,
                ],
            ],
        ];
    }
}
