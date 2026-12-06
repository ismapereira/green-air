<?php
/**
 * Mapa de Rotas Web e API JSON — Green Air v4.0
 * Rotas de mutação (POST/PUT/PATCH/DELETE) recebem CsrfMiddleware automaticamente pelo Router
 *
 * @var \GreenAir\Core\Router $router
 */

use GreenAir\Controllers\HomeController;
use GreenAir\Controllers\PublicController;
use GreenAir\Controllers\MapController;
use GreenAir\Controllers\TreeController;
use GreenAir\Controllers\AuthController;
use GreenAir\Controllers\DashboardController;
use GreenAir\Controllers\TreeCrudController;
use GreenAir\Controllers\NotificationController;
use GreenAir\Controllers\CommunityController;
use GreenAir\Controllers\Admin\AdminDashboardController;
use GreenAir\Controllers\Admin\AdminUsersController;
use GreenAir\Controllers\Admin\AdminSuggestionsController;
use GreenAir\Controllers\Admin\AdminTreesController;
use GreenAir\Controllers\Admin\AdminSpeciesController;
use GreenAir\Controllers\Admin\AdminStatusController;

// ============================================================
// Rotas Públicas — Editorial, Mapa, Catálogo, Dados Abertos
// ============================================================
$router->get('/', [HomeController::class, 'index']);
$router->get('/termos', [HomeController::class, 'terms']);
$router->get('/privacidade', [HomeController::class, 'privacy']);

$router->get('/mapa', [MapController::class, 'index']);
$router->get('/arvores', [TreeController::class, 'catalog']);
$router->get('/arvore/{id}', [TreeController::class, 'show']);
$router->get('/estatisticas', [PublicController::class, 'dashboard']);
$router->get('/ranking', [DashboardController::class, 'ranking']);

// API Pública de Dados Abertos (JSON, CSV, GeoJSON)
$router->get('/api/mapa/arvores', [MapController::class, 'apiTrees']);
$router->get('/api/arvores/export', [MapController::class, 'export']);
$router->get('/api/estatisticas', [PublicController::class, 'apiStats']);

// ============================================================
// Autenticação & Recuperação de Senha (SMTP)
// ============================================================
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/registro', [AuthController::class, 'registerForm']);
$router->post('/registro', [AuthController::class, 'register']);
$router->get('/esqueci-senha', [AuthController::class, 'forgotForm']);
$router->post('/esqueci-senha', [AuthController::class, 'sendResetLink']);
$router->get('/redefinir-senha/{token}', [AuthController::class, 'resetForm']);
$router->post('/redefinir-senha/{token}', [AuthController::class, 'resetPassword']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->post('/logout', [AuthController::class, 'logout']);

// ============================================================
// Rotas Autenticadas (AuthMiddleware)
// ============================================================
$router->group(['middleware' => ['auth']], function ($router) {
    // Painel e Perfil
    $router->get('/painel', [DashboardController::class, 'index']);
    $router->get('/perfil', [DashboardController::class, 'profileForm']);
    $router->post('/perfil', [DashboardController::class, 'updateProfile']);

    // Estúdio de Árvores (CRUD)
    $router->get('/cadastrar-arvore', [TreeCrudController::class, 'create']);
    $router->post('/cadastrar-arvore', [TreeCrudController::class, 'store']);
    $router->get('/editar-arvore/{id}', [TreeCrudController::class, 'edit']);
    $router->post('/editar-arvore/{id}', [TreeCrudController::class, 'update']);
    $router->post('/excluir-arvore/{id}', [TreeCrudController::class, 'destroy']);

    // Sugestão colaborativa de atualização em árvore existente (API AJAX)
    $router->post('/api/arvore/{id}/sugestao', [TreeController::class, 'storeSuggestion']);

    // Gamificação & Conquistas
    $router->get('/badges', [DashboardController::class, 'badges']);

    // Notificações (Web + API AJAX)
    $router->get('/notificacoes', [NotificationController::class, 'index']);
    $router->get('/api/notificacoes', [NotificationController::class, 'apiList']);
    $router->post('/api/notificacoes/ler/{id}', [NotificationController::class, 'markRead']);
    $router->post('/api/notificacoes/ler-todas', [NotificationController::class, 'markAllRead']);
    $router->post('/notificacoes/ler/{id}', [NotificationController::class, 'markRead']);
    $router->post('/notificacoes/ler-todas', [NotificationController::class, 'markAllRead']);

    // Comunidade e Sugestões
    $router->get('/comunidade/sugestoes', [CommunityController::class, 'suggestions']);
    $router->get('/comunidade/sugestao', [CommunityController::class, 'createSuggestion']);
    $router->post('/comunidade/sugestao', [CommunityController::class, 'storeSuggestion']);
});

// ============================================================
// Painel Administrativo Unificado (Auth + AdminMiddleware)
// ============================================================
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function ($router) {
    $router->get('', [AdminDashboardController::class, 'index']);

    // Usuários
    $router->get('/usuarios', [AdminUsersController::class, 'index']);
    $router->post('/usuarios/{id}/role', [AdminUsersController::class, 'updateRole']);

    // Moderação de Sugestões (Comunidade + Atualizações de Árvores)
    $router->get('/sugestoes', [AdminSuggestionsController::class, 'index']);
    $router->post('/sugestoes/{id}/status', [AdminSuggestionsController::class, 'updateStatus']);
    $router->post('/atualizacoes/{id}/revisar', [AdminSuggestionsController::class, 'reviewTreeUpdate']);

    // Árvores
    $router->get('/arvores', [AdminTreesController::class, 'index']);
    $router->post('/arvores/{id}/excluir', [AdminTreesController::class, 'delete']);

    // Espécies Botânicas
    $router->get('/especies', [AdminSpeciesController::class, 'index']);
    $router->post('/especies', [AdminSpeciesController::class, 'store']);
    $router->post('/especies/{id}/editar', [AdminSpeciesController::class, 'update']);
    $router->post('/especies/{id}/excluir', [AdminSpeciesController::class, 'delete']);

    // Status de Conservação
    $router->get('/status', [AdminStatusController::class, 'index']);
    $router->post('/status', [AdminStatusController::class, 'store']);
    $router->post('/status/{id}/editar', [AdminStatusController::class, 'update']);
    $router->post('/status/{id}/excluir', [AdminStatusController::class, 'delete']);
});
