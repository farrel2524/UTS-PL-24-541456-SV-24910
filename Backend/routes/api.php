<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RunVerificationController;
use App\Http\Controllers\Api\spddataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', fn (Request $request) => $request-> user());


    Route::apiResource('spddatas', spddataController::class);
    Route::post('/spddatas/{spddata}/verifications', [RunVerificationController::class, 'store']);


});
