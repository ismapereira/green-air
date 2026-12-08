<?php
namespace GreenAir\Services;

/**
 * MailService — Envio transacional multi-driver em PHP 8.2 (sem dependências externas)
 * Suporta APIs HTTP (HTTPS porta 443 — ideal para InfinityFree gratuita):
 *   - Brevo (BREVO_API_KEY — 300 e-mails/dia grátis)
 *   - Resend (RESEND_API_KEY — 100 e-mails/dia grátis)
 *   - SMTP tradicional STARTTLS (587) / SSL (465)
 * Em desenvolvimento sem credenciais, grava preview seguro em storage/logs/mail_preview.log.
 *
 * @package GreenAir\Services
 */
class MailService
{
    private string $driver;
    private string $brevoApiKey;
    private string $resendApiKey;
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $fromEmail;
    private string $fromName;
    private string $encryption;
    private int $timeout = 20;

    public function __construct(?array $overrides = null)
    {
        $cfg = $overrides ?? [];
        $this->driver       = strtolower(trim((string) ($cfg['driver'] ?? env('MAIL_DRIVER', 'auto'))));
        $this->brevoApiKey  = trim((string) ($cfg['brevo_api_key'] ?? env('BREVO_API_KEY', '')));
        $this->resendApiKey = trim((string) ($cfg['resend_api_key'] ?? env('RESEND_API_KEY', '')));
        $this->host         = trim((string) ($cfg['host'] ?? env('MAIL_HOST', 'smtp.gmail.com')));
        $this->port         = (int) ($cfg['port'] ?? env('MAIL_PORT', '587'));
        $this->username     = trim((string) ($cfg['username'] ?? env('MAIL_USERNAME', '')));
        $this->password     = (string) ($cfg['password'] ?? env('MAIL_PASSWORD', ''));
        $this->fromEmail    = trim((string) ($cfg['from_email'] ?? env('MAIL_FROM_ADDRESS', $this->username)));
        $this->fromName     = trim((string) ($cfg['from_name'] ?? env('MAIL_FROM_NAME', 'Green Air')));
        $this->encryption   = strtolower(trim((string) ($cfg['encryption'] ?? env('MAIL_ENCRYPTION', 'tls'))));
    }

    /**
     * Resolve qual driver está efetivamente ativo no ambiente atual
     *
     * @return 'brevo'|'resend'|'smtp'|'preview'
     */
    public function activeDriver(): string
    {
        $hasValidFrom = filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL) !== false;

        if ($this->driver === 'brevo') {
            return ($this->brevoApiKey !== '' && $hasValidFrom) ? 'brevo' : 'preview';
        }
        if ($this->driver === 'resend') {
            return ($this->resendApiKey !== '' && $hasValidFrom) ? 'resend' : 'preview';
        }
        if ($this->driver === 'smtp') {
            return $this->isSmtpConfigured() ? 'smtp' : 'preview';
        }

        // Modo auto: prioriza APIs HTTP porta 443 (Brevo -> Resend) e depois SMTP
        if ($this->brevoApiKey !== '' && $hasValidFrom) {
            return 'brevo';
        }
        if ($this->resendApiKey !== '' && $hasValidFrom) {
            return 'resend';
        }
        if ($this->isSmtpConfigured()) {
            return 'smtp';
        }
        return 'preview';
    }

    /**
     * Verifica se há ao menos um driver de envio real configurado (Brevo, Resend ou SMTP)
     */
    public function isConfigured(): bool
    {
        return $this->activeDriver() !== 'preview';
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

        $htmlBody = $this->renderEditorialTemplate(
            'Redefinição de Senha',
            "Olá, <strong>{$safeName}</strong>.",
            'Recebemos um pedido para alterar a senha da sua conta no Green Air. Clique no botão abaixo para escolher uma nova senha. Este link expira em <strong>60 minutos</strong>.',
            'Redefinir minha senha',
            $safeUrl,
            'Se você não fez esta solicitação, nenhuma alteração foi realizada na sua conta.'
        );

        return $this->send($toEmail, $subject, $htmlBody, $textBody);
    }

    /**
     * Envia e-mail editorial de confirmação/verificação de endereço de e-mail
     */
    public function sendEmailVerification(string $toEmail, string $userName, string $verifyUrl): bool
    {
        $safeName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $safeUrl  = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

        $subject = 'Confirme seu e-mail — Green Air';
        $textBody = "Olá, {$userName}!\n\n"
            . "Bem-vindo ao Green Air! Confirme seu endereço de e-mail para proteger sua conta de guardião.\n"
            . "Acesse o link abaixo (válido por 24 horas):\n{$verifyUrl}\n\n"
            . "— Equipe Green Air";

        $htmlBody = $this->renderEditorialTemplate(
            'Confirme seu E-mail',
            "Bem-vindo ao atlas, <strong>{$safeName}</strong>!",
            'Clique no botão abaixo para confirmar seu endereço de e-mail e garantir a segurança da sua conta de guardião. Este link é válido por <strong>24 horas</strong>.',
            'Confirmar meu e-mail',
            $safeUrl,
            'Caso você não tenha criado uma conta no Green Air, basta ignorar esta mensagem.'
        );

        return $this->send($toEmail, $subject, $htmlBody, $textBody);
    }

    /**
     * Despacha o e-mail pelo driver ativo (Brevo HTTP, Resend HTTP, SMTP ou preview em dev)
     */
    public function send(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        $cleanTo = $this->sanitizeHeader($to);
        if (!filter_var($cleanTo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $cleanSubject = $this->sanitizeHeader($subject);
        $plainBody = $textBody !== '' ? $textBody : strip_tags($htmlBody);
        $driver = $this->activeDriver();

        if ($driver === 'preview') {
            if (env('APP_ENV', 'development') === 'development') {
                $this->writeDevPreview($cleanTo, $cleanSubject, $plainBody);
                return true;
            }
            $this->logMessage('mail_errors.log', "Nenhum driver de e-mail configurado para envio a {$cleanTo}");
            return false;
        }

        if ($driver === 'brevo') {
            return $this->sendViaBrevo($cleanTo, $cleanSubject, $htmlBody, $plainBody);
        }

        if ($driver === 'resend') {
            return $this->sendViaResend($cleanTo, $cleanSubject, $htmlBody, $plainBody);
        }

        return $this->sendViaSmtp($cleanTo, $cleanSubject, $htmlBody, $plainBody);
    }

    /**
     * Monta payload JSON compatível com Brevo Transactional Email API v3 (testável isoladamente)
     */
    public function buildBrevoPayload(string $to, string $subject, string $htmlBody, string $textBody): array
    {
        return [
            'sender' => [
                'name'  => $this->sanitizeHeader($this->fromName),
                'email' => $this->sanitizeHeader($this->fromEmail),
            ],
            'to' => [
                ['email' => $this->sanitizeHeader($to)],
            ],
            'subject'     => $this->sanitizeHeader($subject),
            'htmlContent' => $htmlBody,
            'textContent' => $textBody,
        ];
    }

    /**
     * Monta payload JSON compatível com Resend API (testável isoladamente)
     */
    public function buildResendPayload(string $to, string $subject, string $htmlBody, string $textBody): array
    {
        $safeFromName = $this->sanitizeHeader($this->fromName);
        $safeFromEmail = $this->sanitizeHeader($this->fromEmail);

        return [
            'from'    => "{$safeFromName} <{$safeFromEmail}>",
            'to'      => [$this->sanitizeHeader($to)],
            'subject' => $this->sanitizeHeader($subject),
            'html'    => $htmlBody,
            'text'    => $textBody,
        ];
    }

    /**
     * Remove CR/LF para prevenir SMTP/HTTP Header Injection
     */
    public function sanitizeHeader(string $value): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $value));
    }

    private function isSmtpConfigured(): bool
    {
        return $this->host !== ''
            && $this->username !== ''
            && $this->password !== ''
            && filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Envia via Brevo API HTTP (porta 443 — funciona em hospedagem compartilhada InfinityFree)
     */
    private function sendViaBrevo(string $to, string $subject, string $htmlBody, string $textBody): bool
    {
        $payload = $this->buildBrevoPayload($to, $subject, $htmlBody, $textBody);
        return $this->postJsonApi(
            'https://api.brevo.com/v3/smtp/email',
            [
                'api-key: ' . $this->brevoApiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            $payload,
            'Brevo'
        );
    }

    /**
     * Envia via Resend API HTTP (porta 443)
     */
    private function sendViaResend(string $to, string $subject, string $htmlBody, string $textBody): bool
    {
        $payload = $this->buildResendPayload($to, $subject, $htmlBody, $textBody);
        return $this->postJsonApi(
            'https://api.resend.com/emails',
            [
                'Authorization: Bearer ' . $this->resendApiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            $payload,
            'Resend'
        );
    }

    private function postJsonApi(string $url, array $headers, array $payload, string $provider): bool
    {
        if (!function_exists('curl_init')) {
            $this->logMessage('mail_errors.log', "cURL indisponível para envio via {$provider}.");
            return false;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        }

        $detail = $curlErr !== '' ? $curlErr : mb_substr((string) $response, 0, 260);
        $this->logMessage('mail_errors.log', "{$provider} HTTP {$httpCode}: {$detail}");
        return false;
    }

    /**
     * Envia via cliente SMTP nativo (STARTTLS 587 ou SSL 465)
     */
    private function sendViaSmtp(string $cleanTo, string $subject, string $htmlBody, string $textBody): bool
    {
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
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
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
            $body .= chunk_split(base64_encode($textBody)) . "\r\n";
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
     * Template HTML Editorial Botânico compartilhado entre recuperação de senha e confirmação de e-mail
     */
    private function renderEditorialTemplate(
        string $heading,
        string $greetingHtml,
        string $paragraphHtml,
        string $ctaLabel,
        string $safeUrl,
        string $footerNote
    ): string {
        return <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#F9F8F4;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#151A17;">
  <div style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1px solid #E5E1D8;border-radius:16px;overflow:hidden;">
    <div style="background:#143627;padding:24px 28px;color:#F9F8F4;">
      <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#B0D6BF;">Green Air · Atlas Urbano</div>
      <h1 style="margin:8px 0 0;font-family:Georgia,serif;font-size:22px;font-weight:600;color:#FFFFFF;">{$heading}</h1>
    </div>
    <div style="padding:28px;">
      <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">{$greetingHtml}</p>
      <p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#4A554E;">{$paragraphHtml}</p>
      <p style="margin:0 0 24px;">
        <a href="{$safeUrl}" style="display:inline-block;background:#143627;color:#FFFFFF;text-decoration:none;font-weight:600;font-size:14px;padding:12px 24px;border-radius:10px;">
          {$ctaLabel}
        </a>
      </p>
      <p style="margin:0;font-size:12px;line-height:1.5;color:#7F8B84;">
        Caso o botão não funcione, copie e cole este endereço no navegador:<br>
        <span style="word-break:break-all;color:#1B5036;">{$safeUrl}</span>
      </p>
    </div>
    <div style="border-top:1px solid #E5E1D8;padding:16px 28px;background:#F9F8F4;font-size:11px;color:#7F8B84;">
      {$footerNote}
    </div>
  </div>
</body>
</html>
HTML;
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
