<?php
namespace GreenAir\Services;

use Database;
use GreenAir\Models\TreeHistory;
use PDO;

/**
 * ImportService — Importação em lote de inventários arbóreos via CSV (UTF-8, ',' ou ';') e GeoJSON (RFC 7946)
 * Possui validação geográfica linha a linha, modo pré-visualização (dry-run), pareamento de espécies
 * e persistência transacional segura com trilha de auditoria
 *
 * @package GreenAir\Services
 */
class ImportService
{
    public const MAX_ROWS = 2000;
    public const PLACEHOLDER_PHOTO = 'imported-placeholder';

    /**
     * Analisa e valida conteúdo bruto CSV ou GeoJSON sem gravar no banco (suporta dry-run)
     *
     * @param string $raw         Conteúdo do arquivo enviado
     * @param string $extension   Extensão ('csv', 'geojson', 'json')
     * @param array  $speciesList Catálogo atual da tabela tree_species
     * @param array  $statusList  Catálogo atual da tabela tree_status
     * @return array{format: string, valid: array, errors: array, total_rows: int}
     */
    public function parseContent(string $raw, string $extension, array $speciesList, array $statusList): array
    {
        // Remove UTF-8 BOM se presente
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $ext = strtolower(trim($extension));

        $format = in_array($ext, ['geojson', 'json'], true) || str_starts_with(ltrim($raw), '{')
            ? 'geojson'
            : 'csv';

        $rawRows = $format === 'geojson'
            ? $this->extractGeoJsonRows($raw)
            : $this->extractCsvRows($raw);

        return array_merge(
            ['format' => $format],
            $this->validateMappedRows($rawRows, $speciesList, $statusList, self::MAX_ROWS)
        );
    }

    /**
     * Valida e normaliza um lote JSON de linhas brutas enviado via AJAX (/admin/importar/lote)
     * Reutiliza 100% da validação server-side contra coordenadas inválidas e XSS
     *
     * @return array{valid: array, errors: array, total_rows: int}
     */
    public function parseBatchRows(array $inputRows, array $speciesList, array $statusList, int $maxBatch = 250): array
    {
        $mapped = [];
        foreach ($inputRows as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $lineNum = isset($item['line']) && is_numeric($item['line']) ? (int) $item['line'] : ($idx + 1);
            $norm = [];
            foreach ($item as $k => $v) {
                if (is_scalar($v)) {
                    $norm[$this->normalize((string) $k)] = (string) $v;
                }
            }
            $mapped[$lineNum] = $this->mapAliases($norm);
        }

        return $this->validateMappedRows($mapped, $speciesList, $statusList, max(1, min(500, $maxBatch)));
    }

    /**
     * Validação e mapeamento centralizado de linhas normalizadas (compartilhado entre arquivo e lote AJAX)
     *
     * @return array{valid: array, errors: array, total_rows: int}
     */
    private function validateMappedRows(array $rawRows, array $speciesList, array $statusList, int $maxRows): array
    {
        $speciesMap = $this->buildLookupMap($speciesList, 'name', 'scientific_name');
        $statusMap  = $this->buildLookupMap($statusList, 'name', null);

        $defaultSpeciesId = $this->findDefaultId($speciesList, 'não identificada')
            ?? (int) ($speciesList[0]['id'] ?? 1);
        $defaultStatusId = $this->findDefaultId($statusList, 'saud')
            ?? (int) ($statusList[0]['id'] ?? 1);

        $valid = [];
        $errors = [];
        $count = 0;

        foreach ($rawRows as $rowIdx => $record) {
            if ($count >= $maxRows) {
                $errors[] = [
                    'line'    => $rowIdx,
                    'message' => 'Limite máximo de ' . $maxRows . ' registros por lote atingido.',
                ];
                break;
            }
            $count++;

            $latRaw = str_replace(',', '.', trim((string) ($record['latitude'] ?? '')));
            $lngRaw = str_replace(',', '.', trim((string) ($record['longitude'] ?? '')));

            if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
                $errors[] = ['line' => $rowIdx, 'message' => 'Latitude ou longitude ausente/inválida.'];
                continue;
            }

            $lat = (float) $latRaw;
            $lng = (float) $lngRaw;

            if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0 || (abs($lat) < 0.00001 && abs($lng) < 0.00001)) {
                $errors[] = ['line' => $rowIdx, 'message' => "Coordenadas fora da faixa geográfica ({$lat}, {$lng})."];
                continue;
            }

            $speciesNameInput = trim((string) ($record['species_name'] ?? ''));
            $scientificInput  = trim((string) ($record['scientific_name'] ?? ''));
            $matchedSpecies   = $this->resolveLookup($speciesMap, $speciesNameInput, $scientificInput);

            $statusNameInput = trim((string) ($record['status_name'] ?? ''));
            $matchedStatus   = $this->resolveLookup($statusMap, $statusNameInput, null);

            $size = $this->normalizeSize((string) ($record['size'] ?? ''));
            $ageRaw = trim((string) ($record['age_approx'] ?? ''));
            $age = ($ageRaw !== '' && is_numeric($ageRaw) && (int) $ageRaw >= 0 && (int) $ageRaw <= 1000)
                ? (int) $ageRaw
                : null;

            $address = mb_substr($this->cleanText((string) ($record['address'] ?? '')), 0, 255);
            $obs     = mb_substr($this->cleanText((string) ($record['observations'] ?? '')), 0, 2000);

            $valid[] = [
                'line'              => $rowIdx,
                'latitude'          => round($lat, 8),
                'longitude'         => round($lng, 8),
                'species_id'        => $matchedSpecies ? (int) $matchedSpecies['id'] : $defaultSpeciesId,
                'species_matched'   => $matchedSpecies !== null,
                'species_label'     => $matchedSpecies ? (string) $matchedSpecies['name'] : ($speciesNameInput !== '' ? $speciesNameInput : 'Não identificada'),
                'species_input'     => $speciesNameInput,
                'scientific_input'  => $scientificInput,
                'status_id'         => $matchedStatus ? (int) $matchedStatus['id'] : $defaultStatusId,
                'status_label'      => $matchedStatus ? (string) $matchedStatus['name'] : 'Saudável',
                'size'              => $size,
                'age_approx'        => $age,
                'address'           => $address !== '' ? $address : null,
                'observations'      => $obs !== '' ? $obs : null,
            ];
        }

        return [
            'valid'      => $valid,
            'errors'     => $errors,
            'total_rows' => $count,
        ];
    }

    /**
     * Persiste as linhas válidas em uma única transação PDO com opção de criar espécies faltantes
     *
     * @return array{inserted: int, species_created: int}
     */
    public function commitRows(
        array $validRows,
        int $actorUserId,
        bool $createMissingSpecies = false,
        bool $flushCache = true
    ): array {
        if (empty($validRows)) {
            return ['inserted' => 0, 'species_created' => 0];
        }

        $createdSpeciesCache = [];
        $speciesCreatedCount = 0;

        $inserted = Database::transaction(function (PDO $db) use (
            $validRows,
            $actorUserId,
            $createMissingSpecies,
            &$createdSpeciesCache,
            &$speciesCreatedCount
        ): int {
            $insertTree = $db->prepare(
                "INSERT INTO trees (user_id, species_id, status_id, latitude, longitude, address, size, age_approx, observations, photo)
                 VALUES (:user_id, :species_id, :status_id, :latitude, :longitude, :address, :size, :age_approx, :observations, :photo)"
            );
            $insertSpecies = $db->prepare(
                "INSERT INTO tree_species (name, scientific_name) VALUES (:name, :sci)"
            );

            $historyModel = new TreeHistory();
            $hasHistory = $historyModel->isAvailable();
            $insertHistory = $hasHistory
                ? $db->prepare(
                    "INSERT INTO tree_history (tree_id, user_id, event_type, new_status_id, notes)
                     VALUES (:tree_id, :user_id, 'created', :status_id, :notes)"
                )
                : null;

            $count = 0;

            foreach ($validRows as $row) {
                $speciesId = (int) $row['species_id'];

                // Cria nova espécie no catálogo se solicitado e a espécie não existia
                if ($createMissingSpecies && empty($row['species_matched']) && !empty($row['species_input'])) {
                    $normKey = $this->normalize((string) $row['species_input']);
                    if (isset($createdSpeciesCache[$normKey])) {
                        $speciesId = $createdSpeciesCache[$normKey];
                    } else {
                        $insertSpecies->execute([
                            'name' => mb_substr((string) $row['species_input'], 0, 100),
                            'sci'  => !empty($row['scientific_input']) ? mb_substr((string) $row['scientific_input'], 0, 100) : null,
                        ]);
                        $speciesId = (int) $db->lastInsertId();
                        $createdSpeciesCache[$normKey] = $speciesId;
                        $speciesCreatedCount++;
                    }
                }

                $insertTree->execute([
                    'user_id'      => $actorUserId,
                    'species_id'   => $speciesId,
                    'status_id'    => (int) $row['status_id'],
                    'latitude'     => $row['latitude'],
                    'longitude'    => $row['longitude'],
                    'address'      => $row['address'],
                    'size'         => $row['size'],
                    'age_approx'   => $row['age_approx'],
                    'observations' => $row['observations'],
                    'photo'        => self::PLACEHOLDER_PHOTO,
                ]);

                $newTreeId = (int) $db->lastInsertId();
                if ($insertHistory) {
                    $insertHistory->execute([
                        'tree_id'   => $newTreeId,
                        'user_id'   => $actorUserId,
                        'status_id' => (int) $row['status_id'],
                        'notes'     => 'Registro importado em lote pela curadoria.',
                    ]);
                }

                $count++;
            }

            return $count;
        });

        AuditService::log('trees.bulk_import', 'tree', null, [
            'inserted'        => $inserted,
            'species_created' => $speciesCreatedCount,
        ], $actorUserId);

        if ($flushCache) {
            StatsService::invalidateCache();
        }

        return [
            'inserted'        => $inserted,
            'species_created' => $speciesCreatedCount,
        ];
    }

    /**
     * Gera modelo pronto CSV compatível com Excel PT-BR
     */
    public static function sampleCsv(): string
    {
        return "\xEF\xBB\xBF"
            . "especie;nome_cientifico;status;porte;idade_aprox;latitude;longitude;endereco;observacoes\n"
            . "Ipê-Amarelo;Handroanthus chrysotrichus;Saudável;Grande;18;-23.550520;-46.633308;Praça da Sé, Centro;Exemplar matriz em floração\n"
            . "Jacarandá;Jacaranda mimosifolia;Necessita Poda;Médio;10;-23.551200;-46.634100;Av. Paulista, 1000;Galhos próximos à fiação\n";
    }

    /**
     * Gera modelo pronto GeoJSON RFC 7946 (compatível com QGIS)
     */
    public static function sampleGeoJson(): string
    {
        return (string) json_encode([
            'type'     => 'FeatureCollection',
            'features' => [
                [
                    'type'       => 'Feature',
                    'geometry'   => [
                        'type'        => 'Point',
                        'coordinates' => [-46.633308, -23.550520],
                    ],
                    'properties' => [
                        'especie'         => 'Ipê-Amarelo',
                        'nome_cientifico' => 'Handroanthus chrysotrichus',
                        'status'          => 'Saudável',
                        'porte'           => 'Grande',
                        'idade_aprox'     => 18,
                        'endereco'        => 'Praça da Sé, Centro',
                        'observacoes'     => 'Importado de inventário SIG municipal',
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Extrai linhas de CSV detectando automaticamente delimitador ',' ou ';'
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractCsvRows(string $raw): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($raw)) ?: [];
        if (count($lines) < 2) {
            return [];
        }

        $headerLine = $lines[0];
        $delimiter = substr_count($headerLine, ';') >= substr_count($headerLine, ',') ? ';' : ',';
        $headers = array_map(fn($h) => $this->normalize((string) $h), str_getcsv($headerLine, $delimiter));

        $rows = [];
        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            $cols = str_getcsv($line, $delimiter);
            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $assoc[$key] = $cols[$idx] ?? '';
                }
            }
            $rows[$i + 1] = $this->mapAliases($assoc);
        }

        return $rows;
    }

    /**
     * Extrai feições Point de um FeatureCollection GeoJSON (RFC 7946: [lng, lat])
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractGeoJsonRows(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['features']) || !is_array($decoded['features'])) {
            return [];
        }

        $rows = [];
        foreach ($decoded['features'] as $idx => $feat) {
            if (!is_array($feat)) {
                continue;
            }
            $geom = $feat['geometry'] ?? [];
            $coords = is_array($geom) ? ($geom['coordinates'] ?? []) : [];
            $props = is_array($feat['properties'] ?? null) ? $feat['properties'] : [];

            $normProps = [];
            foreach ($props as $k => $v) {
                $normProps[$this->normalize((string) $k)] = is_scalar($v) ? (string) $v : '';
            }

            if (is_array($coords) && count($coords) >= 2 && ($geom['type'] ?? '') === 'Point') {
                $normProps['longitude'] = (string) $coords[0];
                $normProps['latitude']  = (string) $coords[1];
            }

            $rows[$idx + 1] = $this->mapAliases($normProps);
        }

        return $rows;
    }

    /**
     * Unifica nomes de colunas em português e inglês
     */
    private function mapAliases(array $row): array
    {
        $pick = static function (array $keys) use ($row): string {
            foreach ($keys as $k) {
                if (isset($row[$k]) && trim((string) $row[$k]) !== '') {
                    return trim((string) $row[$k]);
                }
            }
            return '';
        };

        return [
            'species_name'    => $pick(['especie', 'species', 'species_name', 'nome_popular', 'arvore', 'name']),
            'scientific_name' => $pick(['nome_cientifico', 'scientific_name', 'cientifico']),
            'status_name'     => $pick(['status', 'estado', 'status_name', 'conservacao', 'saude']),
            'latitude'        => $pick(['latitude', 'lat', 'y']),
            'longitude'       => $pick(['longitude', 'lng', 'lon', 'long', 'x']),
            'address'         => $pick(['endereco', 'address', 'logradouro', 'local', 'rua']),
            'size'            => $pick(['porte', 'size', 'tamanho']),
            'age_approx'      => $pick(['idade_aprox', 'idade', 'age_approx', 'age']),
            'observations'    => $pick(['observacoes', 'observations', 'obs', 'notas', 'notes']),
        ];
    }

    private function buildLookupMap(array $items, string $primaryField, ?string $secondaryField): array
    {
        $map = [];
        foreach ($items as $item) {
            $p = $this->normalize((string) ($item[$primaryField] ?? ''));
            if ($p !== '') {
                $map[$p] = $item;
            }
            if ($secondaryField !== null) {
                $s = $this->normalize((string) ($item[$secondaryField] ?? ''));
                if ($s !== '') {
                    $map[$s] = $item;
                }
            }
        }
        return $map;
    }

    private function resolveLookup(array $map, string $primary, ?string $secondary): ?array
    {
        $p = $this->normalize($primary);
        if ($p !== '' && isset($map[$p])) {
            return $map[$p];
        }
        if ($secondary !== null) {
            $s = $this->normalize($secondary);
            if ($s !== '' && isset($map[$s])) {
                return $map[$s];
            }
        }
        return null;
    }

    private function findDefaultId(array $items, string $needle): ?int
    {
        $n = $this->normalize($needle);
        foreach ($items as $it) {
            if (str_contains($this->normalize((string) ($it['name'] ?? '')), $n)) {
                return (int) $it['id'];
            }
        }
        return null;
    }

    private function normalizeSize(string $size): ?string
    {
        $n = $this->normalize($size);
        if ($n === '') return null;
        if (str_contains($n, 'peq') || $n === 'p' || $n === 'small') return 'Pequeno';
        if (str_contains($n, 'med') || $n === 'm' || $n === 'medium') return 'Médio';
        if (str_contains($n, 'gran') || $n === 'g' || $n === 'large') return 'Grande';
        return null;
    }

    private function cleanText(string $value): string
    {
        $v = trim(strip_tags($value));
        // Evita reintroduzir fórmulas perigosas em campos textuais
        return ltrim($v, "=+\t\r");
    }

    private function normalize(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', '-' => ' ', '_' => ' ',
        ];
        $v = strtr($v, $map);
        return trim((string) preg_replace('/\s+/', ' ', $v));
    }
}
