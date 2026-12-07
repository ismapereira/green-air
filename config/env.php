<?php
/**
 * Loader de variáveis de ambiente (.env)
 * Lê o arquivo .env na raiz do projeto e define as variáveis
 * 
 * @package GreenAir
 */

// Carregar o arquivo .env se existir
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Ignorar comentários
        $line = trim($line);
        if (str_starts_with($line, '#')) {
            continue;
        }

        // Separar chave=valor
        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remover aspas se existirem
            if (preg_match('/^"(.*)"$/', $value, $m)) {
                $value = $m[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $m)) {
                $value = $m[1];
            }

            // Definir apenas se não existir no ambiente (compatível com hosts que restringem putenv)
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                if (function_exists('putenv')) {
                    @putenv("{$key}={$value}");
                }
            }
        }
    }
}

/**
 * Retorna o valor de uma variável de ambiente
 * 
 * @param string $key Nome da variável
 * @param mixed $default Valor padrão caso a variável não exista
 * @return mixed
 */
function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    
    if ($value === false || $value === null) {
        return $default;
    }

    // Converter strings booleanas
    return match (strtolower($value)) {
        'true', '(true)'   => true,
        'false', '(false)' => false,
        'null', '(null)'   => null,
        default            => $value,
    };
}
