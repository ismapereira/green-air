<?php
namespace GreenAir\Models;

/**
 * EmailVerification — Tokens criptográficos de uso único (SHA-256, TTL 24h) para confirmação de e-mail
 * Degrada graciosamente caso a tabela email_verifications ainda não tenha sido migrada
 *
 * @package GreenAir\Models
 */
class EmailVerification extends Model
{
    protected string $table = 'email_verifications';
    protected array $fillable = ['user_id', 'token_hash', 'expires_at'];

    private static ?bool $tableAvailable = null;

    /**
     * Verifica se a tabela email_verifications existe no banco atual
     */
    public function isAvailable(): bool
    {
        if (self::$tableAvailable !== null) {
            return self::$tableAvailable;
        }
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'email_verifications'");
            self::$tableAvailable = (bool) $stmt->fetchColumn();
        } catch (\Throwable) {
            self::$tableAvailable = false;
        }
        return self::$tableAvailable;
    }

    /**
     * Calcula o hash SHA-256 do token puro (armazenado no banco em vez do texto plano)
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', trim($plainToken));
    }

    /**
     * Cria um novo token de confirmação de e-mail válido por 24 horas (invalida anteriores do mesmo usuário)
     */
    public function createToken(int $userId, int $ttlHours = 24): ?string
    {
        if (!$this->isAvailable() || $userId <= 0) {
            return null;
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = self::hashToken($plainToken);
        $expiresAt = date('Y-m-d H:i:s', time() + max(1, $ttlHours) * 3600);

        $this->execute("DELETE FROM email_verifications WHERE user_id = :u", ['u' => $userId]);
        $this->execute(
            "INSERT INTO email_verifications (user_id, token_hash, expires_at) VALUES (:u, :h, :e)",
            ['u' => $userId, 'h' => $tokenHash, 'e' => $expiresAt]
        );

        return $plainToken;
    }

    /**
     * Valida e consome (uso único) um token de confirmação, retornando o user_id associado
     */
    public function consumeValidToken(string $plainToken): ?int
    {
        if (!$this->isAvailable() || trim($plainToken) === '') {
            return null;
        }

        $hash = self::hashToken($plainToken);
        $row = $this->fetchOne(
            "SELECT id, user_id FROM email_verifications
             WHERE token_hash = :h AND expires_at > NOW()
             LIMIT 1",
            ['h' => $hash]
        );

        if (!$row) {
            return null;
        }

        $userId = (int) $row['user_id'];
        $this->execute("DELETE FROM email_verifications WHERE user_id = :u", ['u' => $userId]);
        return $userId;
    }

    /**
     * Remove tokens vencidos
     */
    public function purgeExpired(): void
    {
        if ($this->isAvailable()) {
            $this->execute("DELETE FROM email_verifications WHERE expires_at <= NOW()");
        }
    }
}
