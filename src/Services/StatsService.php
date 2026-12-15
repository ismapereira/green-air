<?php
namespace GreenAir\Services;

use GreenAir\Models\Tree;
use Database;
use PDO;

/**
 * StatsService — Cálculos agregados, impacto ecológico e rankings com Cache em arquivo (TTL 5 min)
 * Invalidação automática via StatsService::invalidateCache() sempre que o inventário mudar
 *
 * @package GreenAir\Services
 */
class StatsService
{
    private const STATS_TTL = 300; // 5 minutos

    private Tree $treeModel;
    private CacheService $cache;

    public function __construct(?CacheService $cache = null)
    {
        $this->treeModel = new Tree();
        $this->cache = $cache ?? new CacheService();
    }

    /**
     * Limpa todo o cache de estatísticas após mutações em árvores, espécies ou status
     */
    public static function invalidateCache(): void
    {
        (new CacheService())->forgetByPrefix('stats_');
    }

    /**
     * Retorna resumo geral da plataforma (compatível com camelCase e snake_case)
     */
    public function getSummary(): array
    {
        return $this->cache->remember('stats_summary', self::STATS_TTL, function (): array {
            $db = Database::getConnection();

            $totalTrees = $this->treeModel->countActive();
            $totalSpecies = $this->treeModel->countDistinctSpecies();
            $active = $this->treeModel->activeClause('');
            $totalContributors = (int) $db->query("SELECT COUNT(DISTINCT user_id) FROM trees WHERE {$active}")->fetchColumn();

            return [
                'totalTrees'         => $totalTrees,
                'totalSpecies'       => $totalSpecies,
                'totalContributors'  => $totalContributors,
                'total_trees'        => $totalTrees,
                'total_species'      => $totalSpecies,
                'total_contributors' => $totalContributors,
            ];
        });
    }

    /**
     * Distribuição de árvores por espécie
     */
    public function getSpeciesDistribution(): array
    {
        return $this->cache->remember('stats_species', self::STATS_TTL, function (): array {
            $rows = $this->treeModel->countBySpecies();
            return [
                'labels' => array_column($rows, 'species_name'),
                'data'   => array_map('intval', array_column($rows, 'total')),
                'items'  => $rows,
            ];
        });
    }

    /**
     * Distribuição de árvores por status de preservação
     */
    public function getStatusDistribution(): array
    {
        return $this->cache->remember('stats_status', self::STATS_TTL, function (): array {
            $rows = $this->treeModel->countByStatus();
            return [
                'labels' => array_column($rows, 'status_name'),
                'data'   => array_map('intval', array_column($rows, 'total')),
                'items'  => $rows,
            ];
        });
    }

    /**
     * Distribuição de árvores por porte
     */
    public function getSizeDistribution(): array
    {
        return $this->cache->remember('stats_sizes', self::STATS_TTL, function (): array {
            $rows = $this->treeModel->countBySize();
            return [
                'labels' => array_column($rows, 'size_label'),
                'data'   => array_map('intval', array_column($rows, 'total')),
                'items'  => $rows,
            ];
        });
    }

    /**
     * Crescimento temporal (cadastros por mês nos últimos 12 meses)
     */
    public function getMonthlyGrowth(): array
    {
        return $this->cache->remember('stats_monthly', self::STATS_TTL, function (): array {
            $rows = $this->treeModel->countByMonth();

            $monthNames = [
                '01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Abr',
                '05' => 'Mai', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
                '09' => 'Set', '10' => 'Out', '11' => 'Nov', '12' => 'Dez',
            ];

            $labels = [];
            foreach ($rows as $row) {
                $parts = explode('-', $row['month']);
                $labels[] = ($monthNames[$parts[1]] ?? $parts[1]) . '/' . substr($parts[0], 2);
            }

            return [
                'labels' => $labels,
                'data'   => array_map('intval', array_column($rows, 'total')),
            ];
        });
    }

    /**
     * Estimativas de impacto ecológico baseadas no porte e saúde das árvores catalogadas
     */
    public function getEcologicalImpact(): array
    {
        return $this->cache->remember('stats_impact', self::STATS_TTL, function (): array {
            $sizes = $this->treeModel->countBySize();
            $statuses = $this->treeModel->countByStatus();

            $co2PerYearKg = 0;
            $canopyShadeM2 = 0;
            $totalTrees = 0;

            foreach ($sizes as $row) {
                $count = (int) $row['total'];
                $totalTrees += $count;
                $label = mb_strtolower($row['size_label']);

                if (str_contains($label, 'grande')) {
                    $co2PerYearKg += $count * 38;
                    $canopyShadeM2 += $count * 45;
                } elseif (str_contains($label, 'méd') || str_contains($label, 'med')) {
                    $co2PerYearKg += $count * 22;
                    $canopyShadeM2 += $count * 24;
                } elseif (str_contains($label, 'peq')) {
                    $co2PerYearKg += $count * 10;
                    $canopyShadeM2 += $count * 9;
                } else {
                    $co2PerYearKg += $count * 18;
                    $canopyShadeM2 += $count * 18;
                }
            }

            $healthyTrees = 0;
            $attentionTrees = 0;
            foreach ($statuses as $row) {
                $count = (int) $row['total'];
                $name = mb_strtolower($row['status_name']);
                if (str_contains($name, 'saud')) {
                    $healthyTrees += $count;
                } else {
                    $attentionTrees += $count;
                }
            }

            $healthRate = $totalTrees > 0 ? round(($healthyTrees / $totalTrees) * 100, 1) : 0.0;

            return [
                'co2PerYearKg'   => $co2PerYearKg,
                'canopyShadeM2'  => $canopyShadeM2,
                'healthRate'     => $healthRate,
                'healthyTrees'   => $healthyTrees,
                'attentionTrees' => $attentionTrees,
            ];
        });
    }

    /**
     * Top contribuidores (dados públicos seguros — nunca expõe e-mail)
     */
    public function getTopContributors(int $limit = 10): array
    {
        $safeLimit = max(1, $limit);
        return $this->cache->remember("stats_top_contributors_{$safeLimit}", self::STATS_TTL, function () use ($safeLimit): array {
            $db = Database::getConnection();
            $activeT = $this->treeModel->activeClause('t');
            $activeT2 = $this->treeModel->activeClause('t2');
            $stmt = $db->prepare(
                "SELECT u.id, u.name, u.photo, u.points, ul.name AS level_name, COUNT(t.id) AS total_trees
                 FROM users u
                 JOIN user_levels ul ON u.level_id = ul.id
                 LEFT JOIN trees t ON u.id = t.user_id AND {$activeT}
                 WHERE u.points > 0 OR EXISTS (SELECT 1 FROM trees t2 WHERE t2.user_id = u.id AND {$activeT2})
                 GROUP BY u.id, u.name, u.photo, u.points, ul.name
                 ORDER BY u.points DESC, total_trees DESC
                 LIMIT :limit"
            );
            $stmt->bindValue('limit', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        });
    }

    /**
     * Últimas árvores cadastradas
     */
    public function getLatestTrees(int $limit = 6): array
    {
        $safeLimit = max(1, $limit);
        return $this->cache->remember("stats_latest_trees_{$safeLimit}", self::STATS_TTL, function () use ($safeLimit): array {
            return $this->treeModel->latest($safeLimit);
        });
    }

    /**
     * Comparativo de arborização por bairro/região extraído dos endereços catalogados (cache 5 min)
     *
     * @return array<int, array{region: string, total: int, healthy: int, attention: int, risk: int, health_rate: float}>
     */
    public function getNeighborhoodComparison(int $limit = 12): array
    {
        $safeLimit = max(1, min(30, $limit));
        return $this->cache->remember("stats_neighborhoods_{$safeLimit}", self::STATS_TTL, function () use ($safeLimit): array {
            $db = Database::getConnection();
            $activeT = $this->treeModel->activeClause('t');

            $rows = $db->query(
                "SELECT t.address, st.name AS status_name
                 FROM trees t
                 JOIN tree_status st ON t.status_id = st.id
                 WHERE {$activeT} AND t.address IS NOT NULL AND TRIM(t.address) <> ''"
            )->fetchAll();

            return self::aggregateNeighborhoods($rows, $safeLimit);
        });
    }

    /**
     * Função pura testável: agrupa registros por bairro/região normalizado com taxa de saúde e atenção
     *
     * @param array<int, array{address?: ?string, status_name?: ?string}> $rows
     * @return array<int, array{region: string, total: int, healthy: int, attention: int, risk: int, health_rate: float}>
     */
    public static function aggregateNeighborhoods(array $rows, int $limit = 12): array
    {
        $buckets = [];

        foreach ($rows as $row) {
            $region = self::extractRegionFromAddress($row['address'] ?? null);
            if ($region === null) {
                continue;
            }
            $key = self::normalizeKey($region);
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'region'    => $region,
                    'total'     => 0,
                    'healthy'   => 0,
                    'attention' => 0,
                    'risk'      => 0,
                ];
            }

            $buckets[$key]['total']++;
            $st = mb_strtolower((string) ($row['status_name'] ?? ''));
            if (str_contains($st, 'saud')) {
                $buckets[$key]['healthy']++;
            } else {
                $buckets[$key]['attention']++;
                if (str_contains($st, 'risco') || str_contains($st, 'queda')) {
                    $buckets[$key]['risk']++;
                }
            }
        }

        $result = [];
        foreach ($buckets as $b) {
            $b['health_rate'] = $b['total'] > 0 ? round(($b['healthy'] / $b['total']) * 100, 1) : 0.0;
            $result[] = $b;
        }

        usort($result, static function (array $a, array $b): int {
            if ($a['total'] !== $b['total']) {
                return $b['total'] <=> $a['total'];
            }
            return $b['attention'] <=> $a['attention'];
        });

        return array_slice($result, 0, max(1, $limit));
    }

    /**
     * Extrai bairro ou região limpa de endereços brasileiros (Nominatim ou digitação manual)
     */
    public static function extractRegionFromAddress(?string $address): ?string
    {
        $raw = trim((string) ($address ?? ''));
        if ($raw === '' || mb_strlen($raw) < 3) {
            return null;
        }

        // Separa por vírgula ou hífen espaçado (" - " / " — ")
        $parts = preg_split('/\s*(?:,|\s+[-–—]\s+)\s*/u', $raw) ?: [];
        $cleaned = [];

        $ignoreRegex = '/^(brasil|brazil|regi[aã]o\s+(norte|nordeste|centro[- ]oeste|sudeste|sul)|estado\s+de\s+.*|sp|rj|mg|rs|pr|sc|ba|pe|ce|df|go|es|am|pa|mt|ms|ma|pb|rn|al|se|pi|to|ro|ac|ap|rr|\d{5}-?\d{3}|\d+)$/iu';

        foreach ($parts as $p) {
            $seg = trim((string) preg_replace('/\b\d{5}-?\d{3}\b/', '', $p));
            $seg = trim((string) preg_replace('/^\d+\s*/', '', $seg));
            $seg = trim($seg, " \t\n\r\0\x0B.-");
            if ($seg === '' || mb_strlen($seg) < 2) {
                continue;
            }
            if (preg_match($ignoreRegex, $seg)) {
                continue;
            }
            $cleaned[] = $seg;
        }

        if (empty($cleaned)) {
            return null;
        }

        // Se o 1º segmento é logradouro (Rua, Av., Alameda, Estrada...) e há 2º segmento, usa o 2º como bairro
        $streetPrefix = '/^(r\.?|rua|av\.?|avenida|al\.?|alameda|trav\.?|travessa|estr\.?|estrada|rod\.?|rodovia|viela|beco|largo)(?:\s|$)/iu';
        if (count($cleaned) >= 2 && preg_match($streetPrefix, $cleaned[0])) {
            return mb_substr($cleaned[1], 0, 60);
        }

        // Caso contrário, usa o primeiro segmento significativo (ex.: "Parque Ibirapuera" ou "Vila Mariana")
        return mb_substr($cleaned[0], 0, 60);
    }

    /**
     * Normaliza chave de comparação sem acentos ou diferença de caixa
     */
    private static function normalizeKey(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ];
        return trim((string) preg_replace('/\s+/', ' ', strtr($v, $map)));
    }
}
