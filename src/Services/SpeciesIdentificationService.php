<?php
namespace GreenAir\Services;

/**
 * SpeciesIdentificationService — Identificação botânica assistida por foto
 * Suporta Pl@ntNet API (PLANTNET_API_KEY) e Gemini Vision API (GEMINI_API_KEY)
 * Faz pareamento automático das espécies sugeridas com o catálogo interno `tree_species`,
 * registra diagnósticos sanitizados (sem expor chaves) em storage/logs/species_ai.log
 * e aplica fallback automático de modelo Gemini caso o modelo principal retorne HTTP 404.
 *
 * @package GreenAir\Services
 */
class SpeciesIdentificationService
{
    private const AI_CACHE_TTL = 600; // 10 minutos para evitar gasto duplicado de cota na mesma foto

    private string $plantNetKey;
    private string $geminiKey;
    private string $geminiModel;
    private CacheService $cache;
    private ?string $lastErrorCode = null;

    public function __construct(
        ?string $plantNetKey = null,
        ?string $geminiKey = null,
        ?string $geminiModel = null,
        ?CacheService $cache = null
    ) {
        $this->plantNetKey = trim($plantNetKey ?? (defined('PLANTNET_API_KEY') ? PLANTNET_API_KEY : ''));
        $this->geminiKey   = trim($geminiKey ?? (defined('GEMINI_API_KEY') ? GEMINI_API_KEY : ''));
        $rawModel = trim($geminiModel ?? (defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-2.5-flash'));
        // Permite apenas caracteres seguros de identificador de modelo (previne path traversal na URL)
        $this->geminiModel = preg_match('/^[a-zA-Z0-9._-]{3,64}$/', $rawModel) ? $rawModel : 'gemini-2.5-flash';
        $this->cache = $cache ?? new CacheService();
    }

    /**
     * Gera a chave determinística de cache baseada no hash SHA-256 do arquivo de imagem
     */
    public static function cacheKeyForFile(string $imagePath): ?string
    {
        $hash = @hash_file('sha256', $imagePath);
        return is_string($hash) && strlen($hash) === 64 ? 'ai_species_' . $hash : null;
    }

    /**
     * Indica se ao menos um provedor de visão botânica está configurado no .env
     */
    public function isConfigured(): bool
    {
        return $this->plantNetKey !== '' || $this->geminiKey !== '';
    }

    /**
     * Retorna a extensão de arquivo correspondente ao MIME validado para envio multipart
     */
    public static function extensionForMime(string $mimeType): string
    {
        return match (strtolower(trim($mimeType))) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
    }

    /**
     * Interpreta o texto JSON devolvido pelo Gemini Vision, removendo blocos markdown ```json ... ```
     *
     * @return array<int, array{common_name: string, scientific_name: string, confidence: float}>
     */
    public static function parseGeminiJsonText(string $text): array
    {
        $clean = trim($text);
        if ($clean === '') {
            return [];
        }

        // Remove cercas markdown opcionais (```json ... ``` ou ``` ... ```)
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $clean, $m)) {
            $clean = $m[1];
        } elseif (!str_starts_with($clean, '{') && preg_match('/(\{.*\})/s', $clean, $m)) {
            $clean = $m[1];
        }

        $parsed = json_decode($clean, true);
        if (!is_array($parsed) || empty($parsed['results']) || !is_array($parsed['results'])) {
            return [];
        }

        $out = [];
        foreach (array_slice($parsed['results'], 0, 3) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $common = trim((string) ($item['common_name'] ?? ''));
            $sci    = trim((string) ($item['scientific_name'] ?? ''));
            if ($common === '' && $sci === '') {
                continue;
            }
            $out[] = [
                'common_name'     => $common !== '' ? $common : $sci,
                'scientific_name' => $sci,
                'confidence'      => (float) ($item['confidence'] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Identifica prováveis espécies arbóreas a partir de uma fotografia local
     *
     * @param string $imagePath    Caminho do arquivo de imagem validado
     * @param string $mimeType     MIME real (image/jpeg, image/png, image/webp)
     * @param array  $localCatalog Lista de espécies cadastradas na tabela `tree_species`
     * @return array{success: bool, configured: bool, provider: ?string, error_code: ?string, suggestions: array, message: string}
     */
    public function identify(string $imagePath, string $mimeType, array $localCatalog): array
    {
        $this->lastErrorCode = null;

        if (!is_file($imagePath)) {
            return [
                'success'     => false,
                'configured'  => $this->isConfigured(),
                'provider'    => null,
                'error_code'  => 'file_missing',
                'suggestions' => [],
                'message'     => 'Arquivo de imagem não encontrado para análise.',
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success'     => true,
                'configured'  => false,
                'provider'    => null,
                'error_code'  => 'not_configured',
                'suggestions' => [],
                'message'     => 'Configure PLANTNET_API_KEY ou GEMINI_API_KEY no arquivo .env para ativar a identificação automática por foto.',
            ];
        }

        if (!function_exists('curl_init')) {
            return [
                'success'     => false,
                'configured'  => true,
                'provider'    => null,
                'error_code'  => 'curl_missing',
                'suggestions' => [],
                'message'     => 'Extensão PHP cURL indisponível no servidor.',
            ];
        }

        // Cache SHA-256 (10 min): evita consumo duplicado de cota se o usuário clicar novamente na mesma foto
        $cacheKey = self::cacheKeyForFile($imagePath);
        if ($cacheKey !== null) {
            $cached = $this->cache->get($cacheKey);
            if (is_array($cached) && !empty($cached['raw_suggestions'])) {
                $enrichedCached = $this->enrichWithCatalog($cached['raw_suggestions'], $localCatalog);
                return [
                    'success'     => true,
                    'configured'  => true,
                    'provider'    => $cached['provider'] ?? null,
                    'cached'      => true,
                    'error_code'  => null,
                    'suggestions' => $enrichedCached,
                    'message'     => 'Sugestões botânicas recuperadas do cache recente.',
                ];
            }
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
                'cached'      => false,
                'error_code'  => $this->lastErrorCode,
                'suggestions' => [],
                'message'     => $this->diagnosticMessageForError($this->lastErrorCode),
            ];
        }

        // Armazena resultado bruto no cache SHA-256 (pareamento local continua sempre dinâmico!)
        if ($cacheKey !== null) {
            $this->cache->set($cacheKey, [
                'provider'        => $provider,
                'raw_suggestions' => array_slice($rawSuggestions, 0, 3),
            ], self::AI_CACHE_TTL);
        }

        // Enriquece cada sugestão com o match exato ou aproximado do catálogo interno
        $enriched = $this->enrichWithCatalog($rawSuggestions, $localCatalog);

        return [
            'success'     => true,
            'configured'  => true,
            'provider'    => $provider,
            'cached'      => false,
            'error_code'  => null,
            'suggestions' => $enriched,
            'message'     => 'Sugestões botânicas geradas com sucesso.',
        ];
    }

    /**
     * Enriquece sugestões brutas da IA com o pareamento mais atualizado do catálogo `tree_species`
     */
    private function enrichWithCatalog(array $rawSuggestions, array $localCatalog): array
    {
        return array_map(function (array $item) use ($localCatalog): array {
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

        $ext = self::extensionForMime($mimeType);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_POSTFIELDS     => [
                'organs' => 'auto',
                'images' => new \CURLFile($imagePath, $mimeType, 'tree.' . $ext),
            ],
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($response) || $httpCode === 0) {
            $this->lastErrorCode = 'network_error';
            $this->logDiagnostic('plantnet', $httpCode, 'Falha cURL/SSL: ' . ($curlErr ?: 'sem resposta'));
            return [];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $this->classifyHttpFailure('plantnet', $httpCode, $response);
            return [];
        }

        $json = json_decode($response, true);
        if (!is_array($json) || empty($json['results']) || !is_array($json['results'])) {
            $this->lastErrorCode = 'not_found';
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
     * Consulta a API Gemini Vision com fallback automático de modelo caso ocorra HTTP 404
     */
    private function callGeminiVision(string $imagePath, string $mimeType): array
    {
        $bytes = @file_get_contents($imagePath);
        if ($bytes === false) {
            $this->lastErrorCode = 'file_missing';
            return [];
        }

        $modelsToTry = [$this->geminiModel];
        if ($this->geminiModel !== 'gemini-2.0-flash') {
            $modelsToTry[] = 'gemini-2.0-flash';
        }

        $payload = json_encode([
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
        ]);

        foreach ($modelsToTry as $idx => $model) {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
                . rawurlencode($model)
                . ':generateContent?key=' . rawurlencode($this->geminiKey);

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT        => 18,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS     => $payload,
            ]);

            $response = curl_exec($ch);
            $curlErr  = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (!is_string($response) || $httpCode === 0) {
                $this->lastErrorCode = 'network_error';
                $this->logDiagnostic('gemini:' . $model, $httpCode, 'Falha cURL/SSL: ' . ($curlErr ?: 'sem resposta'));
                return [];
            }

            // Se o modelo principal retornou 404, tenta automaticamente o modelo fallback
            if ($httpCode === 404 && $idx === 0 && count($modelsToTry) > 1) {
                $this->logDiagnostic('gemini:' . $model, $httpCode, 'Modelo indisponível; tentando fallback ' . $modelsToTry[1]);
                continue;
            }

            if ($httpCode < 200 || $httpCode >= 300) {
                $this->classifyHttpFailure('gemini:' . $model, $httpCode, $response);
                return [];
            }

            $json = json_decode($response, true);
            $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
            if (!is_string($text) || trim($text) === '') {
                $this->lastErrorCode = 'not_found';
                return [];
            }

            $results = self::parseGeminiJsonText($text);
            if (empty($results)) {
                $this->lastErrorCode = 'not_found';
            }
            return $results;
        }

        return [];
    }

    /**
     * Classifica códigos HTTP de erro dos provedores de IA e grava diagnóstico sanitizado
     */
    private function classifyHttpFailure(string $provider, int $httpCode, string $response): void
    {
        $snippet = '';
        $decoded = json_decode($response, true);
        if (is_array($decoded)) {
            $snippet = (string) ($decoded['error']['message'] ?? $decoded['message'] ?? '');
        }
        $snippet = mb_substr(trim((string) preg_replace('/\s+/', ' ', $snippet)), 0, 180);

        if ($httpCode === 401 || $httpCode === 403) {
            $this->lastErrorCode = 'auth_error';
        } elseif ($httpCode === 429) {
            $this->lastErrorCode = 'quota_exceeded';
        } elseif ($httpCode === 404 && str_starts_with($provider, 'plantnet')) {
            // Na API Pl@ntNet, HTTP 404 significa "Espécie não encontrada na imagem"
            $this->lastErrorCode = 'not_found';
            return;
        } else {
            $this->lastErrorCode = 'http_error';
        }

        $this->logDiagnostic($provider, $httpCode, $snippet !== '' ? $snippet : 'Erro HTTP sem detalhe');
    }

    /**
     * Traduz o código interno de erro em orientação amigável para o usuário em PT-BR
     */
    private function diagnosticMessageForError(?string $errorCode): string
    {
        return match ($errorCode) {
            'auth_error' => 'A chave de API de identificação botânica foi recusada (HTTP 401/403). Revise PLANTNET_API_KEY ou GEMINI_API_KEY no arquivo .env.',
            'quota_exceeded' => 'Cota temporária do serviço de IA atingida (HTTP 429). Tente novamente em instantes ou selecione a espécie manualmente.',
            'network_error' => 'Não foi possível conectar à API de visão botânica (falha de rede ou SSL no servidor). Consulte storage/logs/species_ai.log.',
            'http_error' => 'O serviço externo de identificação retornou um erro temporário. Consulte storage/logs/species_ai.log ou selecione a espécie manualmente.',
            default => 'Não foi possível identificar a espécie nesta imagem. Tente fotografar folhas, flores ou tronco mais de perto.',
        };
    }

    /**
     * Grava diagnóstico operacional sem nunca registrar chaves de API ou tokens sensíveis
     */
    private function logDiagnostic(string $provider, int $httpCode, string $reason): void
    {
        if (!defined('STORAGE_PATH')) {
            return;
        }
        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = sprintf(
            "[%s] provider=%s http=%d reason=%s\n",
            date('Y-m-d H:i:s'),
            $provider,
            $httpCode,
            str_replace(["\r", "\n"], ' ', $reason)
        );
        @file_put_contents($logDir . '/species_ai.log', $line, FILE_APPEND | LOCK_EX);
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
