<?php

use App\Http\Controllers\Api\V1\AdController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BrowserLoginController;
use App\Http\Controllers\Api\V1\Fans\AccessController;
use App\Http\Controllers\Api\V1\Fans\ChallengeController;
use App\Http\Controllers\Api\V1\Fans\GroupController;
use App\Http\Controllers\Api\V1\Fans\PeopleController;
use App\Http\Controllers\Api\V1\Fans\PostController;
use App\Http\Controllers\Api\V1\Fans\ProfileController;
use App\Http\Controllers\Api\V1\Fans\SafetyController;
use App\Http\Controllers\Api\V1\Fans\SwitchController;
use App\Http\Controllers\Api\V1\Fans\WishController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\InvitationCodeController;
use App\Http\Controllers\Api\V1\RedeemCodeController;
use App\Http\Controllers\Api\V1\SignatureController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\WaitlistController;
use App\Http\Controllers\Api\V1\WallpaperController;
use App\Http\Controllers\Api\V1\WallpaperTemplateController;
use App\Http\Middleware\InvitationPassword;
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

    // Whether the app shows the Fans tab, read each time it opens
    Route::get('/fans/switch', SwitchController::class)->middleware('throttle:60,1');

    // Invitation codes, listed by a hidden page of the landing page
    Route::prefix('invitations')->middleware(InvitationPassword::class)->group(function () {
        Route::get('/', [InvitationCodeController::class, 'index']);
        Route::patch('/{code}', [InvitationCodeController::class, 'update'])->whereNumber('code');
    });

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
            Route::post('/code', RedeemCodeController::class)->middleware('throttle:codes');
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

        // Fans tab, off by default (config/fans.php), and for signIdol+ only
        Route::prefix('fans')->middleware('fans.open')->group(function () {
            Route::post('/profile', [ProfileController::class, 'store'])->middleware('fans.plus');

            // Suspended, or without signIdol+ any more: a fan still reads why, contests
            // it, withdraws their posts and erases their profile
            Route::middleware('fan:allowed')->group(function () {
                Route::get('/profile', [ProfileController::class, 'show']);
                Route::delete('/profile', [ProfileController::class, 'destroy']);
                Route::get('/notices', [SafetyController::class, 'notices']);
                Route::post('/notices/{id}/contest', [SafetyController::class, 'contest'])->whereUuid('id');
                Route::delete('/posts/{id}', [PostController::class, 'destroy'])->whereUuid('id');
            });

            Route::middleware(['fans.plus', 'fan'])->group(function () {
                Route::patch('/profile', [ProfileController::class, 'update']);
                Route::post('/rules', [ProfileController::class, 'acceptRules']);
                Route::post('/profile/invite-code', [ProfileController::class, 'renewInviteCode'])->middleware('throttle:fan-writes');

                // Other fans and their walls
                Route::get('/people', [PeopleController::class, 'index'])->middleware('throttle:fan-search');
                Route::get('/people/by-code/{code}', [PeopleController::class, 'byCode'])->middleware('throttle:fan-search');
                Route::get('/people/{id}', [PeopleController::class, 'show'])->whereUuid('id');
                Route::get('/people/{id}/posts', [PeopleController::class, 'posts'])->whereUuid('id');
                Route::get('/access', [AccessController::class, 'index']);
                Route::put('/people/{id}/access', [AccessController::class, 'ask'])->whereUuid('id')->middleware('throttle:fan-writes');
                Route::delete('/people/{id}/access', [AccessController::class, 'leave'])->whereUuid('id');
                Route::put('/access/{id}', [AccessController::class, 'accept'])->whereUuid('id');
                Route::delete('/access/{id}', [AccessController::class, 'refuse'])->whereUuid('id');

                // Groups: events, stars, cities and hashtags
                Route::get('/groups', [GroupController::class, 'index']);
                Route::post('/groups', [GroupController::class, 'store'])->middleware('throttle:fan-writes');
                Route::get('/groups/{id}', [GroupController::class, 'show'])->whereUuid('id');
                Route::get('/groups/{id}/posts', [GroupController::class, 'posts'])->whereUuid('id');
                Route::put('/groups/{id}/membership', [GroupController::class, 'join'])->whereUuid('id');
                Route::delete('/groups/{id}/membership', [GroupController::class, 'leave'])->whereUuid('id');

                // Challenges of the events
                Route::get('/challenges/{id}', [ChallengeController::class, 'show'])->whereUuid('id');
                Route::put('/challenges/{id}/entry', [ChallengeController::class, 'join'])->whereUuid('id');
                Route::put('/challenges/{id}/cells/{position}', [ChallengeController::class, 'fill'])->whereUuid('id')->whereNumber('position');
                Route::delete('/challenges/{id}/cells/{position}', [ChallengeController::class, 'clear'])->whereUuid('id')->whereNumber('position');

                Route::get('/posts', [PostController::class, 'index']);
                Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:fan-writes');
                Route::get('/posts/{id}', [PostController::class, 'show'])->whereUuid('id');
                Route::get('/posts/{id}/image', [PostController::class, 'image'])->whereUuid('id')->withoutMiddleware('throttle:api')->middleware('throttle:fan-images');
                Route::put('/posts/{id}/clap', [PostController::class, 'clap'])->whereUuid('id');
                Route::delete('/posts/{id}/clap', [PostController::class, 'unclap'])->whereUuid('id');

                Route::get('/wishes', [WishController::class, 'index']);
                Route::post('/posts/{id}/wish', [WishController::class, 'store'])->whereUuid('id');
                Route::delete('/wishes/{id}', [WishController::class, 'destroy'])->whereUuid('id');

                Route::post('/reports', [SafetyController::class, 'report'])->middleware('throttle:fan-writes');
                Route::get('/blocks', [SafetyController::class, 'blocked']);
                Route::put('/blocks/{id}', [SafetyController::class, 'block'])->whereUuid('id');
                Route::delete('/blocks/{id}', [SafetyController::class, 'unblock'])->whereUuid('id');
            });
        });
    });
});
