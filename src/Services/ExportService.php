<?php
namespace GreenAir\Services;

/**
 * ExportService — Exportação de Dados Abertos em CSV (UTF-8) e GeoJSON (RFC 7946)
 * Permite que pesquisadores, estudantes e gestores públicos consumam o inventário urbano
 *
 * @package GreenAir\Services
 */
class ExportService
{
    /**
     * Gera conteúdo CSV com BOM UTF-8 (compatível com Excel PT-BR) e proteção contra CSV Injection
     *
     * @param array $trees Lista de árvores enriquecidas (Tree::forMap)
     */
    public function toCsv(array $trees): string
    {
        $handle = fopen('php://temp', 'r+');

        // BOM UTF-8 para acentuação perfeita no Excel
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, [
            'codigo',
            'id',
            'especie',
            'nome_cientifico',
            'status',
            'porte',
            'idade_aprox_anos',
            'latitude',
            'longitude',
            'endereco',
            'observacoes',
            'contribuidor',
            'cadastrada_em',
            'url_ficha',
        ], ';');

        foreach ($trees as $tree) {
            fputcsv($handle, [
                specimen_code((int) $tree['id']),
                (int) $tree['id'],
                $this->safeCsvCell($tree['species_name'] ?? ''),
                $this->safeCsvCell($tree['scientific_name'] ?? ''),
                $this->safeCsvCell($tree['status_name'] ?? ''),
                $this->safeCsvCell($tree['size'] ?? ''),
                $tree['age_approx'] ?? '',
                $tree['latitude'],
                $tree['longitude'],
                $this->safeCsvCell($tree['address'] ?? ''),
                $this->safeCsvCell($tree['observations'] ?? ''),
                $this->safeCsvCell($tree['user_name'] ?? ''),
                $tree['created_at'] ?? '',
                url('arvore/' . $tree['id']),
            ], ';');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Gera FeatureCollection GeoJSON (RFC 7946) pronta para QGIS, Mapbox e Leaflet
     *
     * @param array $trees Lista de árvores enriquecidas (Tree::forMap)
     */
    public function toGeoJson(array $trees): string
    {
        $features = [];

        foreach ($trees as $tree) {
            $features[] = [
                'type'     => 'Feature',
                'id'       => (int) $tree['id'],
                'geometry' => [
                    'type'        => 'Point',
                    // GeoJSON especifica [longitude, latitude]
                    'coordinates' => [
                        (float) $tree['longitude'],
                        (float) $tree['latitude'],
                    ],
                ],
                'properties' => [
                    'code'            => specimen_code((int) $tree['id']),
                    'species_name'    => $tree['species_name'] ?? null,
                    'scientific_name' => $tree['scientific_name'] ?? null,
                    'status_name'     => $tree['status_name'] ?? null,
                    'size'            => $tree['size'] ?? null,
                    'age_approx'      => $tree['age_approx'] !== null ? (int) $tree['age_approx'] : null,
                    'address'         => $tree['address'] ?? null,
                    'observations'    => $tree['observations'] ?? null,
                    'contributor'     => $tree['user_name'] ?? null,
                    'created_at'      => $tree['created_at'] ?? null,
                    'photo_url'       => url('uploads/trees/' . ($tree['photo'] ?? '')),
                    'detail_url'      => url('arvore/' . $tree['id']),
                ],
            ];
        }

        $collection = [
            'type'     => 'FeatureCollection',
            'metadata' => [
                'source'       => 'Green Air — Inventário Colaborativo de Árvores Urbanas',
                'license'      => 'MIT / Dados Abertos',
                'generated_at' => date(DATE_ATOM),
                'total'        => count($features),
            ],
            'features' => $features,
        ];

        return (string) json_encode($collection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Previne CSV Formula Injection neutralizando células iniciadas por =, +, -, @
     */
    private function safeCsvCell(mixed $value): string
    {
        $str = trim((string) ($value ?? ''));
        if ($str !== '' && preg_match('/^[=+\-@]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }
}
