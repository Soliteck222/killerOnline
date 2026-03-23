<?php

namespace App\Services;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\Faction;
use App\Support\Factions;
use Illuminate\Support\Carbon;

class ProceduralMissionService
{
    public function getCurrentProceduralContext(Cell $cell, ?AgentProfile $agentProfile): string
    {
        $control = CellControl::getOrCreateForCell($cell->id);
        $status = $control->getTerritoryStatus();

        if (! $agentProfile || ! $agentProfile->faction_id || ! $control->controlling_faction_id) {
            return $status === 'neutral' ? 'neutral' : 'unknown';
        }

        if ((int) $control->control_value >= 50) {
            if ((int) $agentProfile->faction_id === (int) $control->controlling_faction_id) {
                return 'own';
            }

            return 'enemy';
        }

        return $status === 'neutral' ? 'neutral' : 'unknown';
    }

    public function rotateProceduralMissions(Cell $cell, ?AgentProfile $agentProfile): void
    {
        $context = $this->getCurrentProceduralContext($cell, $agentProfile);
        $now = Carbon::now();
        $expiryMinutes = 15;

        $missions = Mission::where('status', 'active')
            ->where('origin_cell_id', $cell->id)
            ->get();

        foreach ($missions as $mission) {
            if (empty($mission->meta)) {
                continue;
            }

            $meta = json_decode($mission->meta, true);
            if (! is_array($meta) || ($meta['procedural'] ?? false) !== true) {
                continue;
            }

            if (MissionAssignment::where('mission_id', $mission->id)->exists()) {
                continue;
            }

            if (($meta['response_alert'] ?? false) === true) {
                continue;
            }

            $generatedAt = null;
            if (! empty($meta['generated_at'])) {
                try {
                    $generatedAt = Carbon::parse($meta['generated_at']);
                } catch (\Throwable $e) {
                    $generatedAt = null;
                }
            }

            if (! $generatedAt && $mission->created_at) {
                $generatedAt = $mission->created_at;
            }

            $isExpiredByTime = $generatedAt
                ? $generatedAt->lt($now->copy()->subMinutes($expiryMinutes))
                : false;

            $storedContext = $meta['procedural_context'] ?? null;
            $contextChanged = $storedContext !== null && $storedContext !== $context;

            if ($isExpiredByTime || $contextChanged) {
                $mission->status = 'archived';
                $mission->save();
            }
        }
    }

    public function ensureProceduralMission(Cell $cell, int $userId): ?Mission
    {
        $agentProfile = AgentProfile::where('user_id', $userId)->first();

        $this->rotateProceduralMissions($cell, $agentProfile);

        $existing = Mission::where('status', 'active')
            ->where('origin_cell_id', $cell->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        // Crear una misión procedural mínima para tests (sin depender de POIs).
        $mission = new Mission();

        $factionSlug = null;
        if ($agentProfile && $agentProfile->faction_id) {
            $faction = Faction::find($agentProfile->faction_id);
            if ($faction) {
                $factionSlug = Factions::normalize($faction->slug);
            }
        }

        $missionRole = 'neutral';
        if (Factions::equals($factionSlug, Factions::UNIT57)) {
            $missionRole = 'control';
        } elseif (Factions::equals($factionSlug, Factions::BLUE_VIPERS)) {
            $missionRole = 'intel';
        } elseif (Factions::equals($factionSlug, Factions::C3R)) {
            $missionRole = 'sabotage';
        }

        $mission->title = 'Procedural Mission ' . $cell->id;
        $mission->briefing = 'Test procedural mission.';
        $mission->type = $missionRole === 'control' ? 'secure' : ($missionRole === 'intel' ? 'intel' : 'sabotage');
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->reward_xp = 10;
        $mission->reward_points = 1;

        $meta = [
            'role' => $missionRole,
            'procedural' => true,
            'procedural_context' => $this->getCurrentProceduralContext($cell, $agentProfile),
            'generated_for_faction_slug' => $factionSlug,
            'generated_at' => Carbon::now()->toIso8601String(),
        ];
        $mission->meta = json_encode($meta);

        $mission->save();

        return $mission;
    }
}

