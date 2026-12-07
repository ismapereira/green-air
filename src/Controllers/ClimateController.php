<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Services\ClimateService;

/**
 * ClimateController — API pública de Clima e Qualidade do Ar (/api/clima)
 *
 * @package GreenAir\Controllers
 */
class ClimateController extends Controller
{
    public function current(Request $request): void
    {
        $latRaw = $request->query('lat');
        $lngRaw = $request->query('lng');

        $lat = null;
        $lng = null;
        if (is_numeric($latRaw) && is_numeric($lngRaw)) {
            $latF = (float) $latRaw;
            $lngF = (float) $lngRaw;
            if ($latF >= -90.0 && $latF <= 90.0 && $lngF >= -180.0 && $lngF <= 180.0) {
                $lat = $latF;
                $lng = $lngF;
            }
        }

        $snapshot = (new ClimateService())->getSnapshot($lat, $lng);

        $this->json([
            'success' => true,
            'data'    => $snapshot,
        ]);
    }
}
