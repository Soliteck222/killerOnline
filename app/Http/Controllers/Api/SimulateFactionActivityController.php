<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FactionActivityService;
use Illuminate\Http\JsonResponse;

class SimulateFactionActivityController extends Controller
{
    public function __invoke(FactionActivityService $service): JsonResponse
    {
        $result = $service->simulateOnce();

        return response()->json([
            'actions' => $result ? [$result] : [],
        ]);
    }
}

