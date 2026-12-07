<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\TreeSpecies;
use GreenAir\Services\SpeciesIdentificationService;

/**
 * SpeciesAiController — Endpoint JSON para sugestão assistida de espécie arbórea via foto
 * Rota protegida por autenticação, CSRF e RateLimitMiddleware ('rate:species_ai,15,3600,user')
 *
 * @package GreenAir\Controllers
 */
class SpeciesAiController extends Controller
{
    public function identify(Request $request): void
    {
        $file = $request->file('photo');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->json([
                'success' => false,
                'message' => 'Envie uma foto válida da árvore para solicitar sugestão de espécie.',
            ], 422);
        }

        if (($file['size'] ?? 0) > MAX_FILE_SIZE) {
            $this->json([
                'success' => false,
                'message' => 'A imagem excede o limite de 5 MB.',
            ], 422);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
            $this->json([
                'success' => false,
                'message' => 'Formato inválido. Utilize JPG, PNG ou WebP.',
            ], 422);
        }

        $catalog = (new TreeSpecies())->allSorted();
        $service = new SpeciesIdentificationService();
        $result = $service->identify($file['tmp_name'], (string) $mimeType, $catalog);

        $this->json($result, $result['success'] ? 200 : 502);
    }
}
