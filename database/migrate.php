<?php
/**
 * Runner Idempotente de Migrations — Green Air v5.1
 * Executa todas as alterações aditivas no banco via MigrationService
 * Uso: php database/migrate.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use GreenAir\Services\MigrationService;

echo "Green Air — Executor de Migrations Aditivas\n";
echo str_repeat('-', 48) . "\n";

try {
    $service = new MigrationService();
    $results = $service->runAll();
    foreach ($results as $label => $status) {
        echo "  [OK] {$label}: {$status}\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "[ERRO] Falha ao executar migrations: " . $e->getMessage() . "\n");
    exit(1);
}

echo str_repeat('-', 48) . "\n";
echo "Migrations concluídas com sucesso!\n";
