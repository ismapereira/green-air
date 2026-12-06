<?php
namespace GreenAir\Core;

/**
 * Request — Encapsula e sanitiza dados da requisição HTTP
 * Suporta GET, POST, corpo JSON (Ilhas React/API) e method override (_method)
 *
 * @package GreenAir\Core
 */
class Request
{
    private array $get;
    private array $post;
    private array $files;
    private array $server;
    private array $cookies;
    private ?array $jsonBody = null;

    public function __construct()
    {
        $this->get     = $_GET;
        $this->post    = $_POST;
        $this->files   = $_FILES;
        $this->server  = $_SERVER;
        $this->cookies = $_COOKIE;
    }

    /**
     * Retorna o método HTTP efetivo (suporta _method em POST para PUT/PATCH/DELETE)
     */
    public function method(): string
    {
        $method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');

        if ($method === 'POST' && !empty($this->post['_method'])) {
            $override = strtoupper((string) $this->post['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }

        return $method;
    }

    /**
     * Retorna a URI bruta da requisição (sem query string)
     */
    public function uri(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        if (str_contains($uri, '?')) {
            $uri = strstr($uri, '?', true);
        }
        return $uri ?: '/';
    }

    /**
     * Retorna o caminho relativo da rota normalizado (sem BASE_PATH)
     */
    public function path(): string
    {
        $uri = $this->uri();
        if (defined('BASE_PATH') && BASE_PATH !== '' && str_starts_with($uri, BASE_PATH)) {
            $uri = substr($uri, strlen(BASE_PATH));
        }

        $uri = '/' . trim($uri, '/');
        return $uri === '/' ? '/' : rtrim($uri, '/');
    }

    /**
     * Retorna parâmetro da query string ($_GET)
     */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->get[$key] ?? $default;
    }

    /**
     * Retorna todos os parâmetros de query string ($_GET)
     */
    public function queries(): array
    {
        return $this->get;
    }

    /**
     * Decodifica corpo JSON quando enviado por chamadas fetch()/API
     */
    public function json(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }

        $contentType = $this->server['CONTENT_TYPE'] ?? $this->server['HTTP_CONTENT_TYPE'] ?? '';
        if (str_contains(strtolower($contentType), 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '[]', true);
            $this->jsonBody = is_array($decoded) ? $decoded : [];
        } else {
            $this->jsonBody = [];
        }

        return $this->jsonBody;
    }

    /**
     * Retorna parâmetro do corpo da requisição ($_POST ou JSON body)
     */
    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }

        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }

        return $default;
    }

    /**
     * Retorna todos os dados enviados no corpo (POST mesclado com JSON)
     */
    public function all(): array
    {
        return array_merge($this->json(), $this->post);
    }

    /**
     * Retorna dados de arquivo enviado ($_FILES)
     */
    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    /**
     * Retorna o IP real da conexão para rate limiting seguro
     * Evita confiar em X-Forwarded-For diretamente contra spoofing
     */
    public function ip(): string
    {
        $remote = $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
        return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
    }

    /**
     * Retorna um header HTTP da requisição
     */
    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? null;
    }

    /**
     * Verifica se a requisição espera resposta JSON (Accept ou rota /api/)
     */
    public function wantsJson(): bool
    {
        $accept = strtolower($this->server['HTTP_ACCEPT'] ?? '');
        $xrw = strtolower($this->header('X-Requested-With') ?? '');
        return str_contains($accept, 'application/json')
            || $xrw === 'xmlhttprequest'
            || str_starts_with($this->path(), '/api/');
    }
}
