<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\MediaController;
use Illuminate\Support\Facades\Route;

// Endpoint autentikasi publik (opsional)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

// CRUD lengkap katalog media (index, show, store, update, destroy)
Route::apiResource('media', MediaController::class);

// Custom action koleksi/watchlist berdasarkan ID pengguna di URL
Route::prefix('users/{user}/collection')->group(function () {
    Route::get('/', [CollectionController::class, 'index']);
    Route::post('/', [CollectionController::class, 'store']);
    Route::patch('/{media}', [CollectionController::class, 'update']);
    Route::delete('/{media}', [CollectionController::class, 'destroy']);
});
