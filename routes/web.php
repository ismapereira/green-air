<?php
/**
 * Mapa de Rotas Web e API JSON — Green Air v5.1
 * Rotas de mutação (POST/PUT/PATCH/DELETE) recebem CsrfMiddleware automaticamente pelo Router
 *
 * @var \GreenAir\Core\Router $router
 */

use GreenAir\Controllers\HomeController;
use GreenAir\Controllers\PublicController;
use GreenAir\Controllers\MapController;
use GreenAir\Controllers\TreeController;
use GreenAir\Controllers\SpeciesController;
use GreenAir\Controllers\GuardianController;
use GreenAir\Controllers\AuthController;
use GreenAir\Controllers\DashboardController;
use GreenAir\Controllers\TreeCrudController;
use GreenAir\Controllers\NotificationController;
use GreenAir\Controllers\CommunityController;
use GreenAir\Controllers\ClimateController;
use GreenAir\Controllers\SpeciesAiController;
use GreenAir\Controllers\SeoController;
use GreenAir\Controllers\PwaController;
use GreenAir\Controllers\Admin\AdminDashboardController;
use GreenAir\Controllers\Admin\AdminAlertsController;
use GreenAir\Controllers\Admin\AdminUsersController;
use GreenAir\Controllers\Admin\AdminSuggestionsController;
use GreenAir\Controllers\Admin\AdminTreesController;
use GreenAir\Controllers\Admin\AdminSpeciesController;
use GreenAir\Controllers\Admin\AdminStatusController;
use GreenAir\Controllers\Admin\AdminAuditController;
use GreenAir\Controllers\Admin\AdminImportController;
use GreenAir\Controllers\Admin\AdminSystemController;

// ============================================================
// SEO Territorial & PWA (Modo Campo Offline-First)
// ============================================================
$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$router->get('/robots.txt', [SeoController::class, 'robots']);
$router->get('/manifest.webmanifest', [PwaController::class, 'manifest']);
$router->get('/sw.js', [PwaController::class, 'serviceWorker']);

// ============================================================
// Rotas Públicas — Editorial, Mapa, Catálogo, Guardiões, Dados Abertos
// ============================================================
$router->get('/', [HomeController::class, 'index']);
$router->get('/termos', [HomeController::class, 'terms']);
$router->get('/privacidade', [HomeController::class, 'privacy']);

$router->get('/mapa', [MapController::class, 'index']);
$router->get('/arvores', [TreeController::class, 'catalog']);
$router->get('/especies', [SpeciesController::class, 'index']);
$router->get('/especie/{id}', [SpeciesController::class, 'show']);
$router->get('/arvore/{id}', [TreeController::class, 'show']);
$router->get('/arvore/{id}/placa', [TreeController::class, 'plate']);
$router->get('/guardiao/{id}', [GuardianController::class, 'show']);
$router->get('/estatisticas', [PublicController::class, 'dashboard']);
$router->get('/estatisticas/relatorio', [PublicController::class, 'report']);
$router->get('/ranking', [DashboardController::class, 'ranking']);

// API Pública de Dados Abertos (JSON, CSV, GeoJSON, Clima/AQI)
$router->get('/api/mapa/arvores', [MapController::class, 'apiTrees']);
$router->get('/api/arvores/export', [MapController::class, 'export']);
$router->get('/api/estatisticas', [PublicController::class, 'apiStats']);
$router->get('/api/clima', [ClimateController::class, 'current']);

// ============================================================
// Autenticação, Google OAuth 2.0, Verificação de E-mail & Recuperação de Senha
// ============================================================
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/registro', [AuthController::class, 'registerForm']);
$router->post('/registro', [AuthController::class, 'register']);
$router->get('/auth/google', [AuthController::class, 'redirectToGoogle']);
$router->get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
$router->get('/verificar-email/{token}', [AuthController::class, 'verifyEmail']);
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
    // Painel, Perfil e Reenvio de Verificação de E-mail
    $router->get('/painel', [DashboardController::class, 'index']);
    $router->get('/perfil', [DashboardController::class, 'profileForm']);
    $router->post('/perfil', [DashboardController::class, 'updateProfile']);
    $router->post('/verificar-email/reenviar', [AuthController::class, 'resendVerification'], ['rate:verify_email,3,900,user']);

    // Estúdio de Árvores (CRUD + Sync Offline PWA + gate 'verified' opcional via .env)
    $router->get('/cadastrar-arvore', [TreeCrudController::class, 'create'], ['verified']);
    $router->post('/cadastrar-arvore', [TreeCrudController::class, 'store'], ['verified']);
    $router->get('/editar-arvore/{id}', [TreeCrudController::class, 'edit'], ['verified']);
    $router->post('/editar-arvore/{id}', [TreeCrudController::class, 'update'], ['verified']);
    $router->post('/excluir-arvore/{id}', [TreeCrudController::class, 'destroy']);

    // Identificação Assistida de Espécies por Foto (IA — Pl@ntNet / Gemini Vision)
    $router->post('/api/especies/identificar', [SpeciesAiController::class, 'identify'], ['rate:species_ai,15,3600,user']);

    // Monitoramento Colaborativo e Apadrinhamento de Árvores (API AJAX + RateLimitMiddleware)
    $router->post('/api/arvore/{id}/sugestao', [TreeController::class, 'storeSuggestion'], ['verified', 'rate:tree_suggestion,10,3600,user']);
    $router->post('/api/arvore/{id}/acompanhar', [TreeController::class, 'toggleFollow'], ['rate:tree_follow,30,3600,user']);

    // Gamificação & Conquistas
    $router->get('/badges', [DashboardController::class, 'badges']);

    // Notificações (Web + API AJAX + leitura em lote por tipo)
    $router->get('/notificacoes', [NotificationController::class, 'index']);
    $router->get('/api/notificacoes', [NotificationController::class, 'apiList']);
    $router->post('/api/notificacoes/ler/{id}', [NotificationController::class, 'markRead']);
    $router->post('/api/notificacoes/ler-tipo', [NotificationController::class, 'markTypeRead']);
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

    // Central de Alertas & Manejo Fitossanitário (Risco de Queda, Doentes, Poda)
    $router->get('/alertas', [AdminAlertsController::class, 'index']);
    $router->post('/alertas/{id}/acao', [AdminAlertsController::class, 'registerAction']);
    $router->get('/alertas/exportar', [AdminAlertsController::class, 'exportCsv']);

    // Usuários
    $router->get('/usuarios', [AdminUsersController::class, 'index']);
    $router->post('/usuarios/{id}/role', [AdminUsersController::class, 'updateRole']);

    // Moderação de Sugestões (Comunidade + Curadoria 1-clique de Espécies + Atualizações de Árvores)
    $router->get('/sugestoes', [AdminSuggestionsController::class, 'index']);
    $router->post('/sugestoes/{id}/status', [AdminSuggestionsController::class, 'updateStatus']);
    $router->post('/sugestoes/{id}/aprovar-especie', [AdminSuggestionsController::class, 'approveSpeciesProposal']);
    $router->post('/atualizacoes/{id}/revisar', [AdminSuggestionsController::class, 'reviewTreeUpdate']);

    // Árvores (Ativas, Lixeira Soft-Delete, Restauração e Exclusão Definitiva)
    $router->get('/arvores', [AdminTreesController::class, 'index']);
    $router->post('/arvores/{id}/excluir', [AdminTreesController::class, 'delete']);
    $router->post('/arvores/{id}/restaurar', [AdminTreesController::class, 'restore']);
    $router->post('/arvores/{id}/excluir-definitivo', [AdminTreesController::class, 'forceDelete']);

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

    // Importação em Lote (CSV / GeoJSON síncrono + lotes assíncronos AJAX para grandes bases)
    $router->get('/importar', [AdminImportController::class, 'index']);
    $router->post('/importar', [AdminImportController::class, 'process']);
    $router->post('/importar/lote', [AdminImportController::class, 'processBatch']);
    $router->get('/importar/modelo', [AdminImportController::class, 'sample']);

    // Trilha de Auditoria
    $router->get('/auditoria', [AdminAuditController::class, 'index']);

    // Diagnóstico & Manutenção do Sistema (sem SSH)
    $router->get('/sistema', [AdminSystemController::class, 'index']);
    $router->post('/sistema/migrar', [AdminSystemController::class, 'runMigrations']);
    $router->post('/sistema/limpar-cache', [AdminSystemController::class, 'clearCache']);
    $router->post('/sistema/gerar-thumbs', [AdminSystemController::class, 'generateThumbs']);
});
