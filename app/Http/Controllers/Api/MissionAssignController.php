<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;

class MissionAssignController
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'mission_id' => ['required', 'integer', 'exists:missions,id'],
        ]);

        $assignment = \App\Models\MissionAssignment::assignToUser(
            (int) $validated['mission_id'],
            (int) $validated['user_id']
        );

        return response()->json([
            'assignment_id' => $assignment->id,
            'mission_id' => $assignment->mission_id,
            'user_id' => $assignment->user_id,
            'status' => $assignment->status,
            'assigned_at' => $assignment->assigned_at,
        ]);
    }
}

