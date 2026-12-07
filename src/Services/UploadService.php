<?php
namespace GreenAir\Services;

/**
 * UploadService — Gerencia upload seguro de imagens com sanitização completa de EXIF,
 * correção automática de orientação e geração de thumbnails WebP (400px) via PHP GD
 *
 * @package GreenAir\Services
 */
class UploadService
{
    private const MAX_MAIN_DIM  = 1600;
    private const MAX_THUMB_DIM = 400;

    /**
     * Faz upload seguro de uma imagem enviada via $_FILES
     *
     * @param array  $file          Dados do $_FILES
     * @param string $destination   Diretório de destino (ex.: UPLOAD_TREES)
     * @param string $prefix        Prefixo para o nome do arquivo
     * @param bool   $generateThumb Gera thumbnail WebP em <destination>/thumbs/
     * @return array{success: bool, filename?: string, thumb?: ?string, message?: string}
     */
    public function uploadImage(
        array $file,
        string $destination,
        string $prefix = 'img',
        bool $generateThumb = true
    ): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->errorResponse($this->uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        if (($file['size'] ?? 0) > MAX_FILE_SIZE) {
            $maxMb = MAX_FILE_SIZE / 1024 / 1024;
            return $this->errorResponse("Arquivo muito grande. Máximo: {$maxMb}MB.");
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return $this->errorResponse('Arquivo de upload inválido.');
        }

        return $this->processImageFile($file['tmp_name'], $destination, $prefix, $generateThumb, true);
    }

    /**
     * Valida MIME real, reprocessa via GD (removendo 100% dos metadados EXIF/IPTC/XMP),
     * redimensiona para no máximo 1600px e gera thumbnail WebP de 400px
     *
     * @return array{success: bool, filename?: string, thumb?: ?string, message?: string}
     */
    public function processImageFile(
        string $sourcePath,
        string $destination,
        string $prefix = 'img',
        bool $generateThumb = true,
        bool $isUploadedFile = false
    ): array {
        if (!is_file($sourcePath)) {
            return $this->errorResponse('Arquivo de origem não encontrado.');
        }

        // Validar tipo MIME real via finfo (nunca confia no Content-Type do cliente)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $sourcePath) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!is_string($mimeType) || !in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
            return $this->errorResponse('Tipo de arquivo não permitido. Use JPG, PNG ou WebP.');
        }

        if (!is_dir($destination)) {
            @mkdir($destination, 0755, true);
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'img';
        $baseId = $safePrefix . '_' . bin2hex(random_bytes(6)) . '_' . time();

        // Se GD estiver disponível, reencoda a imagem (remove EXIF privado + payload malicioso)
        if (extension_loaded('gd')) {
            $sourceImage = $this->createGdResource($sourcePath, $mimeType);
            if ($sourceImage === null) {
                return $this->errorResponse('Imagem corrompida ou formato não suportado.');
            }

            // Corrige orientação EXIF (celulares) ANTES de descartar os metadados EXIF
            if ($mimeType === 'image/jpeg' && function_exists('exif_read_data')) {
                $sourceImage = $this->applyExifOrientation($sourceImage, $sourcePath);
            }

            $mainImage = $this->resizeIfNeeded($sourceImage, self::MAX_MAIN_DIM);
            $extension = ($mimeType === 'image/png') ? 'png' : (($mimeType === 'image/webp' && function_exists('imagewebp')) ? 'webp' : 'jpg');
            $filename = $baseId . '.' . $extension;
            $fullPath = rtrim($destination, '/\\') . '/' . $filename;

            $saved = $this->saveGdImage($mainImage, $fullPath, $extension, 84);
            if ($mainImage !== $sourceImage) {
                imagedestroy($mainImage);
            }

            if (!$saved) {
                imagedestroy($sourceImage);
                return $this->errorResponse('Erro ao processar e salvar a imagem.');
            }

            $thumbRelative = null;
            if ($generateThumb) {
                $thumbRelative = $this->generateThumbnail($sourceImage, $destination, $baseId);
            }

            imagedestroy($sourceImage);

            return [
                'success'  => true,
                'filename' => $filename,
                'thumb'    => $thumbRelative,
            ];
        }

        // Fallback sem GD: move/copia diretamente preservando validação MIME
        $extension = match ($mimeType) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
        $filename = $baseId . '.' . $extension;
        $fullPath = rtrim($destination, '/\\') . '/' . $filename;

        $moved = $isUploadedFile ? move_uploaded_file($sourcePath, $fullPath) : copy($sourcePath, $fullPath);
        if (!$moved) {
            return $this->errorResponse('Erro ao salvar o arquivo. Tente novamente.');
        }

        return ['success' => true, 'filename' => $filename, 'thumb' => null];
    }

    /**
     * Remove a fotografia original e seu respectivo thumbnail WebP/JPG em disco
     */
    public function delete(string $filename, string $directory): bool
    {
        if (empty($filename)) {
            return false;
        }
        $safeName = basename($filename);
        $dir = rtrim($directory, '/\\');
        $path = $dir . '/' . $safeName;
        $deleted = false;

        if (is_file($path)) {
            $deleted = @unlink($path);
        }

        // Limpa também thumbnails correspondentes (WebP ou JPG)
        $stem = pathinfo($safeName, PATHINFO_FILENAME);
        foreach (['webp', 'jpg'] as $ext) {
            $thumbPath = $dir . '/thumbs/' . $stem . '.' . $ext;
            if (is_file($thumbPath)) {
                @unlink($thumbPath);
            }
        }

        return $deleted;
    }

    /**
     * Retorna o caminho relativo esperado para o thumbnail WebP de uma foto
     */
    public static function thumbnailRelativePath(string $filename): string
    {
        $stem = pathinfo(basename($filename), PATHINFO_FILENAME);
        return 'thumbs/' . $stem . '.webp';
    }

    /**
     * Gera thumbnail WebP (400px) para carregamento leve no mapa e catálogo
     */
    private function generateThumbnail(\GdImage $sourceImage, string $destination, string $baseId): ?string
    {
        $thumbDir = rtrim($destination, '/\\') . '/thumbs';
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0755, true);
        }

        $thumbImage = $this->resizeIfNeeded($sourceImage, self::MAX_THUMB_DIM);
        $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
        $thumbFile = $baseId . '.' . $ext;
        $thumbPath = $thumbDir . '/' . $thumbFile;

        $ok = $this->saveGdImage($thumbImage, $thumbPath, $ext, 78);
        if ($thumbImage !== $sourceImage) {
            imagedestroy($thumbImage);
        }

        return $ok ? 'thumbs/' . $thumbFile : null;
    }

    /**
     * Cria recurso GD a partir do MIME real
     */
    private function createGdResource(string $path, string $mime): ?\GdImage
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default      => false,
        };
        return $img instanceof \GdImage ? $img : null;
    }

    /**
     * Aplica rotação baseada no tag EXIF Orientation antes do reprocessamento que remove o EXIF
     */
    private function applyExifOrientation(\GdImage $image, string $sourcePath): \GdImage
    {
        try {
            $exif = @exif_read_data($sourcePath);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        } catch (\Throwable) {
            return $image;
        }

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => false,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);
            return $rotated;
        }

        return $image;
    }

    /**
     * Redimensiona proporcionalmente caso exceda a dimensão máxima informada
     */
    private function resizeIfNeeded(\GdImage $source, int $maxDim): \GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= $maxDim && $height <= $maxDim) {
            return $source;
        }

        if ($width >= $height) {
            $newW = $maxDim;
            $newH = max(1, (int) round(($height / $width) * $maxDim));
        } else {
            $newH = $maxDim;
            $newW = max(1, (int) round(($width / $height) * $maxDim));
        }

        $resized = imagecreatetruecolor($newW, $newH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);

        return $resized;
    }

    /**
     * Grava o recurso GD no formato alvo (sem quaisquer metadados EXIF)
     */
    private function saveGdImage(\GdImage $image, string $path, string $ext, int $quality): bool
    {
        return match ($ext) {
            'webp' => function_exists('imagewebp') && @imagewebp($image, $path, $quality),
            'png'  => @imagepng($image, $path, 6),
            default => @imagejpeg($image, $path, $quality),
        };
    }

    private function errorResponse(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }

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
