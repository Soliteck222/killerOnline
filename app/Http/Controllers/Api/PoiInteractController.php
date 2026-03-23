<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentProfile;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\PointOfInterest;
use App\Services\IntelAlertService;
use App\Support\Factions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PoiInteractController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'user_id' => ['required', 'integer', 'exists:users,id'],
                'poi_id' => ['required', 'integer', 'exists:points_of_interest,id'],
                'lat' => ['required', 'numeric'],
                'lng' => ['required', 'numeric'],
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

        $poi = PointOfInterest::find($validated['poi_id']);

        if (! $poi || ! $poi->is_active) {
            return response()->json([
                'error' => 'POI not available.',
            ], 404);
        }

        // Verificar rango.
        if (! $poi->isWithinRange((float) $validated['lat'], (float) $validated['lng'])) {
            return response()->json([
                'error' => 'You are not in range of this POI.',
            ], 422);
        }

        // Cooldown simple por usuario + POI (almacenado en meta del AgentProfile).
        $meta = is_array($profile->meta) ? $profile->meta : (json_decode($profile->meta ?? '{}', true) ?: []);
        $cooldowns = $meta['poi_interactions'] ?? [];
        $now = Carbon::now();
        $cooldownSeconds = 30;

        if (isset($cooldowns[$poi->id])) {
            try {
                $last = Carbon::parse($cooldowns[$poi->id]);
                if ($last->gt($now->copy()->subSeconds($cooldownSeconds))) {
                    $remaining = $cooldownSeconds - $last->diffInSeconds($now);

                    return response()->json([
                        'message' => 'POI interaction on cooldown.',
                        'cooldown_active' => true,
                        'cooldown_remaining_seconds' => max(0, $remaining),
                    ]);
                }
            } catch (\Throwable $e) {
                // Si el parse falla, ignoramos y continuamos.
            }
        }

        // Determinar contexto territorial para rol del POI.
        $cellControl = CellControl::getOrCreateForCell((int) $poi->cell_id);
        $isFriendly = false;
        $isEnemy = false;

        if ($profile->faction_id && $cellControl->controlling_faction_id && (int) $cellControl->control_value >= 50) {
            $isFriendly = (int) $profile->faction_id === (int) $cellControl->controlling_faction_id;
            $isEnemy = (int) $profile->faction_id !== (int) $cellControl->controlling_faction_id;
        }

        $role = $poi->getContextualRole($isEnemy, $isFriendly);

        $deltaIntel = 0;
        $deltaXp = 0;
        $deltaEnergy = 0;
        $deltaCredits = 0;
        $deltaSupplies = 0;
        $deltaKeys = 0;
        $deltaScrap = 0;

        // Aplicar efectos mínimos según tipo/rol.
        if (in_array($role, ['intel_drop', 'dead_drop', 'relay_node', 'hostile_intel'], true)) {
            $deltaIntel += 5;
            $deltaXp += 5;
            $deltaCredits += 10;
        } elseif ($role === 'secure_cache') {
            $deltaEnergy += 10;
            $deltaIntel += 5;
            $deltaSupplies += 5;
        } elseif ($role === 'sabotage_point') {
            $deltaXp += 8;
            $deltaScrap += 5;

            if ($isEnemy && $profile->faction_id && $cellControl->controlling_faction_id) {
                try {
                    /** @var IntelAlertService $alerts */
                    $alerts = app(IntelAlertService::class);
                    $attackerFactionId = (int) $profile->faction_id;
                    $defenderFactionId = (int) $cellControl->controlling_faction_id;

                    $alerts->createSabotageAlert(
                        (int) $poi->cell_id,
                        (int) $profile->user_id,
                        $attackerFactionId,
                        $defenderFactionId,
                        'Sabotage operation initiated at POI ' . $poi->id
                    );
                } catch (\Throwable $e) {
                    \Log::error('PoiInteract: failed to create sabotage alert', [
                        'poi_id' => $poi->id,
                        'cell_id' => $poi->cell_id,
                        'user_id' => $profile->user_id,
                        'exception' => $e->getMessage(),
                    ]);
                }
            }
        } elseif ($role === 'hidden_cache' || $poi->is_hidden) {
            $deltaIntel += 15;
            $deltaXp += 20;
            $deltaEnergy += 10;
            $deltaSupplies += 10;
            $deltaKeys += 1;
        } else {
            // Rol neutro / fallback: pequeño premio.
            $deltaXp += 3;
        }

        // Faction rank bonus: intel extra en POIs intel-like.
        $isIntelLike = in_array($role, ['intel_drop', 'dead_drop', 'relay_node', 'hostile_intel'], true);
        if ($isIntelLike) {
            if ($profile->faction_rank === 'Specialist') {
                $deltaIntel += 1;
            } elseif ($profile->faction_rank === 'Handler') {
                $deltaIntel += 2;
            }
        }

        // Actualizar perfil.
        $profile->intel = (int) $profile->intel + $deltaIntel;
        $profile->xp = (int) $profile->xp + $deltaXp;
        $profile->energy = (int) $profile->energy + $deltaEnergy;

        // Actualizar inventario.
        $inventory = $profile->inventory;
        $inventory['credits'] += $deltaCredits;
        $inventory['supplies'] += $deltaSupplies;
        $inventory['keys'] += $deltaKeys;
        $inventory['scrap'] += $deltaScrap;
        $profile->inventory = $inventory;

        // Progresión de facción: interacción favorable con POI.
        // Base mínima: +3 si territorio friendly y rol friendly; +2 si neutral/intel-like; 0 en hostil.
        $repDelta = 0;
        if ($isFriendly) {
            if (in_array($role, ['secure_cache', 'relay_node', 'control_node', 'intel_drop'], true)) {
                $repDelta = 3;
            }
        } elseif (! $isEnemy) {
            if (in_array($role, ['intel_drop', 'dead_drop', 'relay_node'], true)) {
                $repDelta = 2;
            }
        }
        if ($repDelta > 0) {
            $currentRep = (int) ($meta['faction_reputation'] ?? $profile->faction_reputation ?? 0);
            $meta['faction_reputation'] = $currentRep + $repDelta;
        }

        // Faction objectives: interacción relevante en territorio friendly progresa objetivo principal.
        if ($isFriendly && in_array($role, ['secure_cache', 'relay_node', 'control_node', 'intel_drop'], true)) {
            $objectives = $profile->faction_objectives;
            if (is_array($objectives) && count($objectives) > 0) {
                $first = $objectives[0];
                $currentProgress = (int) ($first['progress'] ?? 0);
                $target = max(1, (int) ($first['target'] ?? 5));
                $currentProgress++;
                $completed = $currentProgress >= $target;

                $meta = is_array($meta) ? $meta : [];
                $metaObjectives = $meta['faction_objectives'] ?? $objectives;
                if (is_array($metaObjectives) && count($metaObjectives) > 0) {
                    $metaObjectives[0]['progress'] = $currentProgress;
                    $metaObjectives[0]['target'] = $target;
                    $metaObjectives[0]['completed'] = $completed;
                    $meta['faction_objectives'] = $metaObjectives;
                }

                $profile->meta = $meta;

                if ($completed && ! empty($metaObjectives[0]['id'])) {
                    $profile->save();
                    $profile->completeFactionObjective((string) $metaObjectives[0]['id']);
                    $profile->refresh();
                    $meta = is_array($profile->meta) ? $profile->meta : (json_decode($profile->meta ?? '{}', true) ?: []);
                }
            }
        }

        // Actualizar cooldown en meta.
        $cooldowns[$poi->id] = $now->toIso8601String();
        $meta['poi_interactions'] = $cooldowns;
        $profile->meta = $meta;
        $profile->save();

        return response()->json([
            'message' => 'POI interaction complete.',
            'cooldown_active' => false,
            'poi_id' => (int) $poi->id,
            'poi_type' => (string) $poi->type,
            'poi_role' => $role,
            'rewards' => [
                'intel' => $deltaIntel,
                'xp' => $deltaXp,
                'energy' => $deltaEnergy,
                'credits' => $deltaCredits,
                'supplies' => $deltaSupplies,
                'keys' => $deltaKeys,
                'scrap' => $deltaScrap,
            ],
            'agent' => [
                'intel' => (int) $profile->intel,
                'xp' => (int) $profile->xp,
                'energy' => (int) $profile->energy,
                'inventory' => $profile->inventory,
            ],
        ]);
    }
}

