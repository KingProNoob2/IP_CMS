<?php

use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NovinkyController;
use App\Http\Controllers\Api\ScrapedAnimalsController;
use App\Http\Controllers\Api\SetupController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// ==========================================
// 1. First-Run Setup & Authentication Routes
// ==========================================
Route::get('/setup/status', [SetupController::class, 'status']);
Route::post('/setup', [SetupController::class, 'store'])
    ->middleware('throttle:10,1');

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

// ==========================================
// 2. Public Read Endpoints (GET is open)
// ==========================================
Route::get('/novinky', [NovinkyController::class, 'index']);
Route::get('/novinky/{novinka}', [NovinkyController::class, 'show']);

Route::get('/zvirata', [ScrapedAnimalsController::class, 'index']);
Route::get('/zvirata/{animal}', [ScrapedAnimalsController::class, 'show']);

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

    // Zvirata Scraper (read-only external source; only trigger sync)
    Route::post('/zvirata/scrape', [ScrapedAnimalsController::class, 'scrape'])
        ->middleware('throttle:scrape');

    // Attachments (Upload)
    Route::post('/attachments', [AttachmentController::class, 'upload'])
        ->middleware('throttle:uploads');

    // Users / Credentials Management
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
});
