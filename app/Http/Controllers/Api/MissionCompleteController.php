<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use RuntimeException;

class MissionCompleteController
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'assignment_id' => ['required', 'integer', 'exists:mission_assignments,id'],
        ]);

        $assignment = \App\Models\MissionAssignment::findOrFail((int) $validated['assignment_id']);

        try {
            $assignment->markAsCompleted();
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'Not enough energy to complete mission.') {
                return response()->json([
                    'error' => 'Not enough energy to complete mission.',
                ], 422);
            }

            throw $e;
        }

        return response()->json([
            'assignment_id' => $assignment->id,
            'mission_id' => $assignment->mission_id,
            'user_id' => $assignment->user_id,
            'status' => $assignment->status,
            'assigned_at' => $assignment->assigned_at,
            'completed_at' => $assignment->completed_at,
        ]);
    }
}

