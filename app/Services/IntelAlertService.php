<?php

namespace App\Services;

use App\Models\CellControl;
use App\Models\IntelAlert;
use App\Models\Mission;
use Illuminate\Support\Carbon;

class IntelAlertService
{
    public function createAlertForCell(
        int $cellId,
        int $triggeringUserId,
        int $triggeringFactionId,
        int $targetFactionId,
        string $alertType,
        string $description,
        int $dedupeSeconds = 30
    ): ?IntelAlert {
        $since = now()->subSeconds($dedupeSeconds);

        // Dedupe window: same cell + type + attacker/defender in recent window.
        $exists = IntelAlert::where('cell_id', $cellId)
            ->where('alert_type', $alertType)
            ->where('triggering_faction_id', $triggeringFactionId)
            ->where('target_faction_id', $targetFactionId)
            ->where('created_at', '>=', $since)
            ->exists();

        if ($exists) {
            return null;
        }

        return IntelAlert::create([
            'cell_id' => $cellId,
            'triggering_user_id' => $triggeringUserId,
            'triggering_faction_id' => $triggeringFactionId,
            'target_faction_id' => $targetFactionId,
            'alert_type' => $alertType,
            'description' => $description,
        ]);
    }

    public function createSabotageAlert(
        int $cellId,
        int $triggeringUserId,
        int $attackerFactionId,
        int $defenderFactionId
    ): ?IntelAlert {
        return $this->createAlertForCell(
            $cellId,
            $triggeringUserId,
            $attackerFactionId,
            $defenderFactionId,
            'territory_sabotage',
            'Territory sabotage detected in sector ' . $cellId . '.'
        );
    }

    public function createIntelBreachAlert(
        int $cellId,
        int $triggeringUserId,
        int $attackerFactionId,
        int $defenderFactionId
    ): ?IntelAlert {
        return $this->createAlertForCell(
            $cellId,
            $triggeringUserId,
            $attackerFactionId,
            $defenderFactionId,
            'intel_breach',
            'Enemy intel activity detected in sector ' . $cellId . '.'
        );
    }

    public function createHiddenCacheDiscoveredAlert(
        int $cellId,
        int $triggeringUserId,
        int $triggeringFactionId
    ): ?IntelAlert {
        // target_faction_id is required by schema; 0 means "neutral / none".
        return $this->createAlertForCell(
            $cellId,
            $triggeringUserId,
            $triggeringFactionId,
            0,
            'hidden_cache_discovered',
            'Hidden cache discovered in sector ' . $cellId . '.'
        );
    }

    public function createControlShiftAlert(
        int $cellId,
        int $triggeringUserId,
        int $newFactionId,
        int $previousFactionId
    ): ?IntelAlert {
        return $this->createAlertForCell(
            $cellId,
            $triggeringUserId,
            $newFactionId,
            $previousFactionId,
            'control_shift',
            'Territorial control shifted in sector ' . $cellId . '.'
        );
    }

    public function createResponseMissionIfNeeded(
        int $cellId,
        int $defenderFactionId,
        int $attackerFactionId,
        ?int $poiId = null,
        int $dedupeMinutes = 10
    ): ?Mission {
        if ($defenderFactionId <= 0) {
            return null;
        }

        if ($attackerFactionId === $defenderFactionId) {
            return null;
        }

        $control = CellControl::getOrCreateForCell($cellId);
        if ((int) $control->controlling_faction_id !== (int) $defenderFactionId) {
            return null;
        }

        if ((int) $control->control_value < 50) {
            return null;
        }

        $since = now()->subMinutes($dedupeMinutes);
        $candidates = Mission::where('status', 'active')
            ->where('origin_cell_id', $cellId)
            ->where('type', 'defensive-response')
            ->where('created_at', '>=', $since)
            ->get();

        foreach ($candidates as $m) {
            $meta = [];
            if (! empty($m->meta)) {
                $decoded = json_decode($m->meta, true);
                if (is_array($decoded)) {
                    $meta = $decoded;
                }
            }

            if (($meta['response_alert'] ?? false) === true
                && isset($meta['target_faction_id'])
                && (int) $meta['target_faction_id'] === (int) $defenderFactionId
            ) {
                return null;
            }
        }

        $mission = new Mission();
        $mission->title = 'Defensive Response ' . $cellId;
        $mission->briefing = 'Enemy activity has triggered an alert. Move in and stabilize the sector.';
        $mission->type = 'defensive-response';
        $mission->status = 'active';
        $mission->origin_cell_id = $cellId;
        $mission->target_cell_id = $cellId;
        if ($poiId) {
            $mission->poi_id = $poiId;
        }
        $mission->faction_id = $defenderFactionId;
        $mission->reward_xp = 140;
        $mission->reward_points = 35;
        $mission->meta = json_encode([
            'role' => 'control',
            'special' => true,
            'response_alert' => true,
            'target_faction_id' => $defenderFactionId,
            'attacker_faction_id' => $attackerFactionId,
        ]);
        $mission->save();

        return $mission;
    }
}

