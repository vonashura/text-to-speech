<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\TwitchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OverlayController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StreamSettingsController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Middleware\AdminMiddleware;
use Illuminate\Support\Facades\Route;

// ── Landing Page ──────────────────────────────────────────────────────────────
Route::get('/', function () {
    return view('welcome');
})->name('home');

// ── Overlay OBS (ruta pública con token único por usuario) ────────────────────
Route::get('/overlay/{token}', [OverlayController::class, 'show'])
    ->name('overlay.show');

// ── Stripe Webhook (firma verificada por Cashier) ─────────────────────────────
Route::post('/stripe/webhook', [\App\Http\Controllers\StripeWebhookController::class, 'handleWebhook'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('cashier.webhook');

// ── Rutas autenticadas ────────────────────────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Perfil (generado por Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Configuración TTS
    Route::get('/settings/tts', [StreamSettingsController::class, 'edit'])->name('settings.tts');
    Route::patch('/settings/tts', [StreamSettingsController::class, 'update'])->name('settings.tts.update');
    Route::post('/settings/tts/toggle', [StreamSettingsController::class, 'toggleBot'])->name('settings.tts.toggle');
    Route::post('/settings/overlay/regenerate', [StreamSettingsController::class, 'regenerateOverlayToken'])->name('settings.overlay.regenerate');

    // Suscripciones Stripe
    Route::get('/planes', [SubscriptionController::class, 'index'])->name('subscription.plans');
    Route::post('/suscripcion/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::get('/suscripcion/exito', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::get('/suscripcion/portal', [SubscriptionController::class, 'billingPortal'])->name('subscription.billing');
    Route::post('/suscripcion/cancelar', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');

    // OAuth Twitch
    Route::get('/auth/twitch', [TwitchController::class, 'redirect'])->name('auth.twitch');
    Route::get('/auth/twitch/callback', [TwitchController::class, 'callback'])->name('auth.twitch.callback');
    Route::delete('/auth/twitch', [TwitchController::class, 'disconnect'])->name('auth.twitch.disconnect');
});

// ── Panel de Super Admin ──────────────────────────────────────────────────────
Route::middleware(['auth', AdminMiddleware::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::get('/usuarios', [AdminController::class, 'users'])->name('users');
        Route::post('/usuarios/{user}/pro', [AdminController::class, 'promoteToPro'])->name('users.pro');
        Route::delete('/usuarios/{user}/pro', [AdminController::class, 'demoteToFree'])->name('users.free');
    });

require __DIR__ . '/auth.php';
