<?php

namespace App\Services;

class CellGridService
{
    /**
     * Convert latitude/longitude to a cell grid coordinate.
     */
    public function latLngToCell(float $lat, float $lng, int $sizeM = 200): array
    {
        $latStep = $sizeM / 111320;
        $lngStep = $sizeM / (111320 * \cos(\deg2rad($lat)));

        $gridY = \floor($lat / $latStep);
        $gridX = \floor($lng / $lngStep);

        $cellKey = "{$sizeM}:{$gridX}:{$gridY}";

        return [
            'grid_x'  => $gridX,
            'grid_y'  => $gridY,
            'lat_step'=> $latStep,
            'lng_step'=> $lngStep,
            'cell_key'=> $cellKey,
        ];
    }

    /**
     * Get the bounds and center of a cell.
     */
    public function getCellBounds(int $gridX, int $gridY, float $latStep, float $lngStep): array
    {
        $minLat = $gridY * $latStep;
        $maxLat = $minLat + $latStep;

        $minLng = $gridX * $lngStep;
        $maxLng = $minLng + $lngStep;

        $centerLat = ($minLat + $maxLat) / 2;
        $centerLng = ($minLng + $maxLng) / 2;

        return [
            'min_lat'    => $minLat,
            'max_lat'    => $maxLat,
            'min_lng'    => $minLng,
            'max_lng'    => $maxLng,
            'center_lat' => $centerLat,
            'center_lng' => $centerLng,
        ];
    }
}

