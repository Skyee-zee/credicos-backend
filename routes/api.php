<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MarcosController;
use App\Http\Controllers\Api\AuthController;

// Endpoint Terbuka (Publik)
Route::post('/login', [AuthController::class, 'login']);

// Endpoint Terkunci (Hanya untuk Admin/User yang sudah Login)
Route::middleware('auth:sanctum')->group(function () {
    
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // CRUD & Perhitungan MARCOS
    Route::get('/marcos/calculate', [MarcosController::class, 'calculate']);
    Route::post('/customers', [MarcosController::class, 'store']);
    Route::get('/customers/{id}', [MarcosController::class, 'show']);
    Route::put('/customers/{id}', [MarcosController::class, 'update']);
    Route::delete('/customers/{id}', [MarcosController::class, 'destroy']);
    
});