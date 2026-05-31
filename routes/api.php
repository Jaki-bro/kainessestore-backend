<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

// Auth routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);
});

Route::apiResource('categories', CategoryController::class);
Route::apiResource('products', ProductController::class);

// Order routes
Route::post('/orders', [OrderController::class, 'store']);

// Xendit webhook (tidak perlu auth)
Route::post('/xendit/webhook', [OrderController::class, 'webhook']);