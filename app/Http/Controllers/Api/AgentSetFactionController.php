<?php

namespace App\Http\Controllers\Api;

use App\Models\AgentProfile;
use App\Models\Faction;
use App\Support\Factions;
use Illuminate\Http\Request;

class AgentSetFactionController
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'faction_slug' => ['required', 'string'],
        ]);

        $profile = AgentProfile::where('user_id', (int) $validated['user_id'])->first();

        if (! $profile) {
            return response()->json([
                'error' => 'Agent profile not found.',
            ], 404);
        }

        $normalizedSlug = Factions::normalize($validated['faction_slug']);

        if (! $normalizedSlug) {
            return response()->json([
                'error' => 'Invalid faction.',
            ], 422);
        }

        // Prefer canonical slug in DB; fallback to legacy hyphen slug.
        $faction = Faction::where('slug', $normalizedSlug)->first();

        if (! $faction) {
            $legacySlug = Factions::toLegacyDbSlug($normalizedSlug);
            $faction = Faction::where('slug', $legacySlug)->first();
        }

        if (! $faction) {
            return response()->json([
                'error' => 'Faction not found.',
            ], 404);
        }

        $profile->faction_id = $faction->id;
        $profile->save();

        return response()->json([
            'profile_id' => $profile->id,
            'user_id' => $profile->user_id,
            'faction_id' => $faction->id,
            'faction_name' => $faction->name,
            'faction_slug' => $normalizedSlug,
            'faction_color' => $faction->color,
        ]);
    }
}

