<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ItemController;
use App\Http\Controllers\Api\V1\ShopController;
use App\Http\Controllers\Api\V1\TreeController;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // Árboles
    Route::get('/trees', [TreeController::class, 'index']);
    Route::get('/trees/{tree}', [TreeController::class, 'show']);
    Route::post('/trees', [TreeController::class, 'store']);

    Route::put('/trees/{tree}', [TreeController::class, 'update']);
    Route::patch('/trees/{tree}', [TreeController::class, 'update']);

    Route::post('/trees/{tree}/care', [TreeController::class, 'care']);
    Route::post('/trees/{tree}/harvest', [TreeController::class, 'harvest']);

    // Tienda e inventario
    Route::get('/items', [ShopController::class, 'index']);
    Route::post('/items/{item}/purchase', [ShopController::class, 'purchase']);
    Route::get('/inventory', [ShopController::class, 'inventory']);

    // Uso de artículos
    Route::post('/trees/{tree}/items/{item}/use', [ItemController::class, 'use']);
});
