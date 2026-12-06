<?php
/**
 * Conexão com o banco de dados via PDO
 * Padrão Singleton para reutilizar a mesma conexão
 * 
 * @package GreenAir
 */

class Database
{
    private static ?PDO $connection = null;

    /**
     * Retorna a conexão PDO (cria se não existir)
     * 
     * @return PDO Instância da conexão
     * @throws PDOException Se a conexão falhar
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $host = env('DB_HOST', 'localhost');
            $name = env('DB_NAME', 'green_air');
            $user = env('DB_USER', 'root');
            $pass = env('DB_PASS', '');

            $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

            self::$connection = new PDO($dsn, $user, $pass, [
                // Lançar exceções em erros SQL
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Retornar resultados como arrays associativos
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Desativar emulação de prepared statements (mais seguro)
                PDO::ATTR_EMULATE_PREPARES   => false,
                // Manter nomes das colunas como retornados pelo banco
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
        }

        return self::$connection;
    }

    /**
     * Executa um callback dentro de uma transação
     * Faz rollback automaticamente se uma exceção ocorrer
     * 
     * @param callable $callback Função a executar dentro da transação
     * @return mixed Retorno do callback
     * @throws \Throwable Re-lança a exceção após rollback
     */
    public static function transaction(callable $callback): mixed
    {
        $db = self::getConnection();
        $db->beginTransaction();

        try {
            $result = $callback($db);
            $db->commit();
            return $result;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
