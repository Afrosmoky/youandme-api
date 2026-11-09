<?php

use App\Http\Controllers\QrRedirectController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/privacy', 'privacy');
Route::view('/child-safety', 'child-safety');
// Account deletion page: Google Play's Data safety form links here, and it is
// the way to ask for deletion without access to the app.
Route::view('/delete-account', 'delete-account');
// Support page: the App Store Support URL points here, and App Review checks
// that it resolves and offers a real way to reach us.
Route::view('/kontakt', 'kontakt');

// QR code redirect: the address printed on stickers and flyers. No session, no
// cookies (the web group would set two on every scan, and write a session row),
// so a scan leaves nothing on the phone. Throttled per client IP; the limiter
// keeps only a hash of it, in the cache, never in qr_visits.
Route::get('/get', QrRedirectController::class)
    ->middleware('throttle:60,1')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ]);
