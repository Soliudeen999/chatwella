<?php

declare(strict_types=1);

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BroadcastTestController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('auth.reset-password');
});

Route::post('/broadcast-tests/public', [BroadcastTestController::class, 'public'])->name('broadcast-tests.public');

// OAuth callback — no auth middleware; platform redirects here after approval
Route::get('/socials/callback/{platform}', [SocialController::class, 'callback'])
    ->withoutMiddleware('auth:sanctum')
    ->name('socials.callback');

/*
|--------------------------------------------------------------------------
| Socials
|--------------------------------------------------------------------------
*/
Route::middleware([
    'auth:sanctum',
    'ensureUserIsNotSuspended',
    'updateLastActiveAt',
])->group(function (): void {

    Route::prefix('auth')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    Route::as('verify')->middleware('throttle:authentication')->group(function (): void {
        Route::post('/verify-email', [AuthController::class, 'verifyEmail'])->name('user.verify');
        Route::post('/resend-verification-otp', [AuthController::class, 'resendVerificationCode'])->name('user.verification.resend');
    });

    Route::get('/me', [AuthController::class, 'me'])->name('users.me');
    Route::put('/me', [AuthController::class, 'updateMe'])->name('users.updateMe');
    Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');

    Route::middleware(['ensureUserHasBusinessContext', 'verified'])->group(function (): void {

        Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');

        Route::get('/businesses/{business}', [BusinessController::class, 'show'])->name('businesses.show');
        Route::patch('/businesses/{business}/set-current', [BusinessController::class, 'setCurrent'])->name('businesses.set-current');

        // Route::middleware('ensureUserHasBusinessContext')->group(function (): void {
        Route::post('/broadcast-tests/private', [BroadcastTestController::class, 'private'])->name('broadcast-tests.private');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/activity-logs/{activity}', [ActivityLogController::class, 'show'])->name('activity-logs.show');
        Route::resource('/users', UserController::class)->only(['index', 'show', 'update']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.update-status');

        // List / show
        Route::get('/socials', [SocialController::class, 'index'])->name('socials.index');
        Route::get('/socials/{social}', [SocialController::class, 'show'])->name('socials.show');

        // Connect — returns the OAuth redirect URL
        Route::post('/socials/connect', [SocialController::class, 'connect'])->name('socials.connect');

        // Facebook page selection
        Route::get('/socials/{social}/pages', [SocialController::class, 'pages'])->name('socials.pages');
        Route::get('/socials/{social}/pages/saved', [SocialController::class, 'savedSocialPages'])->name('socials.pages.saved');
        Route::post('/socials/{social}/pages/select', [SocialController::class, 'selectPage'])->name('socials.pages.select');

        // Instagram Business via Facebook
        Route::get('/socials/{social}/instagram/accounts', [SocialController::class, 'instagramBusinessAccounts'])->name('socials.instagram.accounts');
        Route::post('/socials/{social}/instagram/connect', [SocialController::class, 'connectInstagramBusinessAccount'])->name('socials.instagram.connect');

        // Subscribed events
        Route::get('/socials/{social}/subscribed-events', [SocialController::class, 'subscribedEvents'])->name('socials.subscribed-events');

        // Token management
        Route::post('/socials/{social}/refresh', [SocialController::class, 'refresh'])->name('socials.refresh');

        // Messaging
        Route::post('/socials/{social}/send-message', [SocialController::class, 'sendMessage'])->name('socials.send-message');

        // Disconnect
        Route::delete('/socials/{social}', [SocialController::class, 'destroy'])->name('socials.destroy');

        // Invite management
        Route::get('/invites', [InviteController::class, 'index'])->name('invites.index');
        Route::post('/invites', [InviteController::class, 'store'])->name('invites.store');
        Route::post('/invites/{invite}/resend', [InviteController::class, 'resend'])->name('invites.resend');

        // Tickets / messages
        Route::prefix('tickets')->group(function (): void {
            Route::get('/', [TicketController::class, 'index'])->name('tickets.index');
            Route::get('/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
            Route::get('/{ticket}/messages', [TicketController::class, 'messages'])->name('tickets.messages.index');
        });

        Route::post('/tickets/{ticket}/messages', [TicketController::class, 'storeMessage'])->name('tickets.messages.store');
        Route::patch('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
        Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.update-status');
    });
});

Route::get('/invites/{invite}', [InviteController::class, 'show'])->name('invites.show');
Route::post('/invites/{invite}/accept', [InviteController::class, 'accept'])->name('invites.accept');
Route::post('/invites/{invite}/decline', [InviteController::class, 'decline'])->name('invites.decline');
