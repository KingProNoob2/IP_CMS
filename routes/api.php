<?php

use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NovinkyController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ZvirataController;
use Illuminate\Support\Facades\Route;

// ==========================================
// 1. Authentication Routes
// ==========================================
Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

// ==========================================
// 2. Public Read Endpoints (GET is open)
// ==========================================
Route::get('/novinky', [NovinkyController::class, 'index']);
Route::get('/novinky/{novinka}', [NovinkyController::class, 'show']);

Route::get('/zvirata', [ZvirataController::class, 'index']);
Route::get('/zvirata/{zvire}', [ZvirataController::class, 'show']);

Route::get('/attachments/{filename}', [AttachmentController::class, 'serve'])
    ->where('filename', '[A-Za-z0-9._-]+');

// ==========================================
// 3. Protected Endpoints (Sanctum Bearer Token Required)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {
    // Logout (revokes current Bearer token)
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Novinky (Write operations)
    Route::post('/novinky', [NovinkyController::class, 'store']);
    Route::put('/novinky/{novinka}', [NovinkyController::class, 'update']);
    Route::delete('/novinky/{novinka}', [NovinkyController::class, 'destroy']);

    // Zvířata (Write operations)
    Route::post('/zvirata', [ZvirataController::class, 'store']);
    Route::put('/zvirata/{zvire}', [ZvirataController::class, 'update']);
    Route::delete('/zvirata/{zvire}', [ZvirataController::class, 'destroy']);

    // Attachments (Upload)
    Route::post('/attachments', [AttachmentController::class, 'upload']);

    // Users / Credentials Management
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
});
