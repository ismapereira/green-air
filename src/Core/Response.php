<?php
namespace GreenAir\Core;

/**
 * Response — Helpers padronizados para respostas HTTP (JSON, Redirect, Download, Erro)
 *
 * @package GreenAir\Core
 */
class Response
{
    /**
     * Retorna resposta JSON com status HTTP adequado
     */
    public static function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Envia arquivo para download direto (ex: CSV ou GeoJSON de dados abertos)
     */
    public static function download(string $content, string $filename, string $contentType): void
    {
        // Sanitiza o nome do arquivo contra header injection
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?: 'export.txt';

        http_response_code(200);
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $content;
        exit;
    }

    /**
     * Redireciona para outra URL respeitando BASE_PATH (XAMPP/subdiretório)
     */
    public static function redirect(string $url, int $status = 302): void
    {
        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            // Impede redirecionamento aberto via protocol-relative URL (//evil.com)
            if (str_starts_with($url, '//')) {
                $url = '/';
            }

            if (BASE_PATH !== '' && str_starts_with($url, BASE_PATH)) {
                $target = $url;
            } else {
                $target = BASE_PATH . '/' . ltrim($url, '/');
            }
            $url = $target;
        }

        header('Location: ' . $url, true, $status);
        exit;
    }

    /**
     * Retorna erro HTTP com status e mensagem escapada
     */
    public static function error(int $status, string $message = ''): void
    {
        http_response_code($status);
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        exit;
    }
}
