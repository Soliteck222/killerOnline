<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TestGameController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test-game', TestGameController::class);
