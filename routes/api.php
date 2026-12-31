<?php

use App\Http\Controllers\Api\V1\AdController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BrowserLoginController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\SignatureController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\WaitlistController;
use App\Http\Controllers\Api\V1\WallpaperController;
use App\Http\Controllers\Api\V1\WallpaperTemplateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Public Auth Routes (with rate limiting)
    Route::prefix('auth')->middleware('throttle:auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/email', [AuthController::class, 'email']);

        // Password Reset
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);

        // OAuth Authentication
        Route::post('/oauth/apple', [AuthController::class, 'oauthApple']);
        Route::post('/oauth/google', [AuthController::class, 'oauthGoogle']);
        Route::controller(BrowserLoginController::class)
            ->prefix('oauth/{provider}')
            ->whereIn('provider', array_keys(BrowserLoginController::PROVIDERS))
            ->group(function () {
                Route::get('/start', 'start');
                Route::get('/callback', 'callback');
                Route::post('/', 'login');
            });
    });

    // Session upkeep, called by the app itself
    Route::prefix('auth')->middleware('throttle:60,1')->group(function () {
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    // Waitlist, called by the landing page
    Route::post('/waitlist', [WaitlistController::class, 'store'])->middleware('throttle:10,1,waitlist');

    // Switches of the ads, read by the app each time it opens
    Route::get('/ads', AdController::class)->middleware('throttle:60,1');

    // Protected Routes (require JWT authentication)
    Route::middleware(['auth.jwt', 'throttle:api'])->group(function () {
        // Account
        Route::get('/me', [AuthController::class, 'me']);
        Route::delete('/me', [AuthController::class, 'deleteAccount'])->middleware('throttle:auth');

        // MFA Management
        Route::prefix('auth/mfa')->group(function () {
            Route::post('/setup', [AuthController::class, 'setupMfa']);
            Route::post('/verify', [AuthController::class, 'verifyMfa']);
            Route::post('/disable', [AuthController::class, 'disableMfa']);
        });

        // Subscription Management
        Route::prefix('subscription')->group(function () {
            Route::get('/plans', [SubscriptionController::class, 'plans']);
            Route::get('/status', [SubscriptionController::class, 'status']);
            Route::get('/', [SubscriptionController::class, 'show']);
            Route::post('/cancel', [SubscriptionController::class, 'cancel']);
        });

        // Analytics & User Stats
        Route::prefix('analytics')->group(function () {
            Route::get('/stats', [AnalyticsController::class, 'stats']);
            Route::get('/events', [AnalyticsController::class, 'events']);
        });

        // Feedback & Support
        Route::prefix('feedback')->group(function () {
            Route::post('/', [FeedbackController::class, 'store']);
            Route::get('/', [FeedbackController::class, 'index']);
            Route::get('/stats', [FeedbackController::class, 'stats']);
        });

        // Signatures Management
        Route::prefix('signatures')->group(function () {
            Route::get('/', [SignatureController::class, 'index']);
            Route::post('/', [SignatureController::class, 'store']);
            Route::get('/{id}', [SignatureController::class, 'show']);
            Route::get('/{id}/{file}', [SignatureController::class, 'file'])->whereIn('file', ['image', 'photo']);
            Route::post('/{id}', [SignatureController::class, 'update']); // POST for file upload support
            Route::delete('/{id}', [SignatureController::class, 'destroy']);
        });

        // Wallpaper Templates (Browse)
        Route::prefix('wallpaper-templates')->group(function () {
            Route::get('/', [WallpaperTemplateController::class, 'index']);
            Route::get('/{id}', [WallpaperTemplateController::class, 'show']);
        });

        // Wallpapers Management
        Route::prefix('wallpapers')->group(function () {
            Route::get('/', [WallpaperController::class, 'index']);
            Route::post('/', [WallpaperController::class, 'store']); // Generate wallpaper
            Route::get('/{id}', [WallpaperController::class, 'show']);
            Route::delete('/{id}', [WallpaperController::class, 'destroy']);
        });
    });
});
