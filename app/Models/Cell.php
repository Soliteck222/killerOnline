<?php

namespace App\Models;

use App\Services\CellGridService;
use Illuminate\Database\Eloquent\Model;

class Cell extends Model
{
    public function pois()
    {
        return \App\Models\PointOfInterest::where('cell_id', $this->id)
            ->where('is_active', true)
            ->where('is_hidden', false)
            ->get();
    }

    public function hiddenPois()
    {
        return \App\Models\PointOfInterest::where('cell_id', $this->id)
            ->where('is_active', true)
            ->where('is_hidden', true)
            ->get();
    }

    public static function getOrCreateFromLatLng(float $lat, float $lng, int $sizeM = 200): self
    {
        $service = app(CellGridService::class);

        $gridData = $service->latLngToCell($lat, $lng, $sizeM);

        $gridX = $gridData['grid_x'];
        $gridY = $gridData['grid_y'];
        $latStep = $gridData['lat_step'];
        $lngStep = $gridData['lng_step'];
        $cellKey = $gridData['cell_key'];

        $existing = self::where('cell_key', $cellKey)->first();

        if ($existing) {
            return $existing;
        }

        $bounds = $service->getCellBounds($gridX, $gridY, $latStep, $lngStep);

        $cell = new self();
        $cell->cell_key = $cellKey;
        $cell->grid_x = $gridX;
        $cell->grid_y = $gridY;
        $cell->size_m = $sizeM;
        $cell->center_lat = $bounds['center_lat'];
        $cell->center_lng = $bounds['center_lng'];
        $cell->min_lat = $bounds['min_lat'];
        $cell->max_lat = $bounds['max_lat'];
        $cell->min_lng = $bounds['min_lng'];
        $cell->max_lng = $bounds['max_lng'];

        $cell->save();

        return $cell;
    }
}

