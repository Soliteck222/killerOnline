<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\WorldEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class WorldEventResolveController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'user_id' => ['required', 'integer', 'exists:users,id'],
                'event_id' => ['required', 'integer', 'exists:world_events,id'],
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

        /** @var WorldEvent|null $event */
        $event = WorldEvent::find($validated['event_id']);

        if (! $event) {
            return response()->json([
                'error' => 'World event not found.',
            ], 404);
        }

        $meta = is_array($event->meta) ? $event->meta : (json_decode($event->meta ?? '{}', true) ?: []);

        if (! empty($meta['resolved']) && $meta['resolved'] === true) {
            return response()->json([
                'error' => 'World event already resolved.',
            ], 422);
        }

        if ($event->status !== 'active') {
            return response()->json([
                'error' => 'World event is not active.',
            ], 422);
        }

        $now = Carbon::now();
        if ($event->expires_at && $event->expires_at->lte($now)) {
            $event->status = 'expired';
            $event->save();

            return response()->json([
                'error' => 'World event has expired.',
            ], 422);
        }

        $cell = Cell::find($event->cell_id);

        if (! $cell) {
            return response()->json([
                'error' => 'World event cell not found.',
            ], 422);
        }

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];

        $distanceLat = abs($lat - (float) $cell->center_lat);
        $distanceLng = abs($lng - (float) $cell->center_lng);
        $withinCell = $lat >= (float) $cell->min_lat
            && $lat <= (float) $cell->max_lat
            && $lng >= (float) $cell->min_lng
            && $lng <= (float) $cell->max_lng;

        if (! $withinCell && ($distanceLat > 0.05 || $distanceLng > 0.05)) {
            return response()->json([
                'error' => 'You are too far from this world event.',
            ], 422);
        }

        $deltaIntel = 0;
        $deltaXp = 0;
        $deltaCredits = 0;
        $deltaSupplies = 0;
        $deltaEnergy = 0;
        $deltaReputation = 0;

        switch ($event->event_type) {
            case 'rogue_signal':
                $deltaIntel = 10;
                $deltaXp = 20;
                break;
            case 'black_site':
                $deltaCredits = 50;
                $deltaSupplies = 10;
                $deltaXp = 15;
                break;
            case 'supply_window':
                $deltaSupplies = 15;
                $deltaEnergy = 10;
                $deltaXp = 10;
                break;
            case 'hostile_operation':
                $deltaReputation = 5;
                $deltaXp = 25;
                break;
            default:
                $deltaXp = 5;
                break;
        }

        $profile->intel = max(0, (int) $profile->intel + $deltaIntel);
        $profile->xp = (int) $profile->xp + $deltaXp;
        $profile->energy = min(100, (int) $profile->energy + $deltaEnergy);

        $inventory = $profile->inventory;
        $inventory['credits'] += $deltaCredits;
        $inventory['supplies'] += $deltaSupplies;
        $profile->inventory = $inventory;

        if ($deltaReputation > 0) {
            $profile->addFactionReputation($deltaReputation);
        } else {
            $profile->save();
        }

        $meta['resolved'] = true;
        $meta['resolved_at'] = $now->toIso8601String();
        $meta['resolved_by_user_id'] = (int) $profile->user_id;
        $event->meta = $meta;
        $event->status = 'resolved';
        $event->save();

        // Archive associated world event missions that are not yet assigned.
        $missions = Mission::where('status', 'active')
            ->where('origin_cell_id', $event->cell_id)
            ->whereNotNull('meta')
            ->get();

        foreach ($missions as $mission) {
            if (empty($mission->meta)) {
                continue;
            }
            $mMeta = json_decode($mission->meta, true);
            if (! is_array($mMeta)) {
                continue;
            }
            if (($mMeta['world_event_generated'] ?? false) !== true) {
                continue;
            }
            if ((int) ($mMeta['world_event_id'] ?? 0) !== (int) $event->id) {
                continue;
            }
            if (MissionAssignment::where('mission_id', $mission->id)->exists()) {
                continue;
            }
            $mission->status = 'archived';
            $mission->save();
        }

        return response()->json([
            'message' => 'World event resolved.',
            'event_id' => $event->id,
            'event_type' => $event->event_type,
            'rewards' => [
                'intel' => $deltaIntel,
                'xp' => $deltaXp,
                'energy' => $deltaEnergy,
                'credits' => $deltaCredits,
                'supplies' => $deltaSupplies,
                'faction_reputation' => $deltaReputation,
            ],
            'agent' => [
                'intel' => (int) $profile->intel,
                'xp' => (int) $profile->xp,
                'energy' => (int) $profile->energy,
                'inventory' => $profile->inventory,
                'faction_reputation' => (int) $profile->faction_reputation,
            ],
        ]);
    }
}

