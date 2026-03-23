<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AgentActionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'user_id' => ['required', 'integer', 'exists:users,id'],
                'action' => ['required', 'string'],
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

        $inventory = $profile->inventory;
        $meta = is_array($profile->meta) ? $profile->meta : (json_decode($profile->meta ?? '{}', true) ?: []);
        $action = $validated['action'];

        $deltaEnergy = 0;
        $deltaIntel = 0;
        $deltaKeys = 0;

        if ($action === 'recharge_kit') {
            // Coste: 2 supplies, efecto: +15 energy.
            if ($inventory['supplies'] < 2) {
                return response()->json([
                    'error' => 'Not enough supplies for Recharge Kit.',
                ], 422);
            }
            $inventory['supplies'] -= 2;
            $deltaEnergy = 15;
        } elseif ($action === 'buy_intel_ping') {
            // Coste: 20 credits, efecto: +10 intel + ping táctico.
            if ($inventory['credits'] < 20) {
                return response()->json([
                    'error' => 'Not enough credits for Intel Ping.',
                ], 422);
            }
            $inventory['credits'] -= 20;
            $deltaIntel = 10;

            // Guardar estado temporal de intel ping.
            $baseSeconds = 60;
            $extraSeconds = in_array('priority_ping', $profile->faction_unlocks, true) ? 60 : 0;
            $expiresAt = now()->addSeconds($baseSeconds + $extraSeconds);
            $meta['intel_ping'] = [
                'active' => true,
                'created_at' => now()->toIso8601String(),
                'expires_at' => $expiresAt->toIso8601String(),
            ];

            // Progresión de facción: acción táctica útil.
            $currentRep = (int) ($meta['faction_reputation'] ?? $profile->faction_reputation ?? 0);
            $meta['faction_reputation'] = $currentRep + 2;
        } elseif ($action === 'craft_field_tool') {
            // Coste: 1 scrap + 1 supplies, efecto: +1 key.
            if ($inventory['scrap'] < 1 || $inventory['supplies'] < 1) {
                return response()->json([
                    'error' => 'Not enough scrap or supplies to craft Field Tool.',
                ], 422);
            }
            $inventory['scrap'] -= 1;
            $inventory['supplies'] -= 1;
            $deltaKeys = 1;
        } elseif ($action === 'field_cache_request') {
            // Solo disponible para Specialist o superior.
            if (! in_array('field_cache_request', $profile->faction_unlocks, true)) {
                return response()->json([
                    'error' => 'Field Cache Request is locked for your current rank.',
                ], 422);
            }

            // Coste: 15 credits, efecto: +5 supplies y +3 intel.
            if ($inventory['credits'] < 15) {
                return response()->json([
                    'error' => 'Not enough credits for Field Cache Request.',
                ], 422);
            }

            $inventory['credits'] -= 15;
            $inventory['supplies'] += 5;
            $deltaIntel += 3;
        } else {
            return response()->json([
                'error' => 'Unknown agent action.',
            ], 422);
        }

        // Aplicar efectos al perfil.
        if ($deltaEnergy !== 0) {
            $profile->energy = min(100, (int) $profile->energy + $deltaEnergy);
        }

        if ($deltaIntel !== 0) {
            $profile->intel = max(0, (int) $profile->intel + $deltaIntel);
        }

        if ($deltaKeys !== 0) {
            $inventory['keys'] += $deltaKeys;
        }

        // Persistir inventario dentro de meta para mantener consistencia.
        $meta['inventory'] = $inventory;
        $profile->meta = $meta;
        $profile->save();

        return response()->json([
            'message' => 'Agent action applied.',
            'action' => $action,
            'effects' => [
                'energy' => $deltaEnergy,
                'intel' => $deltaIntel,
                'keys' => $deltaKeys,
            ],
            'agent' => [
                'energy' => (int) $profile->energy,
                'intel' => (int) $profile->intel,
                'inventory' => $profile->inventory,
            ],
        ]);
    }
}

