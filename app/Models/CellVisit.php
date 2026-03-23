<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CellVisit extends Model
{
    public static function recordVisit(int $userId, float $lat, float $lng, int $sizeM = 200): self
    {
        $cell = Cell::getOrCreateFromLatLng($lat, $lng, $sizeM);

        $visit = new self();
        $visit->user_id = $userId;
        $visit->cell_id = $cell->id;
        $visit->lat = $lat;
        $visit->lng = $lng;
        $visit->visited_at = now();
        $visit->source = 'gps';
        $visit->save();

        return $visit;
    }
}

