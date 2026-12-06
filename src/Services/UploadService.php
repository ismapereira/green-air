<?php
namespace GreenAir\Services;

/**
 * UploadService — Gerencia upload seguro de imagens
 * Validação de tipo, tamanho, redimensionamento e nomeação única
 * 
 * @package GreenAir\Services
 */
class UploadService
{
    /**
     * Faz upload de uma imagem de forma segura
     * 
     * @param array $file Dados do $_FILES
     * @param string $destination Diretório de destino (ex: UPLOAD_TREES)
     * @param string $prefix Prefixo para o nome do arquivo
     * @return array ['success' => bool, 'filename' => ?string, 'message' => ?string]
     */
    public function uploadImage(array $file, string $destination, string $prefix = 'img'): array
    {
        // Verificar se houve erro no upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->errorResponse($this->uploadErrorMessage($file['error']));
        }

        // Validar tamanho
        if ($file['size'] > MAX_FILE_SIZE) {
            $maxMb = MAX_FILE_SIZE / 1024 / 1024;
            return $this->errorResponse("Arquivo muito grande. Máximo: {$maxMb}MB.");
        }

        // Validar tipo MIME real (não confia no Content-Type enviado)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
            return $this->errorResponse('Tipo de arquivo não permitido. Use JPG, PNG ou WebP.');
        }

        // Gerar nome único
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
        $filename = $prefix . '_' . uniqid() . '_' . time() . '.' . $extension;

        // Criar diretório se não existir
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        // Mover arquivo
        $fullPath = $destination . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            return $this->errorResponse('Erro ao salvar o arquivo. Tente novamente.');
        }

        return ['success' => true, 'filename' => $filename];
    }

    /**
     * Remove um arquivo de upload antigo
     * 
     * @param string $filename Nome do arquivo
     * @param string $directory Diretório
     * @return bool Sucesso
     */
    public function delete(string $filename, string $directory): bool
    {
        if (empty($filename)) return false;
        $path = $directory . '/' . $filename;
        if (file_exists($path)) {
            return unlink($path);
        }
        return false;
    }

    /**
     * Retorna resposta de erro padronizada
     */
    private function errorResponse(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }

    /**
     * Traduz códigos de erro do PHP para mensagens legíveis
     */
    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE   => 'O arquivo excede o limite do servidor.',
            UPLOAD_ERR_FORM_SIZE  => 'O arquivo excede o limite do formulário.',
            UPLOAD_ERR_PARTIAL    => 'Upload incompleto. Tente novamente.',
            UPLOAD_ERR_NO_FILE    => 'Nenhum arquivo enviado.',
            UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário ausente.',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao gravar arquivo no disco.',
            default               => 'Erro desconhecido no upload.',
        };
    }
}
