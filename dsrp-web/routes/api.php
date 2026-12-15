<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\PembinaController;
use App\Http\Controllers\Web\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['ok' => true, 'app' => 'DSRP Laravel 13 API']));
Route::get('/app-meta', [DashboardController::class, 'appMeta']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/tripay/callback', [PublicSiteController::class, 'tripayCallback']);

// Signed download routes for Flutter Web / iOS Safari without exposing bearer tokens in URLs
Route::get('/donations/{donation}/invoice-download', [DonationController::class, 'invoicePdf'])
    ->name('api.donations.invoice-signed')
    ->middleware('signed');
Route::get('/pembina/halaqahs/pdf-download', [PembinaController::class, 'reportPdf'])
    ->name('api.pembina.halaqahs.pdf-signed')
    ->middleware('signed');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/profile/photo', [AuthController::class, 'uploadPhoto']);
    Route::delete('/profile/photo', [AuthController::class, 'deletePhoto']);

    Route::get('/dashboard', [DashboardController::class, 'summary']);
    Route::get('/leaderboard', [DashboardController::class, 'leaderboard']);
    Route::get('/master-data', [DashboardController::class, 'masterData']);

    Route::get('/donations', [DonationController::class, 'index']);
    Route::post('/donations', [DonationController::class, 'store']);
    Route::get('/donations/{donation}', [DonationController::class, 'show']);
    Route::match(['put', 'post'], '/donations/{donation}', [DonationController::class, 'update']);
    Route::delete('/donations/{donation}', [DonationController::class, 'destroy']);
    Route::get('/donations/{donation}/invoice-link', [DonationController::class, 'invoiceLink']);
    Route::get('/donations/{donation}/invoice-pdf', [DonationController::class, 'invoicePdf']);

    Route::middleware('role:admin,pembina')->group(function () {
        Route::get('/pembina/halaqahs', [PembinaController::class, 'halaqahs']);
        Route::get('/pembina/halaqahs/pdf', [PembinaController::class, 'reportPdf']);
        Route::post('/ai/halaqah-insight', [AiController::class, 'halaqahInsight'])->middleware('throttle:ai-action');
    });

    Route::get('/ai/status', [AiController::class, 'status']);
    Route::post('/ai/analyze-proof', [AiController::class, 'analyzeProof'])->middleware('throttle:ai-action');
    Route::get('/ai/volunteer-coaching', [AiController::class, 'volunteerCoaching'])->middleware('throttle:ai-action');
});
