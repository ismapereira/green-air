<?php
namespace GreenAir\Core;

/**
 * Router — Resolve URLs para controllers com suporte a verbos REST,
 * parâmetros dinâmicos ({id}), agrupamento por prefixo e middlewares
 *
 * @package GreenAir\Core
 */
class Router
{
    /** @var array<int, array> Rotas registradas */
    private array $routes = [];

    /** @var string[] Middlewares herdados do grupo atual */
    private array $groupMiddlewares = [];

    /** @var string Prefixo de caminho do grupo atual */
    private string $groupPrefix = '';

    public function get(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    public function patch(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('PATCH', $path, $handler, $middlewares);
    }

    public function delete(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    /**
     * Agrupa rotas com prefixo e middlewares compartilhados
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddlewares = $this->groupMiddlewares;

        $this->groupPrefix .= $options['prefix'] ?? '';
        $this->groupMiddlewares = array_merge(
            $this->groupMiddlewares,
            $options['middleware'] ?? []
        );

        $callback($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddlewares = $previousMiddlewares;
    }

    /**
     * Resolve a rota correspondente à requisição atual
     */
    public function resolve(Request $request): ?array
    {
        $method = $request->method();
        $uri = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->matchRoute($route['path'], $uri);
            if ($params !== false) {
                return [
                    'controller'  => $route['controller'],
                    'action'      => $route['action'],
                    'params'      => $params,
                    'middlewares' => $route['middlewares'],
                ];
            }
        }

        return null;
    }

    private function addRoute(string $method, string $path, array $handler, array $middlewares): void
    {
        $fullPath = '/' . trim($this->groupPrefix . $path, '/');
        if ($fullPath !== '/') {
            $fullPath = rtrim($fullPath, '/');
        }

        $allMiddlewares = array_values(array_unique(array_merge($this->groupMiddlewares, $middlewares)));

        // Injeta proteção CSRF automaticamente em todas as rotas de mutação
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !in_array('csrf', $allMiddlewares, true)) {
            array_unshift($allMiddlewares, 'csrf');
        }

        $this->routes[] = [
            'method'      => $method,
            'path'        => $fullPath,
            'controller'  => $handler[0],
            'action'      => $handler[1],
            'middlewares' => $allMiddlewares,
        ];
    }

    private function matchRoute(string $routePath, string $uri): array|false
    {
        if ($routePath === $uri) {
            return [];
        }

        $pattern = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $routePath);
        $pattern = '#^' . $pattern . '$#';

        if (preg_match($pattern, $uri, $matches)) {
            return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        }

        return false;
    }
}
