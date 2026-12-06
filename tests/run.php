<?php
declare(strict_types=1);

/**
 * Runner da Suíte de Testes Automatizados — Green Air v4.1
 * Execução: php tests/run.php (ou composer test / npm test)
 */

$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/Desenvolvimentos/green-air/public/index.php';

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;

    public function test(string $name, callable $fn): void
    {
        try {
            $fn($this);
            $this->passed++;
            echo "  [OK] {$name}\n";
        } catch (Throwable $e) {
            $this->failed++;
            echo "  [FAIL] {$name}\n";
            echo "         -> {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})\n";
        }
    }

    public function assertTrue(bool $condition, string $message = 'Esperado true'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function assertFalse(bool $condition, string $message = 'Esperado false'): void
    {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    public function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $expStr = var_export($expected, true);
            $actStr = var_export($actual, true);
            throw new RuntimeException($message ?: "Esperado {$expStr}, recebido {$actStr}");
        }
    }

    public function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException($message ?: "Texto esperado não encontrado: '{$needle}'");
        }
    }

    public function assertNotContains(string $needle, string $haystack, string $message = ''): void
    {
        if (str_contains($haystack, $needle)) {
            throw new RuntimeException($message ?: "Texto proibido encontrado: '{$needle}'");
        }
    }

    public function summary(): int
    {
        $total = $this->passed + $this->failed;
        echo "\n==================================================\n";
        echo "Green Air Test Suite: {$this->passed}/{$total} passaram";
        if ($this->failed > 0) {
            echo " ({$this->failed} falharam)";
        }
        echo "\n==================================================\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$runner = new TestRunner();

$testFiles = glob(__DIR__ . '/Unit/*Test.php') ?: [];
sort($testFiles);

foreach ($testFiles as $file) {
    echo "\n" . basename($file, '.php') . "\n";
    require $file;
}

exit($runner->summary());
