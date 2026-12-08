<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RestaurantController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/restaurants', [RestaurantController::class, 'search']);

Route::get('/ai-search', [RestaurantController::class, 'aiSearch'])
    ->middleware('throttle:ai-search');