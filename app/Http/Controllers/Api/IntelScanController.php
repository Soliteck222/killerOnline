<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\Mission;
use App\Support\Factions;
use App\Services\IntelAlertService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class IntelScanController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'user_id' => ['required', 'integer', 'exists:users,id'],
                'cell_id' => ['required', 'integer', 'exists:cells,id'],
            ]);
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $flat = [];
            foreach ($errors as $field => $messages) {
                foreach ($messages as $message) {
                    $flat[] = $message;
                }
            }

            return response()->json([
                'error' => $flat[0] ?? 'Validation error.',
            ], 422);
        }

        $profile = AgentProfile::where('user_id', $validated['user_id'])->first();

        if (! $profile) {
            return response()->json([
                'error' => 'Agent profile not found.',
            ], 404);
        }

        $cellId = (int) $validated['cell_id'];

        // Cooldown simple por usuario/celda.
        $meta = is_array($profile->meta) ? $profile->meta : (json_decode($profile->meta ?? '{}', true) ?: []);
        $cooldowns = $meta['intel_scan'] ?? [];
        $now = now();
        $cooldownSeconds = 15;

        if (isset($cooldowns[$cellId])) {
            try {
                $last = \Illuminate\Support\Carbon::parse($cooldowns[$cellId]);
                if ($last->gt($now->copy()->subSeconds($cooldownSeconds))) {
                    $remaining = $cooldownSeconds - $last->diffInSeconds($now);

                    return response()->json([
                        'message' => 'Intel scan on cooldown.',
                        'cooldown_active' => true,
                        'cooldown_remaining_seconds' => max(0, $remaining),
                        'intel_remaining' => (int) $profile->intel,
                        'revealed_pois' => [],
                        'generated_hidden_missions' => [],
                    ]);
                }
            } catch (\Throwable $e) {
                // Si el parse falla, ignoramos el cooldown previo.
            }
        }

        // Coste base de intel; algunos rangos pueden reducirlo.
        $requiredIntel = 10;
        if (in_array('extra_scan_charge', $profile->faction_unlocks, true)) {
            $requiredIntel = 8;
        }

        $consumed = $profile->consumeIntel($requiredIntel);

        if (! $consumed) {
            return response()->json([
                'error' => 'Not enough intel.',
            ], 422);
        }

        $cellControl = CellControl::getOrCreateForCell($cellId);

        $territoryFactionId = $cellControl->controlling_faction_id;
        $territoryFactionName = null;
        $territoryFactionSlug = null;

        if ($territoryFactionId) {
            $territoryFaction = Faction::find($territoryFactionId);

            if ($territoryFaction) {
                $territoryFactionName = $territoryFaction->name;
                $territoryFactionSlug = Factions::normalize($territoryFaction->slug);
            }
        }

        $controlValue = (int) $cellControl->control_value;
        $territoryStatus = $cellControl->getTerritoryStatus();

        $isEnemy = false;
        if ($territoryFactionId !== null && $profile->faction_id !== null) {
            $isEnemy = (int) $territoryFactionId !== (int) $profile->faction_id;
        }

        if ($controlValue === 0) {
            $weaknessLevel = 'neutral';
        } elseif ($controlValue > 0 && $controlValue < 30) {
            $weaknessLevel = 'weak';
        } elseif ($controlValue >= 30 && $controlValue < 70) {
            $weaknessLevel = 'stable';
        } else {
            $weaknessLevel = 'fortified';
        }

        if ($territoryStatus === 'neutral') {
            $recommendedAction = 'Claim this cell with control operations.';
        } elseif ($isEnemy && $weaknessLevel === 'weak') {
            $recommendedAction = 'Enemy control is weak. Sabotage or control operations recommended.';
        } elseif ($isEnemy && $weaknessLevel === 'fortified') {
            $recommendedAction = 'Enemy control is fortified. Multiple operations required.';
        } elseif ($isEnemy) {
            $recommendedAction = 'Enemy territory detected. Proceed with caution.';
        } elseif (! $isEnemy && $territoryFactionId !== null) {
            $recommendedAction = 'Friendly territory. Maintain control and reinforce.';
        } else {
            $recommendedAction = 'No tactical recommendation available.';
        }

        $cell = Cell::find($cellId);
        $revealedPois = [];
        $generatedHiddenMissions = [];

        $agentFactionSlug = null;
        if ($profile->faction_id) {
            $agentFaction = Faction::find($profile->faction_id);
            if ($agentFaction) {
                $agentFactionSlug = Factions::normalize($agentFaction->slug);
            }
        }

        if ($cell) {
            $hiddenPois = $cell->hiddenPois();

            foreach ($hiddenPois as $poi) {
                $revealedPois[] = [
                    'id' => $poi->id,
                    'name' => $poi->name,
                    'type' => $poi->type,
                    'lat' => (float) $poi->lat,
                    'lng' => (float) $poi->lng,
                    'radius' => (int) $poi->interaction_radius_m,
                ];

                // Marcar POI como revelado para futuros world-scan.
                $poi->is_hidden = false;
                $poi->save();
            }

            foreach ($hiddenPois as $poi) {
                $exists = Mission::where('poi_id', $poi->id)
                    ->where('status', 'active')
                    ->exists();

                if ($exists) {
                    continue;
                }

                $mission = new Mission();

                if (Factions::equals($agentFactionSlug, Factions::UNIT57)) {
                    $mission->title = 'Secure Cache ' . (int) $cell->id;
                } elseif (Factions::equals($agentFactionSlug, Factions::BLUE_VIPERS)) {
                    $mission->title = 'Extract Cache ' . (int) $cell->id;
                } elseif (Factions::equals($agentFactionSlug, Factions::C3R)) {
                    $mission->title = 'Loot Cache ' . (int) $cell->id;
                } else {
                    $mission->title = 'Hidden Cache Operation ' . (int) $cell->id;
                }

                $mission->briefing = 'A hidden cache has been revealed. Move in and secure its contents.';
                $mission->type = 'hidden-cache-op';
                $mission->status = 'active';
                $mission->origin_cell_id = (int) $cell->id;
                $mission->target_cell_id = (int) $cell->id;
                $mission->poi_id = (int) $poi->id;
                $mission->reward_xp = 120;
                $mission->reward_points = 30;
                $mission->meta = json_encode([
                    'role' => 'intel',
                    'special' => true,
                    'hidden_poi' => true,
                ]);
                $mission->save();

                $generatedHiddenMissions[] = [
                    'id' => $mission->id,
                    'title' => $mission->title,
                    'type' => $mission->type,
                    'poi_id' => $mission->poi_id,
                ];
            }
        }

        if (count($revealedPois) > 0 && $profile->faction_id) {
            try {
                /** @var IntelAlertService $alerts */
                $alerts = app(IntelAlertService::class);
                $alerts->createHiddenCacheDiscoveredAlert(
                    $cellId,
                    (int) $profile->user_id,
                    (int) $profile->faction_id
                );
            } catch (\Throwable $e) {
                \Log::error('IntelScan: failed to create hidden cache alert', [
                    'cell_id' => (int) $validated['cell_id'],
                    'user_id' => (int) $profile->user_id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        // Actualizar cooldown.
        $cooldowns[$cellId] = $now->toIso8601String();
        $meta['intel_scan'] = $cooldowns;
        $profile->meta = $meta;
        $profile->save();

        return response()->json([
            'message' => 'Intel scan complete.',
            'cooldown_active' => false,
            'cooldown_seconds' => $cooldownSeconds,
            'intel_remaining' => (int) $profile->intel,
            'territory' => [
                'cell_id' => $cellId,
                'controlling_faction_id' => $territoryFactionId,
                'controlling_faction_name' => $territoryFactionName,
                'controlling_faction_slug' => $territoryFactionSlug,
                'control_value' => $controlValue,
                'territory_status' => $territoryStatus,
                'is_enemy' => $isEnemy,
                'weakness_level' => $weaknessLevel,
                'recommended_action' => $recommendedAction,
            ],
            'revealed_pois' => $revealedPois,
            'generated_hidden_missions' => $generatedHiddenMissions,
        ]);
    }
}

