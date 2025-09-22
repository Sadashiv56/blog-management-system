<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;

Route::post('login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('blogs', [BlogController::class, 'create']);
    Route::get('blogs', [BlogController::class, 'index']);
    Route::put('blogs/{id}', [BlogController::class, 'edit']);
    Route::delete('blogs/{id}', [BlogController::class, 'destroy']);
    Route::post('blogs/{id}/toggle-like', [BlogController::class, 'toggleLike']);
});
