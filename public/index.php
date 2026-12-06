<?php
/**
 * Front Controller — Green Air v3.0
 * Todas as requisições passam por este arquivo
 * 
 * @package GreenAir
 */

// ============================================================
// 1. Carregar variáveis de ambiente
// ============================================================
require_once dirname(__DIR__) . '/config/env.php';

// ============================================================
// 2. Carregar configurações da aplicação
// ============================================================
require_once dirname(__DIR__) . '/config/app.php';

// ============================================================
// 3. Carregar conexão com banco de dados
// ============================================================
require_once dirname(__DIR__) . '/config/database.php';

// ============================================================
// 4. Autoload do Composer (PSR-4)
// ============================================================
require_once dirname(__DIR__) . '/vendor/autoload.php';

// ============================================================
// 5. Headers de segurança
// ============================================================
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ============================================================
// 6. Iniciar a aplicação
// ============================================================
$app = new \GreenAir\Core\App();
$app->run();
