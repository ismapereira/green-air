<?php
namespace GreenAir\Services;

use Database;

/**
 * ClimateService — Monitoramento de clima e qualidade do ar (AQI / PM2.5 / PM10)
 * Ativa automaticamente OPENWEATHER_API_KEY quando configurada no .env e usa Open-Meteo
 * (100% gratuito sem API key) como fallback transparente, com cache em arquivo (TTL 10 min)
 *
 * @package GreenAir\Services
 */
class ClimateService
{
    private string $openWeatherKey;
    private string $defaultCity;
    private CacheService $cache;

    public function __construct(
        ?string $openWeatherKey = null,
        ?string $defaultCity = null,
        ?CacheService $cache = null
    ) {
        $this->openWeatherKey = trim($openWeatherKey ?? (defined('OPENWEATHER_API_KEY') ? OPENWEATHER_API_KEY : ''));
        $this->defaultCity    = trim($defaultCity ?? (defined('OPENWEATHER_CITY') ? OPENWEATHER_CITY : 'São Paulo'));
        $this->cache          = $cache ?? new CacheService();
    }

    /**
     * Retorna snapshot consolidado de clima e qualidade do ar (com cache de 10 minutos)
     */
    public function getSnapshot(?float $lat = null, ?float $lng = null): array
    {
        if ($lat === null || $lng === null) {
            [$lat, $lng] = $this->resolveInventoryCentroid();
        }

        // Arredonda para 2 casas (~1,1 km) para maximizar reuso de cache
        $rLat = round($lat, 2);
        $rLng = round($lng, 2);
        $cacheKey = 'climate_' . str_replace(['-', '.'], ['m', '_'], "{$rLat}_{$rLng}");
        $ttl = defined('CACHE_CLIMATE_TTL') ? (int) CACHE_CLIMATE_TTL : 600;

        return $this->cache->remember($cacheKey, $ttl, function () use ($rLat, $rLng): array {
            if ($this->openWeatherKey !== '') {
                $ow = $this->fetchOpenWeather($rLat, $rLng);
                if ($ow !== null) {
                    return $ow;
                }
            }

            $om = $this->fetchOpenMeteo($rLat, $rLng);
            if ($om !== null) {
                return $om;
            }

            return [
                'available'     => false,
                'provider'      => 'offline',
                'city'          => $this->defaultCity,
                'temperature_c' => null,
                'feels_like_c'  => null,
                'humidity'      => null,
                'wind_kmh'      => null,
                'description'   => 'Serviço meteorológico temporariamente indisponível',
                'aqi'           => null,
                'aqi_label'     => 'Indisponível',
                'aqi_color'     => '#66726B',
                'pm25'          => null,
                'pm10'          => null,
                'updated_at'    => date('H:i'),
            ];
        });
    }

    /**
     * Classifica índice de qualidade do ar em escala 1–5 (padrão OpenWeather / EPA simplificado)
     *
     * @return array{label: string, color: string}
     */
    public static function classifyAqi(int $scale1To5): array
    {
        return match (max(1, min(5, $scale1To5))) {
            1 => ['label' => 'Boa',        'color' => '#1E7F4E'],
            2 => ['label' => 'Razoável',   'color' => '#57A37B'],
            3 => ['label' => 'Moderada',   'color' => '#C97A16'],
            4 => ['label' => 'Ruim',       'color' => '#D9534F'],
            default => ['label' => 'Muito Ruim', 'color' => '#8B2635'],
        };
    }

    /**
     * Converte European AQI (0..100+) do Open-Meteo para a escala unificada 1..5
     */
    public static function europeanAqiToScale(float $eaqi): int
    {
        if ($eaqi <= 20) return 1;
        if ($eaqi <= 40) return 2;
        if ($eaqi <= 60) return 3;
        if ($eaqi <= 80) return 4;
        return 5;
    }

    /**
     * Consulta OpenWeatherMap (Current Weather + Air Pollution API)
     */
    private function fetchOpenWeather(float $lat, float $lng): ?array
    {
        $weatherUrl = sprintf(
            'https://api.openweathermap.org/data/2.5/weather?lat=%s&lon=%s&appid=%s&units=metric&lang=pt_br',
            $lat,
            $lng,
            rawurlencode($this->openWeatherKey)
        );
        $weather = $this->httpGetJson($weatherUrl);
        if (!$weather || !isset($weather['main']['temp'])) {
            return null;
        }

        $airUrl = sprintf(
            'https://api.openweathermap.org/data/2.5/air_pollution?lat=%s&lon=%s&appid=%s',
            $lat,
            $lng,
            rawurlencode($this->openWeatherKey)
        );
        $air = $this->httpGetJson($airUrl);
        $airItem = $air['list'][0] ?? null;
        $aqiScale = isset($airItem['main']['aqi']) ? (int) $airItem['main']['aqi'] : 1;
        $aqiMeta = self::classifyAqi($aqiScale);

        return [
            'available'     => true,
            'provider'      => 'OpenWeather',
            'city'          => (string) ($weather['name'] ?? $this->defaultCity),
            'temperature_c' => round((float) $weather['main']['temp'], 1),
            'feels_like_c'  => isset($weather['main']['feels_like']) ? round((float) $weather['main']['feels_like'], 1) : null,
            'humidity'      => isset($weather['main']['humidity']) ? (int) $weather['main']['humidity'] : null,
            'wind_kmh'      => isset($weather['wind']['speed']) ? round(((float) $weather['wind']['speed']) * 3.6, 1) : null,
            'description'   => ucfirst((string) ($weather['weather'][0]['description'] ?? 'Tempo estável')),
            'aqi'           => $aqiScale,
            'aqi_label'     => $aqiMeta['label'],
            'aqi_color'     => $aqiMeta['color'],
            'pm25'          => isset($airItem['components']['pm2_5']) ? round((float) $airItem['components']['pm2_5'], 1) : null,
            'pm10'          => isset($airItem['components']['pm10']) ? round((float) $airItem['components']['pm10'], 1) : null,
            'updated_at'    => date('H:i'),
        ];
    }

    /**
     * Consulta Open-Meteo (100% gratuito, sem chave de API) para clima + qualidade do ar
     */
    private function fetchOpenMeteo(float $lat, float $lng): ?array
    {
        $weatherUrl = sprintf(
            'https://api.open-meteo.com/v1/forecast?latitude=%s&longitude=%s&current=temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m&timezone=America%%2FSao_Paulo',
            $lat,
            $lng
        );
        $weather = $this->httpGetJson($weatherUrl);
        if (!$weather || !isset($weather['current']['temperature_2m'])) {
            return null;
        }

        $airUrl = sprintf(
            'https://air-quality-api.open-meteo.com/v1/air-quality?latitude=%s&longitude=%s&current=european_aqi,pm2_5,pm10',
            $lat,
            $lng
        );
        $air = $this->httpGetJson($airUrl);
        $eaqi = isset($air['current']['european_aqi']) ? (float) $air['current']['european_aqi'] : 20.0;
        $aqiScale = self::europeanAqiToScale($eaqi);
        $aqiMeta = self::classifyAqi($aqiScale);

        $cur = $weather['current'];
        return [
            'available'     => true,
            'provider'      => 'Open-Meteo',
            'city'          => $this->defaultCity,
            'temperature_c' => round((float) $cur['temperature_2m'], 1),
            'feels_like_c'  => isset($cur['apparent_temperature']) ? round((float) $cur['apparent_temperature'], 1) : null,
            'humidity'      => isset($cur['relative_humidity_2m']) ? (int) $cur['relative_humidity_2m'] : null,
            'wind_kmh'      => isset($cur['wind_speed_10m']) ? round((float) $cur['wind_speed_10m'], 1) : null,
            'description'   => $this->wmoDescription((int) ($cur['weather_code'] ?? 0)),
            'aqi'           => $aqiScale,
            'aqi_label'     => $aqiMeta['label'],
            'aqi_color'     => $aqiMeta['color'],
            'pm25'          => isset($air['current']['pm2_5']) ? round((float) $air['current']['pm2_5'], 1) : null,
            'pm10'          => isset($air['current']['pm10']) ? round((float) $air['current']['pm10'], 1) : null,
            'updated_at'    => date('H:i'),
        ];
    }

    /**
     * Calcula o centroide geográfico médio das árvores catalogadas (fallback: São Paulo)
     *
     * @return array{0: float, 1: float}
     */
    private function resolveInventoryCentroid(): array
    {
        try {
            $db = Database::getConnection();
            $row = $db->query("SELECT AVG(latitude) AS lat, AVG(longitude) AS lng FROM trees")->fetch();
            if ($row && $row['lat'] !== null && $row['lng'] !== null) {
                return [(float) $row['lat'], (float) $row['lng']];
            }
        } catch (\Throwable) {
            // Fallback silencioso
        }
        return [-23.5505, -46.6333];
    }

    /**
     * Requisição GET JSON com timeout curto (4s) para nunca travar a aplicação
     */
    private function httpGetJson(string $url): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'GreenAir/5.0 (+https://github.com/ismapereira/green-air)',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($body) || $code < 200 || $code >= 300) {
            return null;
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function wmoDescription(int $code): string
    {
        return match (true) {
            $code === 0                  => 'Céu limpo',
            in_array($code, [1, 2], true) => 'Parcialmente nublado',
            $code === 3                  => 'Nublado',
            $code >= 45 && $code <= 48   => 'Neblina',
            $code >= 51 && $code <= 67   => 'Chuva leve a moderada',
            $code >= 80 && $code <= 82   => 'Pancadas de chuva',
            $code >= 95                  => 'Tempestade',
            default                      => 'Condições estáveis',
        };
    }
}
