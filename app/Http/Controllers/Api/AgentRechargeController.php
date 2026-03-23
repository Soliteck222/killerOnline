<?php

namespace App\Http\Controllers\Api;

use App\Models\AgentProfile;
use Illuminate\Http\Request;

class AgentRechargeController
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $profile = AgentProfile::where('user_id', (int) $validated['user_id'])->first();

        if (! $profile) {
            return response()->json([
                'error' => 'Agent profile not found.',
            ], 404);
        }

        $profile->regenerateEnergy();
        $profile->rechargeEnergy(20);

        return response()->json([
            'profile_id' => $profile->id,
            'user_id' => $profile->user_id,
            'energy' => (int) $profile->energy,
            'level' => (int) $profile->level,
            'xp' => (int) $profile->xp,
        ]);
    }
}

