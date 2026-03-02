<?php

use Illuminate\Support\Facades\Route;
use Banjarkab\SsoClient\Http\Controllers\SSOController;

/*
|--------------------------------------------------------------------------
| SSO Client Routes
|--------------------------------------------------------------------------
|
| Route-route ini didaftarkan secara otomatis oleh SsoClientServiceProvider
| ketika SSO_ENABLED=true di .env.
|
*/

Route::group([
    'prefix'     => config('sso.route_prefix', 'auth/sso'),
    'middleware' => config('sso.middleware', ['web']),
], function () {
    Route::get('/', [SSOController::class, 'redirectToSSO'])->name('sso.login');
    Route::get('/callback', [SSOController::class, 'handleCallback'])->name('sso.callback');
    Route::post('/logout', [SSOController::class, 'logout'])->name('sso.logout');
});

// Health check (API-style, no session middleware)
Route::get('/api/sso/health', [SSOController::class, 'health'])->name('sso.health');
