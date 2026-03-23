<?php

use App\Http\Controllers\Api\AgentRechargeController;
use App\Http\Controllers\Api\AgentActionController;
use App\Http\Controllers\Api\AgentSetFactionController;
use App\Http\Controllers\Api\MissionAssignController;
use App\Http\Controllers\Api\MissionCompleteController;
use App\Http\Controllers\Api\WorldScanController;
use App\Http\Controllers\Api\IntelScanController;
use App\Http\Controllers\Api\SimulateFactionActivityController;
use App\Http\Controllers\Api\PoiInteractController;
use App\Http\Controllers\Api\WorldEventResolveController;
use Illuminate\Support\Facades\Route;

Route::post('/world-scan', WorldScanController::class);
Route::post('/missions/assign', MissionAssignController::class);
Route::post('/missions/complete', MissionCompleteController::class);
Route::post('/agent/recharge', AgentRechargeController::class);
Route::post('/agent/set-faction', AgentSetFactionController::class);
Route::post('/intel/scan', IntelScanController::class);
Route::post('/simulate-faction-activity', SimulateFactionActivityController::class);
Route::post('/poi-interact', PoiInteractController::class);
Route::post('/agent-action', AgentActionController::class);
Route::post('/world-events/resolve', WorldEventResolveController::class);

