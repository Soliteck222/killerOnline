<?php

namespace App\Services;

use App\Models\AgentProfile;
use App\Models\CellControl;
use App\Models\Mission;
use App\Models\MissionAssignment;

class MissionResolutionService
{
    /**
     * Apply world effects for a completed mission assignment.
     *
     * This method is idempotent per-assignment: it will only apply effects once.
     */
    public function resolve(MissionAssignment $assignment, ?Mission $mission, ?AgentProfile $agentProfile): void
    {
        if (! $mission || ! $agentProfile || ! $agentProfile->faction_id || ! $mission->origin_cell_id) {
            return;
        }

        // Idempotencia: no aplicar efectos dos veces para el mismo assignment.
        $resultData = [];
        if (! empty($assignment->result)) {
            $decoded = json_decode($assignment->result, true);
            if (is_array($decoded)) {
                $resultData = $decoded;
            }
        }

        if (($resultData['mission_resolved'] ?? false) === true) {
            return;
        }

        $role = 'neutral';
        $meta = [];
        if (! empty($mission->meta)) {
            $decodedMeta = json_decode($mission->meta, true);
            if (is_array($decodedMeta)) {
                $meta = $decodedMeta;
            }
        }
        if (isset($meta['role']) && is_string($meta['role'])) {
            $role = $meta['role'];
        }

        $control = CellControl::getOrCreateForCell((int) $mission->origin_cell_id);
        $beforeControllingFactionId = (int) ($control->controlling_faction_id ?? 0);
        $beforeControlValue = (int) $control->control_value;
        $control->applyMissionImpact((int) $agentProfile->faction_id, $role);
        $control->refresh();

        $afterControllingFactionId = (int) ($control->controlling_faction_id ?? 0);

        /** @var IntelAlertService $alerts */
        $alerts = app(IntelAlertService::class);

        // Hostile action conditions (defender must have meaningful control)
        $defenderFactionId = $beforeControllingFactionId;
        $attackerFactionId = (int) $agentProfile->faction_id;
        $isHostileAgainstControlledCell =
            $defenderFactionId > 0
            && $attackerFactionId !== $defenderFactionId
            && $beforeControlValue >= 50;

        if ($role === 'sabotage' && $isHostileAgainstControlledCell) {
            try {
                $alerts->createSabotageAlert(
                    (int) $mission->origin_cell_id,
                    (int) $assignment->user_id,
                    $attackerFactionId,
                    $defenderFactionId
                );
                $alerts->createResponseMissionIfNeeded(
                    (int) $mission->origin_cell_id,
                    $defenderFactionId,
                    $attackerFactionId,
                    $mission->poi_id ? (int) $mission->poi_id : null
                );
            } catch (\Throwable $e) {
                \Log::error('MissionResolution: failed to create sabotage intel alert / response mission', [
                    'mission_id' => $assignment->mission_id,
                    'origin_cell_id' => $mission->origin_cell_id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        if ($role === 'intel' && $isHostileAgainstControlledCell) {
            try {
                $alerts->createIntelBreachAlert(
                    (int) $mission->origin_cell_id,
                    (int) $assignment->user_id,
                    $attackerFactionId,
                    $defenderFactionId
                );
                $alerts->createResponseMissionIfNeeded(
                    (int) $mission->origin_cell_id,
                    $defenderFactionId,
                    $attackerFactionId,
                    $mission->poi_id ? (int) $mission->poi_id : null
                );
            } catch (\Throwable $e) {
                \Log::error('MissionResolution: failed to create intel breach alert / response mission', [
                    'mission_id' => $assignment->mission_id,
                    'origin_cell_id' => $mission->origin_cell_id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        // Control shift alert (when controller changes from one faction to another)
        if ($role === 'control'
            && $beforeControllingFactionId > 0
            && $afterControllingFactionId > 0
            && $beforeControllingFactionId !== $afterControllingFactionId
        ) {
            try {
                $alerts->createControlShiftAlert(
                    (int) $mission->origin_cell_id,
                    (int) $assignment->user_id,
                    $afterControllingFactionId,
                    $beforeControllingFactionId
                );
            } catch (\Throwable $e) {
                \Log::error('MissionResolution: failed to create control shift alert', [
                    'mission_id' => $assignment->mission_id,
                    'origin_cell_id' => $mission->origin_cell_id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        // Hidden cache bonus: extra intel + XP when mission is marked as hidden_poi.
        if (! empty($meta['hidden_poi']) && $meta['hidden_poi'] === true) {
            $agentProfile->addIntel(5);
            $agentProfile->addXp(20);
        }

        // Faction rank bonus: extra mission points.
        $bonusPoints = 0;
        if ($agentProfile->faction_rank === 'Operative') {
            $bonusPoints = 1;
        } elseif ($agentProfile->faction_rank === 'Specialist') {
            $bonusPoints = 2;
        } elseif ($agentProfile->faction_rank === 'Handler') {
            $bonusPoints = 3;
        }
        $basePoints = (int) ($mission->reward_points ?? 0);
        $agentProfile->addMissionPoints($basePoints + $bonusPoints);

        // Progresión de facción: sumar reputación al completar misión.
        // Base mínima: +5 normal, +10 especial (hidden/intel ping/special).
        $isSpecial =
            (! empty($meta['special']) && $meta['special'] === true)
            || (! empty($meta['hidden_poi']) && $meta['hidden_poi'] === true)
            || (! empty($meta['intel_ping_generated']) && $meta['intel_ping_generated'] === true);

        $repGain = $isSpecial ? 10 : 5;
        if ($agentProfile->faction_rank === 'Handler') {
            $repGain += 1;
        }
        $agentProfile->addFactionReputation($repGain);

        $resultData['mission_resolved'] = true;
        $assignment->result = json_encode($resultData);
        $assignment->save();
    }
}

