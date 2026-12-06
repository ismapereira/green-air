<?php
namespace GreenAir\Services;

/**
 * MailService — Cliente SMTP leve em PHP 8.2 (sem dependências externas)
 * Suporta STARTTLS (587) e SSL (465) via variáveis MAIL_* do .env.
 * Em ambiente de desenvolvimento sem SMTP configurado, grava preview seguro em storage/logs/mail_preview.log.
 *
 * @package GreenAir\Services
 */
class MailService
{
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $fromEmail;
    private string $fromName;
    private string $encryption;
    private int $timeout = 20;

    public function __construct()
    {
        $this->host       = trim((string) env('MAIL_HOST', 'smtp.gmail.com'));
        $this->port       = (int) env('MAIL_PORT', '587');
        $this->username   = trim((string) env('MAIL_USERNAME', ''));
        $this->password   = (string) env('MAIL_PASSWORD', '');
        $this->fromEmail  = trim((string) env('MAIL_FROM_ADDRESS', $this->username));
        $this->fromName   = trim((string) env('MAIL_FROM_NAME', 'Green Air'));
        $this->encryption = strtolower(trim((string) env('MAIL_ENCRYPTION', 'tls')));
    }

    /**
     * Verifica se as credenciais SMTP estão preenchidas no .env
     */
    public function isConfigured(): bool
    {
        return $this->host !== ''
            && $this->username !== ''
            && $this->password !== ''
            && filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Envia e-mail editorial de recuperação de senha
     */
    public function sendPasswordReset(string $toEmail, string $userName, string $resetUrl): bool
    {
        $safeName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $safeUrl  = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $subject = 'Redefinição de senha — Green Air';
        $textBody = "Olá, {$userName}!\n\n"
            . "Recebemos uma solicitação para redefinir a senha da sua conta no Green Air.\n"
            . "Acesse o link abaixo (válido por 60 minutos):\n{$resetUrl}\n\n"
            . "Se você não solicitou esta alteração, pode ignorar este e-mail com segurança.\n\n"
            . "— Equipe Green Air";

        $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#F9F8F4;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#151A17;">
  <div style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1px solid #E5E1D8;border-radius:16px;overflow:hidden;">
    <div style="background:#143627;padding:24px 28px;color:#F9F8F4;">
      <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#B0D6BF;">Green Air · Atlas Urbano</div>
      <h1 style="margin:8px 0 0;font-family:Georgia,serif;font-size:22px;font-weight:600;color:#FFFFFF;">Redefinição de Senha</h1>
    </div>
    <div style="padding:28px;">
      <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Olá, <strong>{$safeName}</strong>.</p>
      <p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#4A554E;">
        Recebemos um pedido para alterar a senha da sua conta no Green Air. Clique no botão abaixo para escolher uma nova senha. Este link expira em <strong>60 minutos</strong>.
      </p>
      <p style="margin:0 0 24px;">
        <a href="{$safeUrl}" style="display:inline-block;background:#143627;color:#FFFFFF;text-decoration:none;font-weight:600;font-size:14px;padding:12px 24px;border-radius:10px;">
          Redefinir minha senha
        </a>
      </p>
      <p style="margin:0;font-size:12px;line-height:1.5;color:#7F8B84;">
        Caso o botão não funcione, copie e cole este endereço no navegador:<br>
        <span style="word-break:break-all;color:#1B5036;">{$safeUrl}</span>
      </p>
    </div>
    <div style="border-top:1px solid #E5E1D8;padding:16px 28px;background:#F9F8F4;font-size:11px;color:#7F8B84;">
      Se você não fez esta solicitação, nenhuma alteração foi realizada na sua conta.
    </div>
  </div>
</body>
</html>
HTML;

        return $this->send($toEmail, $subject, $htmlBody, $textBody);
    }

    /**
     * Envia e-mail via SMTP ou grava preview local em desenvolvimento se SMTP não estiver configurado
     */
    public function send(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        $cleanTo = $this->sanitizeHeader($to);
        if (!filter_var($cleanTo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (!$this->isConfigured()) {
            // Fallback seguro em desenvolvimento local (XAMPP sem credenciais SMTP)
            if (env('APP_ENV', 'development') === 'development') {
                $this->writeDevPreview($cleanTo, $subject, $textBody ?: strip_tags($htmlBody));
                return true;
            }
            $this->logMessage('mail_errors.log', "SMTP não configurado para envio a {$cleanTo}");
            return false;
        }

        try {
            $socket = $this->connect();
            if (!$socket) {
                $this->logMessage('mail_errors.log', "Falha ao conectar em {$this->host}:{$this->port}");
                return false;
            }

            $this->readResponse($socket);
            $hostname = gethostname() ?: 'localhost';
            $this->command($socket, "EHLO {$hostname}");

            if ($this->encryption === 'tls' && $this->port === 587) {
                $this->command($socket, 'STARTTLS');
                $crypto = stream_socket_enable_crypto(
                    $socket,
                    true,
                    STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
                );
                if (!$crypto) {
                    fclose($socket);
                    $this->logMessage('mail_errors.log', 'Falha ao negociar STARTTLS.');
                    return false;
                }
                $this->command($socket, "EHLO {$hostname}");
            }

            $this->command($socket, 'AUTH LOGIN');
            $this->command($socket, base64_encode($this->username));
            $authResponse = $this->command($socket, base64_encode($this->password));

            if (!str_contains($authResponse, '235')) {
                fclose($socket);
                $this->logMessage('mail_errors.log', 'Falha na autenticação SMTP (verifique MAIL_USERNAME/MAIL_PASSWORD).');
                return false;
            }

            $this->command($socket, "MAIL FROM:<{$this->fromEmail}>");
            $this->command($socket, "RCPT TO:<{$cleanTo}>");
            $this->command($socket, 'DATA');

            $boundary = 'ga_' . bin2hex(random_bytes(12));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($this->sanitizeHeader($subject)) . '?=';
            $safeFromName = $this->sanitizeHeader($this->fromName);

            $headers  = "From: {$safeFromName} <{$this->fromEmail}>\r\n";
            $headers .= "To: <{$cleanTo}>\r\n";
            $headers .= "Subject: {$encodedSubject}\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n\r\n";

            $body  = "--{$boundary}\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($textBody ?: strip_tags($htmlBody))) . "\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";
            $body .= "--{$boundary}--\r\n.";

            $dataResponse = $this->command($socket, $headers . $body);
            $this->command($socket, 'QUIT');
            fclose($socket);

            return str_starts_with(trim($dataResponse), '250');
        } catch (\Throwable $e) {
            $this->logMessage('mail_errors.log', 'Exceção SMTP: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove CR/LF para prevenir SMTP Header Injection
     */
    public function sanitizeHeader(string $value): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $value));
    }

    private function connect()
    {
        $targetHost = $this->encryption === 'ssl' ? 'ssl://' . $this->host : $this->host;
        $isProd = env('APP_ENV', 'development') === 'production';

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => $isProd,
                'verify_peer_name'  => $isProd,
                'allow_self_signed' => !$isProd,
            ],
        ]);

        return @stream_socket_client(
            "{$targetHost}:{$this->port}",
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
    }

    private function command($socket, string $cmd): string
    {
        fwrite($socket, $cmd . "\r\n");
        return $this->readResponse($socket);
    }

    private function readResponse($socket): string
    {
        $response = '';
        stream_set_timeout($socket, $this->timeout);
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    }

    private function writeDevPreview(string $to, string $subject, string $body): void
    {
        $entry = "========================================\n"
            . 'Data: ' . date('Y-m-d H:i:s') . "\n"
            . "Para: {$to}\n"
            . "Assunto: {$subject}\n"
            . "----------------------------------------\n"
            . "{$body}\n\n";
        $this->logMessage('mail_preview.log', $entry, false);
    }

    private function logMessage(string $file, string $message, bool $withTimestamp = true): void
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $line = $withTimestamp ? '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n" : $message;
        @file_put_contents($dir . '/' . $file, $line, FILE_APPEND | LOCK_EX);
    }
}
