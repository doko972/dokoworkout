<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

// Toutes ces URL commencent par /api

// 6 essais par minute maximum, contre les attaques par force brute
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

// Routes qui exigent l'en-tête « Authorization: Bearer <jeton> »
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});
