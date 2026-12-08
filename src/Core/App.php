<?php
namespace GreenAir\Core;

use GreenAir\Models\Notification;

/**
 * App — Bootstrap da aplicação Green Air v4.0
 * Carrega rotas, executa middleware pipeline e despacha ao controller
 *
 * @package GreenAir\Core
 */
class App
{
    private Router $router;
    private Request $request;

    public function __construct()
    {
        $this->router = new Router();
        $this->request = new Request();
    }

    /**
     * Inicializa a aplicação: registra rotas, resolve URL e executa middlewares
     */
    public function run(): void
    {
        $this->loadRoutes();
        $route = $this->router->resolve($this->request);

        if ($route === null) {
            $this->handleNotFound();
            return;
        }

        foreach ($route['middlewares'] as $middleware) {
            $this->executeMiddleware($middleware);
        }

        $controllerClass = $route['controller'];
        $action = $route['action'];
        $params = $route['params'];

        if (!class_exists($controllerClass)) {
            $this->handleNotFound();
            return;
        }

        $controller = new $controllerClass();
        if (!method_exists($controller, $action)) {
            $this->handleNotFound();
            return;
        }

        $controller->$action($this->request, ...array_values($params));
    }

    /**
     * Carrega o mapa de rotas
     */
    private function loadRoutes(): void
    {
        $router = $this->router;
        require ROOT_PATH . '/routes/web.php';
    }

    /**
     * Executa um middleware pelo apelido registrado (suporta parâmetros via 'nome:arg1,arg2')
     */
    private function executeMiddleware(string $spec): void
    {
        $middlewares = [
            'csrf'     => \GreenAir\Middleware\CsrfMiddleware::class,
            'auth'     => \GreenAir\Middleware\AuthMiddleware::class,
            'admin'    => \GreenAir\Middleware\AdminMiddleware::class,
            'rate'     => \GreenAir\Middleware\RateLimitMiddleware::class,
            'verified' => \GreenAir\Middleware\VerifiedMiddleware::class,
        ];

        $name = $spec;
        $params = '';
        if (str_contains($spec, ':')) {
            [$name, $params] = explode(':', $spec, 2);
        }

        if (isset($middlewares[$name])) {
            $middleware = new $middlewares[$name]();
            if ($params !== '') {
                $middleware->handle($this->request, $params);
            } else {
                $middleware->handle($this->request);
            }
        }
    }

    /**
     * Exibe página 404 com layout completo ou retorna JSON para chamadas /api/
     */
    private function handleNotFound(): void
    {
        if ($this->request->wantsJson()) {
            Response::json([
                'success' => false,
                'message' => 'Recurso não encontrado.',
            ], 404);
        }

        http_response_code(404);
        $viewPath = VIEWS_PATH . '/errors/404.php';

        if (file_exists($viewPath)) {
            $pageTitle = '404 — Página não encontrada — Green Air';
            $currentUser = $_SESSION['user'] ?? null;
            $csrfToken = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
            $unreadNotifications = 0;
            $navbarNotifications = [];

            if (!empty($currentUser['id'])) {
                try {
                    $notifModel = new Notification();
                    $unreadNotifications = $notifModel->countUnread((int) $currentUser['id']);
                    $navbarNotifications = $notifModel->getUserNotifications((int) $currentUser['id'], 6, 0);
                } catch (\Throwable) {
                    // Falha silenciosa se banco estiver indisponível no 404
                }
            }

            ob_start();
            require $viewPath;
            $content = ob_get_clean();
            require VIEWS_PATH . '/layout/base.php';
        } else {
            echo '<h1>404 — Página não encontrada</h1>';
        }
    }
}
