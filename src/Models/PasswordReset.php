<?php
namespace GreenAir\Models;

/**
 * Model PasswordReset — Gestão segura de tokens de redefinição de senha
 * Armazena apenas o hash SHA-256 do token no banco com expiração de 60 minutos
 *
 * @package GreenAir\Models
 */
class PasswordReset extends Model
{
    protected string $table = 'password_resets';
    private const TOKEN_TTL_MINUTES = 60;

    /**
     * Gera um token criptograficamente seguro, grava seu hash no banco e retorna o token em texto plano
     */
    public function createToken(string $email): string
    {
        $normalized = mb_strtolower(trim($email));

        // Remove tokens antigos do mesmo e-mail (apenas 1 token ativo por conta)
        $this->deleteByEmail($normalized);

        $plainToken = bin2hex(random_bytes(32));
        $hashedToken = self::hashToken($plainToken);

        $this->execute(
            "INSERT INTO password_resets (email, token, created_at) VALUES (:email, :token, NOW())",
            [
                'email' => $normalized,
                'token' => $hashedToken,
            ]
        );

        return $plainToken;
    }

    /**
     * Valida um token recebido via URL e retorna o registro caso válido e dentro do prazo de 60 min
     */
    public function findValidToken(string $plainToken): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $plainToken)) {
            return null;
        }

        $hashedToken = self::hashToken($plainToken);

        return $this->fetchOne(
            "SELECT email, token, created_at
             FROM password_resets
             WHERE token = :token
               AND created_at >= DATE_SUB(NOW(), INTERVAL :ttl MINUTE)
             LIMIT 1",
            [
                'token' => $hashedToken,
                'ttl'   => self::TOKEN_TTL_MINUTES,
            ]
        );
    }

    /**
     * Remove todos os tokens associados a um e-mail (uso único após redefinição)
     */
    public function deleteByEmail(string $email): bool
    {
        return $this->execute(
            "DELETE FROM password_resets WHERE email = :email",
            ['email' => mb_strtolower(trim($email))]
        );
    }

    /**
     * Limpa tokens expirados antigos da tabela
     */
    public function purgeExpired(): bool
    {
        return $this->execute(
            "DELETE FROM password_resets WHERE created_at < DATE_SUB(NOW(), INTERVAL :ttl MINUTE)",
            ['ttl' => self::TOKEN_TTL_MINUTES]
        );
    }

    /**
     * Calcula o hash SHA-256 determinístico para comparação segura
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
