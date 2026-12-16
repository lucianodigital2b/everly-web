<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitationPageController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\StoreLinkController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('pt', HomeController::class)->defaults('locale', 'pt_BR')->name('home.pt');

// The guest invite page. Unauthenticated by design — the qr_code_token in the
// URL is the credential, exactly as it is for the API's /api/upload/{token}.
// Same path shape as that endpoint on purpose: the app's deep link, the QR and
// this page then all read as one address with different prefixes.
Route::middleware('throttle:guest-uploads')->group(function (): void {
    Route::get('upload/{token}', [JoinController::class, 'show'])->name('join');
    Route::get('upload/{token}/album', [JoinController::class, 'album'])->name('join.album');
});

// The link for bios and posts: records the visit (utm_* included), then opens
// the App Store. Example: /app?utm_source=instagram&utm_medium=social&utm_campaign=ig_bio
Route::get('app', StoreLinkController::class)->name('store-link');

// The couple's animated wedding invitation, sent to guests on WhatsApp. Public:
// the random token is the only key. Same throttle as the guest upload pages.
Route::get('c/{token}', InvitationPageController::class)
    ->middleware('throttle:guest-uploads')
    ->name('invitation.show');

// Public pages the App Store listing links to (privacy policy and support URL).
Route::view('privacy', 'legal.privacy')->name('privacy');
Route::view('support', 'legal.support')->name('support');
Route::view('delete-account', 'legal.delete-account')->name('delete-account');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
