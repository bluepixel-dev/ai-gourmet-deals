<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RestaurantController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/restaurants', [RestaurantController::class, 'search']);

Route::get('/ai-search', [RestaurantController::class, 'aiSearch'])
    ->middleware('throttle:10,1'); // 1分間に10回まで（AIの費用を守る）