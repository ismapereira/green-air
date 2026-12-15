<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\Notification;

/**
 * NotificationController — Central e API interativa de notificações do usuário
 *
 * @package GreenAir\Controllers
 */
class NotificationController extends Controller
{
    /**
     * Página da central de notificações (Ilha React NotificationsIsland)
     */
    public function index(Request $request): void
    {
        $user = $this->auth();
        $notifModel = new Notification();
        $userId = (int) $user['id'];

        $this->view('dashboard.notifications', [
            'pageTitle'     => 'Notificações — Green Air',
            'notifications' => $notifModel->getUserNotifications($userId, 50, 0),
            'unreadCount'   => $notifModel->countUnread($userId),
        ]);
    }

    /**
     * API JSON — Lista notificações recentes para o popover da Navbar
     */
    public function apiList(Request $request): void
    {
        $user = $this->auth();
        $notifModel = new Notification();
        $userId = (int) $user['id'];

        $items = $notifModel->getUserNotifications($userId, 15, 0);

        $this->json([
            'success' => true,
            'unread'  => $notifModel->countUnread($userId),
            'data'    => $items,
        ]);
    }

    /**
     * Marca uma notificação como lida (suporta AJAX JSON e form POST)
     */
    public function markRead(Request $request, string $id): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $notifModel = new Notification();
        $notifModel->markAsRead((int) $id, (int) $user['id']);

        if ($request->wantsJson()) {
            $this->json([
                'success' => true,
                'unread'  => $notifModel->countUnread((int) $user['id']),
            ]);
        }

        $this->redirect('notificacoes');
    }

    /**
     * Marca todas as notificações não lidas de um mesmo tipo como lidas (agrupamento em 1 clique)
     * POST /api/notificacoes/ler-tipo
     */
    public function markTypeRead(Request $request): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $type = trim((string) $request->input('type', ''));

        if ($type === '' || !preg_match('/^[a-zA-Z0-9_-]{1,50}$/', $type)) {
            $this->json(['success' => false, 'message' => 'Tipo de notificação inválido.'], 422);
        }

        $notifModel = new Notification();
        $notifModel->markTypeAsRead((int) $user['id'], $type);

        $this->json([
            'success' => true,
            'type'    => $type,
            'unread'  => $notifModel->countUnread((int) $user['id']),
        ]);
    }

    /**
     * Marca todas as notificações como lidas (suporta AJAX JSON e form POST)
     */
    public function markAllRead(Request $request): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $notifModel = new Notification();
        $notifModel->markAllRead((int) $user['id']);

        if ($request->wantsJson()) {
            $this->json([
                'success' => true,
                'unread'  => 0,
            ]);
        }

        $_SESSION['flash_success'] = 'Todas as notificações foram marcadas como lidas.';
        $this->redirect('notificacoes');
    }
}
