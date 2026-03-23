<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointOfInterest extends Model
{
    protected $table = 'points_of_interest';

    protected $casts = [
        'is_active' => 'boolean',
        'is_hidden' => 'boolean',
    ];

    /**
     * Devuelve un rol contextual simple para el POI según territorio.
     */
    public function getContextualRole(bool $isEnemyTerritory, bool $isFriendlyTerritory): string
    {
        $type = (string) ($this->type ?? '');

        if ($this->is_hidden) {
            return 'hidden_cache';
        }

        if ($isEnemyTerritory) {
            if (in_array($type, ['sabotage_point', 'dead_drop', 'hostile_intel', 'intel_drop'], true)) {
                return $type;
            }

            return 'sabotage_point';
        }

        if ($isFriendlyTerritory) {
            if (in_array($type, ['secure_cache', 'relay_node', 'control_node', 'intel_drop'], true)) {
                return $type;
            }

            return 'secure_cache';
        }

        // Neutral o desconocido.
        if (in_array($type, ['intel_drop', 'relay_node', 'dead_drop'], true)) {
            return $type;
        }

        return 'intel_drop';
    }

    public function isWithinRange(float $lat, float $lng): bool
    {
        $earthRadius = 6371000; // meters

        $latFrom = deg2rad($this->lat);
        $lngFrom = deg2rad($this->lng);
        $latTo = deg2rad($lat);
        $lngTo = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lngDelta = $lngTo - $lngFrom;

        $a = sin($latDelta / 2) ** 2
            + cos($latFrom) * cos($latTo) * sin($lngDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        $distance = $earthRadius * $c;

        return $distance <= $this->interaction_radius_m;
    }
}
