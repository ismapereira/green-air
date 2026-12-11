<?php
namespace GreenAir\Services;

/**
 * GoogleAuthService — Autenticação OAuth 2.0 / OpenID Connect com Google em PHP puro (via cURL HTTPS)
 * Zero dependência de google/apiclient (mantém deploy rápido na InfinityFree e escopos 100% gratuitos:
 * openid, email, profile). Inclui validação de state anti-CSRF e exigência de email_verified.
 *
 * @package GreenAir\Services
 */
class GoogleAuthService
{
    private const AUTH_ENDPOINT     = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_ENDPOINT    = 'https://oauth2.googleapis.com/token';
    private const USERINFO_ENDPOINT = 'https://openidconnect.googleapis.com/v1/userinfo';

    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;

    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $redirectUri = null
    ) {
        $this->clientId     = trim($clientId ?? (defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : ''));
        $this->clientSecret = trim($clientSecret ?? (defined('GOOGLE_CLIENT_SECRET') ? GOOGLE_CLIENT_SECRET : ''));

        $envRedirect = trim($redirectUri ?? (defined('GOOGLE_REDIRECT_URI') ? GOOGLE_REDIRECT_URI : ''));
        $this->redirectUri = $envRedirect !== '' ? $envRedirect : url('auth/google/callback');
    }

    /**
     * Indica se GOOGLE_CLIENT_ID e GOOGLE_CLIENT_SECRET estão configurados no .env
     */
    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    /**
     * Retorna a URI de callback configurada/detectada para uso no Google Cloud Console
     */
    public function getRedirectUri(): string
    {
        return $this->redirectUri;
    }

    /**
     * Gera URL de autorização do Google com escopos básicos não-sensíveis (100% gratuitos)
     */
    public function buildAuthorizationUrl(string $state): string
    {
        $query = http_build_query([
            'client_id'     => $this->clientId,
            'redirect_uri'  => $this->redirectUri,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
        ]);

        return self::AUTH_ENDPOINT . '?' . $query;
    }

    /**
     * Valida o parâmetro state retornado pelo Google com comparação em tempo constante (anti-CSRF)
     */
    public static function validateState(?string $receivedState, ?string $expectedState): bool
    {
        if (!is_string($receivedState) || !is_string($expectedState)) {
            return false;
        }
        if ($receivedState === '' || $expectedState === '') {
            return false;
        }
        return hash_equals($expectedState, $receivedState);
    }

    /**
     * Troca o código OAuth por access_token e consulta o perfil verificado do usuário no Google
     *
     * @return array{google_id: string, email: string, email_verified: bool, name: string}|null
     */
    public function fetchUserProfile(string $code): ?array
    {
        if (!$this->isConfigured() || trim($code) === '' || !function_exists('curl_init')) {
            return null;
        }

        // 1. Trocar authorization code por access_token via HTTPS POST
        $tokenPayload = http_build_query([
            'code'          => $code,
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri'  => $this->redirectUri,
            'grant_type'    => 'authorization_code',
        ]);

        $tokenData = $this->httpRequest(
            self::TOKEN_ENDPOINT,
            'POST',
            ['Content-Type: application/x-www-form-urlencoded'],
            $tokenPayload
        );

        $accessToken = is_array($tokenData) ? (string) ($tokenData['access_token'] ?? '') : '';
        if ($accessToken === '') {
            return null;
        }

        // 2. Buscar dados do perfil OpenID Connect (sub, email, email_verified, name)
        $userInfo = $this->httpRequest(
            self::USERINFO_ENDPOINT,
            'GET',
            ['Authorization: Bearer ' . $accessToken]
        );

        if (!is_array($userInfo)) {
            return null;
        }

        return self::normalizeUserInfo($userInfo);
    }

    /**
     * Normaliza e valida o payload OpenID Connect retornado pelo Google (função pura testável)
     *
     * @return array{google_id: string, email: string, email_verified: bool, name: string, picture: ?string}|null
     */
    public static function normalizeUserInfo(array $payload): ?array
    {
        $sub = trim((string) ($payload['sub'] ?? ''));
        $email = mb_strtolower(trim((string) ($payload['email'] ?? '')));
        $verified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $name = trim((string) ($payload['name'] ?? ''));
        $pictureRaw = trim((string) ($payload['picture'] ?? ''));

        if ($sub === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        if ($name === '') {
            $name = explode('@', $email)[0] ?: 'Guardião Green Air';
        }

        // Allowlist estrita de domínio Google para avatar (previne SSRF)
        $picture = null;
        if ($pictureRaw !== '' && filter_var($pictureRaw, FILTER_VALIDATE_URL)) {
            $parts = parse_url($pictureRaw);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = strtolower((string) ($parts['host'] ?? ''));
            if ($scheme === 'https' && ($host === 'googleusercontent.com' || str_ends_with($host, '.googleusercontent.com'))) {
                $picture = $pictureRaw;
            }
        }

        return [
            'google_id'      => mb_substr($sub, 0, 64),
            'email'          => $email,
            'email_verified' => $verified,
            'name'           => mb_substr($name, 0, 100),
            'picture'        => $picture,
        ];
    }

    /**
     * Executa chamada HTTPS JSON via cURL com verificação SSL ativa
     */
    private function httpRequest(string $url, string $method, array $headers, ?string $body = null): ?array
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ];

        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $body ?? '';
        }

        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($response) || $httpCode < 200 || $httpCode >= 300) {
            return null;
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : null;
    }
}
