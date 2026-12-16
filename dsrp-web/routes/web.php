<?php

use App\Http\Controllers\Web\Admin\ActivityLogController;
use App\Http\Controllers\Web\Admin\AiInsightController;
use App\Http\Controllers\Web\Admin\HalaqahController;
use App\Http\Controllers\Web\Admin\MasterContentController;
use App\Http\Controllers\Web\Admin\RekapController;
use App\Http\Controllers\Web\Admin\SettingController;
use App\Http\Controllers\Web\Admin\UserManagementController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PortalController;
use App\Http\Controllers\Web\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/tentang-kami', [PublicSiteController::class, 'about'])->name('public.about');
Route::get('/relawan', [PublicSiteController::class, 'volunteers'])->name('public.volunteers');
Route::get('/relawan-dsrp', [PublicSiteController::class, 'volunteers'])->name('public.volunteers.legacy');
Route::get('/program', [PublicSiteController::class, 'campaigns'])->name('public.campaigns.index');
Route::get('/program/{campaign:slug}', [PublicSiteController::class, 'campaignShow'])->name('public.campaigns.show');
Route::post('/program/{campaign:slug}/donasi', [PublicSiteController::class, 'storePublicDonation'])
    ->middleware('throttle:public-donation')
    ->name('public.donations.store');
Route::get('/donasi/status/{invoiceNumber}', [PublicSiteController::class, 'donationStatus'])->name('public.donations.status');
Route::post('/donasi/status/{invoiceNumber}/bukti', [PublicSiteController::class, 'uploadPublicProof'])
    ->middleware('throttle:public-donation')
    ->name('public.donations.upload-proof');
Route::get('/donasi/status/{invoiceNumber}/kuitansi', [PublicSiteController::class, 'publicInvoicePdf'])
    ->name('public.donations.invoice');
Route::get('/cek-kuitansi/{invoiceNumber}', [PublicSiteController::class, 'verifyInvoice'])
    ->name('public.donations.verify');
Route::get('/artikel', [PublicSiteController::class, 'articles'])->name('public.articles.index');
Route::get('/artikel/{article:slug}', [PublicSiteController::class, 'articleShow'])->name('public.articles.show');
Route::get('/kalkulator-zakat', [PublicSiteController::class, 'zakatCalculator'])->name('public.zakat');
Route::get('/unduh-apk', [PublicSiteController::class, 'downloadApk'])->name('public.apk.download');
Route::get('/offline', [PublicSiteController::class, 'offline'])->name('pwa.offline');
Route::get('/manifest.json', [PublicSiteController::class, 'manifest'])->name('pwa.manifest');
Route::get('/sw.js', [PublicSiteController::class, 'serviceWorker'])->name('pwa.sw');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/donasi/baru', [PortalController::class, 'createDonation'])->name('donations.create');
    Route::post('/donasi', [PortalController::class, 'storeDonation'])->name('donations.store');
    Route::post('/donasi/ocr-bukti', [PortalController::class, 'analyzeDraftProof'])
        ->middleware('throttle:ai-action')
        ->name('donations.ocr');
    Route::get('/donasi/{donation}/edit', [PortalController::class, 'editDonation'])->name('donations.edit');
    Route::put('/donasi/{donation}', [PortalController::class, 'updateDonation'])->name('donations.update');
    Route::delete('/donasi/{donation}', [PortalController::class, 'destroyDonation'])->name('donations.destroy');
    Route::post('/ai-coaching', [PortalController::class, 'volunteerAiCoaching'])
        ->middleware('throttle:ai-action')
        ->name('ai.coaching');
    Route::get('/riwayat', [PortalController::class, 'history'])->name('history');
    Route::get('/ranking', [PortalController::class, 'ranking'])->name('ranking');
    Route::get('/profil', [PortalController::class, 'profile'])->name('profile');
    Route::post('/profil', [PortalController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profil/foto', [PortalController::class, 'uploadPhoto'])->name('profile.photo');
    Route::delete('/profil/foto', [PortalController::class, 'deletePhoto'])->name('profile.photo.delete');
    Route::get('/faq', [PortalController::class, 'faq'])->name('faq');
    Route::get('/invoice/{donation}', [PortalController::class, 'invoicePdf'])->name('invoice');

    Route::middleware('role:admin,pembina')->group(function () {
        Route::get('/pembina', [PortalController::class, 'pembina'])->name('pembina');
        Route::get('/pembina/pdf', [PortalController::class, 'pembinaPdf'])->name('pembina.pdf');
        Route::post('/pembina/ai-insight', [PortalController::class, 'pembinaAiInsight'])
            ->middleware('throttle:ai-action')
            ->name('pembina.ai');
    });
});

Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');
    Route::patch('/rekap/{donation}/verify', [RekapController::class, 'verify'])->name('rekap.verify');
    Route::post('/rekap/{donation}/analyze-proof', [RekapController::class, 'analyzeProof'])
        ->middleware('throttle:ai-action')
        ->name('rekap.analyze-proof');
    Route::delete('/rekap/{donation}', [RekapController::class, 'destroy'])->name('rekap.destroy');
    Route::get('/rekap/export-csv', [RekapController::class, 'exportCsv'])->name('rekap.export-csv');

    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/import-csv', [UserManagementController::class, 'importCsv'])->name('users.import-csv');

    Route::get('/halaqahs', [HalaqahController::class, 'index'])->name('halaqahs.index');
    Route::post('/halaqahs', [HalaqahController::class, 'store'])->name('halaqahs.store');
    Route::put('/halaqahs/{halaqah}', [HalaqahController::class, 'update'])->name('halaqahs.update');
    Route::delete('/halaqahs/{halaqah}', [HalaqahController::class, 'destroy'])->name('halaqahs.destroy');

    Route::get('/master', [MasterContentController::class, 'index'])->name('master.index');

    Route::post('/master/banners', [MasterContentController::class, 'storeBanner'])->name('master.banners.store');
    Route::put('/master/banners/{banner}', [MasterContentController::class, 'updateBanner'])->name('master.banners.update');
    Route::patch('/master/banners/{banner}/toggle', [MasterContentController::class, 'toggleBanner'])->name('master.banners.toggle');
    Route::delete('/master/banners/{banner}', [MasterContentController::class, 'destroyBanner'])->name('master.banners.destroy');

    Route::post('/master/packages', [MasterContentController::class, 'storePackage'])->name('master.packages.store');
    Route::put('/master/packages/{package}', [MasterContentController::class, 'updatePackage'])->name('master.packages.update');
    Route::patch('/master/packages/{package}/toggle', [MasterContentController::class, 'togglePackage'])->name('master.packages.toggle');
    Route::delete('/master/packages/{package}', [MasterContentController::class, 'destroyPackage'])->name('master.packages.destroy');

    Route::post('/master/channels', [MasterContentController::class, 'storeChannel'])->name('master.channels.store');
    Route::put('/master/channels/{channel}', [MasterContentController::class, 'updateChannel'])->name('master.channels.update');
    Route::patch('/master/channels/{channel}/toggle', [MasterContentController::class, 'toggleChannel'])->name('master.channels.toggle');
    Route::delete('/master/channels/{channel}', [MasterContentController::class, 'destroyChannel'])->name('master.channels.destroy');

    Route::post('/master/campaigns', [MasterContentController::class, 'storeCampaign'])->name('master.campaigns.store');
    Route::put('/master/campaigns/{campaign}', [MasterContentController::class, 'updateCampaign'])->name('master.campaigns.update');
    Route::patch('/master/campaigns/{campaign}/toggle', [MasterContentController::class, 'toggleCampaign'])->name('master.campaigns.toggle');
    Route::delete('/master/campaigns/{campaign}', [MasterContentController::class, 'destroyCampaign'])->name('master.campaigns.destroy');

    Route::post('/master/articles', [MasterContentController::class, 'storeArticle'])->name('master.articles.store');
    Route::put('/master/articles/{article}', [MasterContentController::class, 'updateArticle'])->name('master.articles.update');
    Route::patch('/master/articles/{article}/toggle', [MasterContentController::class, 'toggleArticle'])->name('master.articles.toggle');
    Route::delete('/master/articles/{article}', [MasterContentController::class, 'destroyArticle'])->name('master.articles.destroy');

    Route::post('/master/volunteers', [MasterContentController::class, 'storeVolunteerCard'])->name('master.volunteers.store');
    Route::put('/master/volunteers/{volunteerCard}', [MasterContentController::class, 'updateVolunteerCard'])->name('master.volunteers.update');
    Route::patch('/master/volunteers/{volunteerCard}/toggle', [MasterContentController::class, 'toggleVolunteerCard'])->name('master.volunteers.toggle');
    Route::delete('/master/volunteers/{volunteerCard}', [MasterContentController::class, 'destroyVolunteerCard'])->name('master.volunteers.destroy');

    Route::patch('/master/about', [MasterContentController::class, 'updateAbout'])->name('master.about.update');

    Route::get('/ai-insights', [AiInsightController::class, 'index'])->name('ai.index');
    Route::post('/ai-insights/generate', [AiInsightController::class, 'generate'])
        ->middleware('throttle:ai-action')
        ->name('ai.generate');

    Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-gemini', [SettingController::class, 'testGemini'])
        ->middleware('throttle:ai-action')
        ->name('settings.test-gemini');
    Route::post('/settings/test-tripay', [SettingController::class, 'testTripay'])->name('settings.test-tripay');
});
