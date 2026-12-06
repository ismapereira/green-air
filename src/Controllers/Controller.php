<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Core\Response;
use GreenAir\Models\Notification;

/**
 * Controller base — Métodos compartilhados por todos os controllers MVC e API
 * Suporta escolha de layout ('base' ou 'admin'), injeção segura de sessão, CSRF e notificações
 *
 * @package GreenAir\Controllers
 */
class Controller
{
    /**
     * Renderiza uma view dentro do layout especificado ('base' ou 'admin')
     *
     * @param string $view Caminho da view com pontos (ex: 'home.index')
     * @param array  $data Dados disponibilizados à view
     * @param string $layout Layout em resources/views/layout/ ('base' ou 'admin')
     */
    protected function view(string $view, array $data = [], string $layout = 'base'): void
    {
        $data['csrfToken'] = $this->csrfToken();
        $data['currentUser'] = $_SESSION['user'] ?? null;

        // Dados de notificações para a barra de navegação (somente logado)
        if (isset($_SESSION['user']['id'])) {
            $notifModel = new Notification();
            $uid = (int) $_SESSION['user']['id'];
            $data['unreadNotifications'] = $notifModel->countUnread($uid);
            $data['navbarNotifications'] = $notifModel->getUserNotifications($uid, 6, 0);
        } else {
            $data['unreadNotifications'] = 0;
            $data['navbarNotifications'] = [];
        }

        // Mensagens flash consumidas uma única vez
        if (isset($_SESSION['flash_success'])) {
            $data['flashSuccess'] = $_SESSION['flash_success'];
            unset($_SESSION['flash_success']);
        }
        if (isset($_SESSION['flash_error'])) {
            $data['flashError'] = $_SESSION['flash_error'];
            unset($_SESSION['flash_error']);
        }

        extract($data);

        $viewPath = VIEWS_PATH . '/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewPath)) {
            http_response_code(500);
            echo 'View não encontrada: ' . e($view);
            return;
        }

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if (!isset($skipLayout) || !$skipLayout) {
            $layoutPath = VIEWS_PATH . '/layout/' . $layout . '.php';
            require file_exists($layoutPath) ? $layoutPath : VIEWS_PATH . '/layout/base.php';
        } else {
            echo $content;
        }
    }

    /**
     * Redireciona para uma rota ou URL interna
     */
    protected function redirect(string $url, int $code = 302): void
    {
        Response::redirect($url, $code);
    }

    /**
     * Retorna resposta JSON padronizada
     */
    protected function json(mixed $data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    /**
     * Retorna os dados do usuário autenticado na sessão ou null
     */
    protected function auth(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Gera ou retorna o token CSRF da sessão atual
     */
    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validação explícita de CSRF (camada extra de defesa em profundidade)
     */
    protected function validateCsrf(): void
    {
        $token = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
        if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
            http_response_code(403);
            echo 'Token CSRF inválido. Recarregue a página e tente novamente.';
            exit;
        }
    }
}
