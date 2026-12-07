<?php
namespace GreenAir\Services;

/**
 * SpeciesIdentificationService — Identificação botânica assistida por foto
 * Suporta Pl@ntNet API (PLANTNET_API_KEY) e Gemini Vision API (GEMINI_API_KEY)
 * Faz pareamento automático das espécies sugeridas com o catálogo interno `tree_species`
 *
 * @package GreenAir\Services
 */
class SpeciesIdentificationService
{
    private string $plantNetKey;
    private string $geminiKey;

    public function __construct(?string $plantNetKey = null, ?string $geminiKey = null)
    {
        $this->plantNetKey = trim($plantNetKey ?? (defined('PLANTNET_API_KEY') ? PLANTNET_API_KEY : ''));
        $this->geminiKey   = trim($geminiKey ?? (defined('GEMINI_API_KEY') ? GEMINI_API_KEY : ''));
    }

    /**
     * Indica se ao menos um provedor de visão botânica está configurado no .env
     */
    public function isConfigured(): bool
    {
        return $this->plantNetKey !== '' || $this->geminiKey !== '';
    }

    /**
     * Identifica prováveis espécies arbóreas a partir de uma fotografia local
     *
     * @param string $imagePath    Caminho do arquivo de imagem validado
     * @param string $mimeType     MIME real (image/jpeg, image/png, image/webp)
     * @param array  $localCatalog Lista de espécies cadastradas na tabela `tree_species`
     * @return array{success: bool, configured: bool, provider: ?string, suggestions: array, message: string}
     */
    public function identify(string $imagePath, string $mimeType, array $localCatalog): array
    {
        if (!is_file($imagePath)) {
            return [
                'success'     => false,
                'configured'  => $this->isConfigured(),
                'provider'    => null,
                'suggestions' => [],
                'message'     => 'Arquivo de imagem não encontrado para análise.',
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success'     => true,
                'configured'  => false,
                'provider'    => null,
                'suggestions' => [],
                'message'     => 'Configure PLANTNET_API_KEY ou GEMINI_API_KEY no arquivo .env para ativar a identificação automática por foto.',
            ];
        }

        if (!function_exists('curl_init')) {
            return [
                'success'     => false,
                'configured'  => true,
                'provider'    => null,
                'suggestions' => [],
                'message'     => 'Extensão PHP cURL indisponível no servidor.',
            ];
        }

        $rawSuggestions = [];
        $provider = null;

        if ($this->plantNetKey !== '') {
            $provider = 'plantnet';
            $rawSuggestions = $this->callPlantNet($imagePath, $mimeType);
        }

        if (empty($rawSuggestions) && $this->geminiKey !== '') {
            $provider = 'gemini';
            $rawSuggestions = $this->callGeminiVision($imagePath, $mimeType);
        }

        if (empty($rawSuggestions)) {
            return [
                'success'     => true,
                'configured'  => true,
                'provider'    => $provider,
                'suggestions' => [],
                'message'     => 'Não foi possível identificar a espécie nesta imagem. Tente fotografar folhas, flores ou tronco mais de perto.',
            ];
        }

        // Enriquece cada sugestão com o match exato ou aproximado do catálogo interno
        $enriched = array_map(function (array $item) use ($localCatalog): array {
            $matched = $this->matchLocalSpecies(
                (string) ($item['scientific_name'] ?? ''),
                (string) ($item['common_name'] ?? ''),
                $localCatalog
            );

            return [
                'common_name'        => (string) ($item['common_name'] ?? $item['scientific_name'] ?? 'Espécie desconhecida'),
                'scientific_name'    => (string) ($item['scientific_name'] ?? ''),
                'confidence'         => max(1, min(100, (int) round((float) ($item['confidence'] ?? 0)))),
                'local_species_id'   => $matched ? (int) $matched['id'] : null,
                'local_species_name' => $matched ? (string) $matched['name'] : null,
            ];
        }, array_slice($rawSuggestions, 0, 3));

        return [
            'success'     => true,
            'configured'  => true,
            'provider'    => $provider,
            'suggestions' => $enriched,
            'message'     => 'Sugestões botânicas geradas com sucesso.',
        ];
    }

    /**
     * Faz pareamento entre o resultado da IA e a tabela interna `tree_species`
     * Prioridade: 1) Nome científico exato  2) Nome popular normalizado  3) Mesmo gênero botânico
     */
    public function matchLocalSpecies(string $scientificName, string $commonName, array $localCatalog): ?array
    {
        $sciNorm = $this->normalize($scientificName);
        $comNorm = $this->normalize($commonName);
        $sciGenus = $sciNorm !== '' ? explode(' ', $sciNorm)[0] : '';

        $genusFallback = null;

        foreach ($localCatalog as $sp) {
            $spName = $this->normalize((string) ($sp['name'] ?? ''));
            $spSci  = $this->normalize((string) ($sp['scientific_name'] ?? ''));

            // Ignora a entrada genérica "Não identificada"
            if (str_contains($spName, 'nao identificada')) {
                continue;
            }

            // 1. Nome científico exato (ou prefixo espécie sem autor)
            if ($sciNorm !== '' && $spSci !== '') {
                if ($spSci === $sciNorm || str_starts_with($sciNorm, $spSci) || str_starts_with($spSci, $sciNorm)) {
                    return $sp;
                }
            }

            // 2. Nome popular equivalente (sem acentos)
            if ($comNorm !== '' && $spName !== '') {
                if ($spName === $comNorm || str_contains($spName, $comNorm) || str_contains($comNorm, $spName)) {
                    return $sp;
                }
            }

            // 3. Fallback por gênero botânico (ex.: Handroanthus, Tabebuia, Jacaranda)
            if ($genusFallback === null && $sciGenus !== '' && strlen($sciGenus) >= 4 && $spSci !== '') {
                $spGenus = explode(' ', $spSci)[0];
                if ($spGenus === $sciGenus) {
                    $genusFallback = $sp;
                }
            }
        }

        return $genusFallback;
    }

    /**
     * Consulta a API pública Pl@ntNet v2 (identify/all)
     */
    private function callPlantNet(string $imagePath, string $mimeType): array
    {
        $url = 'https://my-api.plantnet.org/v2/identify/all?include-related-images=false&no-reject=false&nb-results=3&lang=pt&api-key='
            . rawurlencode($this->plantNetKey);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POSTFIELDS     => [
                'organs' => 'auto',
                'images' => new \CURLFile($imagePath, $mimeType, 'tree.jpg'),
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($response) || $httpCode < 200 || $httpCode >= 300) {
            return [];
        }

        $json = json_decode($response, true);
        if (!is_array($json) || empty($json['results']) || !is_array($json['results'])) {
            return [];
        }

        $out = [];
        foreach (array_slice($json['results'], 0, 3) as $item) {
            $species = $item['species'] ?? [];
            $sci = (string) ($species['scientificNameWithoutAuthor'] ?? $species['scientificName'] ?? '');
            $commonList = $species['commonNames'] ?? [];
            $common = is_array($commonList) && !empty($commonList) ? (string) $commonList[0] : $sci;
            $score = isset($item['score']) ? ((float) $item['score']) * 100.0 : 0.0;

            if ($sci !== '' || $common !== '') {
                $out[] = [
                    'common_name'     => $common,
                    'scientific_name' => $sci,
                    'confidence'      => $score,
                ];
            }
        }

        return $out;
    }

    /**
     * Consulta a API Gemini Vision solicitando resposta JSON estruturada das 3 espécies mais prováveis
     */
    private function callGeminiVision(string $imagePath, string $mimeType): array
    {
        $bytes = @file_get_contents($imagePath);
        if ($bytes === false) {
            return [];
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key='
            . rawurlencode($this->geminiKey);

        $payload = [
            'contents' => [[
                'parts' => [
                    [
                        'text' => 'Você é um botânico especialista em arborização urbana brasileira. Analise esta foto de árvore e retorne APENAS um JSON válido com o formato {"results":[{"common_name":"Nome popular em PT-BR","scientific_name":"Nome científico","confidence":85}]} listando até 3 espécies prováveis em ordem decrescente de confiança (0 a 100). Se não houver árvore/planta identificável, retorne {"results":[]}.',
                    ],
                    [
                        'inline_data' => [
                            'mime_type' => $mimeType,
                            'data'      => base64_encode($bytes),
                        ],
                    ],
                ],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature'      => 0.2,
            ],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 18,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($response) || $httpCode < 200 || $httpCode >= 300) {
            return [];
        }

        $json = json_decode($response, true);
        $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!is_string($text) || trim($text) === '') {
            return [];
        }

        $parsed = json_decode($text, true);
        if (!is_array($parsed) || empty($parsed['results']) || !is_array($parsed['results'])) {
            return [];
        }

        $out = [];
        foreach (array_slice($parsed['results'], 0, 3) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $out[] = [
                'common_name'     => (string) ($item['common_name'] ?? ''),
                'scientific_name' => (string) ($item['scientific_name'] ?? ''),
                'confidence'      => (float) ($item['confidence'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Normaliza texto (minúsculas, sem acentos, sem pontuação extra) para matching confiável
     */
    private function normalize(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', '-' => ' ',
        ];
        $v = strtr($v, $map);
        return trim((string) preg_replace('/\s+/', ' ', $v));
    }
}
