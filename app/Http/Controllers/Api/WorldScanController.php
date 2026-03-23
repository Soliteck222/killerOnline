<?php

namespace App\Http\Controllers\Api;

use App\Services\WorldScanner;
use Illuminate\Http\Request;

class WorldScanController
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ]);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);

        $result = $scanner->scan(
            (int) $validated['user_id'],
            (float) $validated['lat'],
            (float) $validated['lng'],
            true
        );

        return response()->json($result);
    }
}

