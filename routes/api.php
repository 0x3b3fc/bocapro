<?php

use App\Http\Controllers\Api\CartApiController;
use App\Http\Controllers\Api\ProductApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public API routes with rate limiting
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('/products', [ProductApiController::class, 'index']);
    Route::get('/products/search', [ProductApiController::class, 'search']);
    Route::get('/products/{product}', [ProductApiController::class, 'show']);
});

// Cart API routes (works for both authenticated and guest users) with rate limiting
Route::middleware(['throttle:120,1'])->group(function () {
    Route::get('/cart', [CartApiController::class, 'index']);
    Route::post('/cart/add', [CartApiController::class, 'add']);
    Route::put('/cart/update', [CartApiController::class, 'update']);
    Route::delete('/cart/remove/{itemId}', [CartApiController::class, 'remove']);
});
