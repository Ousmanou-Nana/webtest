<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

// ── Authenticated ─────────────────────────────────────────
Route::middleware(['auth.api', 'auth:sanctum'])->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me',      [AuthController::class, 'me']);
    });

    Route::get('profile', [ProfileController::class, 'show']);
    Route::put('profile', [ProfileController::class, 'update']);

    // ── Admin only ────────────────────────────────────────
    Route::middleware('isAdmin')->prefix('teachers')->group(function () {
        Route::get('/',               [TeacherController::class, 'index']);
        Route::post('/',              [TeacherController::class, 'store']);
        Route::get('/{id}',           [TeacherController::class, 'show']);
        Route::put('/{id}',           [TeacherController::class, 'update']);
        Route::delete('/{id}',        [TeacherController::class, 'destroy']);
        Route::patch('/{id}/block',   [TeacherController::class, 'block']);
        Route::patch('/{id}/unblock', [TeacherController::class, 'unblock']);
    });
});
