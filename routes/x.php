<?php

/*
|--------------------------------------------------------------------------
| X (Twitter) channel routes — WaDesk core.
|--------------------------------------------------------------------------
| Official X API v2. A workspace connects an X account via OAuth 2.0 (PKCE),
| then composes / schedules posts published through POST /2/tweets. Publishing
| only (no DMs). X is pay-per-use, so connecting is BYO-app. Loaded from
| bootstrap/app.php in the same slot as facebook/threads/linkedin.
*/

use App\Http\Controllers\X\XConnectController;
use App\Http\Controllers\X\XInsightsController;
use App\Http\Controllers\X\XPostsController;
use App\Http\Controllers\X\XReplyRuleController;
use App\Http\Controllers\X\XSettingsController;
use Illuminate\Support\Facades\Route;

// ── Connect + compose — session + workspace + plan-gated. ──
Route::middleware(['web', 'auth', 'plan:access_x'])
    ->name('user.x.')
    ->group(function () {
        Route::get('/x',            [XConnectController::class, 'index'])->name('index');
        Route::get('/x/connect',    [XConnectController::class, 'start'])->name('connect');
        Route::get('/x/callback',   [XConnectController::class, 'callback'])->name('callback');
        Route::delete('/x/{account}', [XConnectController::class, 'disconnect'])->whereNumber('account')->name('disconnect');
        Route::post('/x/keys',        [XConnectController::class, 'saveKeys'])->name('keys');

        // Composer & scheduler — sub-gated on x_posts.
        Route::get('/x/posts', [XPostsController::class, 'index'])->name('posts');
        Route::middleware('plan:x_posts')->group(function () {
            Route::get('/x/posts/create',    [XPostsController::class, 'create'])->name('posts.create');
            Route::post('/x/posts',          [XPostsController::class, 'store'])->name('posts.store');
            Route::delete('/x/posts/{post}', [XPostsController::class, 'destroy'])->whereNumber('post')->name('posts.destroy');
        });

        // Mention auto-reply — sub-gated on x_replies.
        Route::middleware('plan:x_replies')->group(function () {
            Route::get('/x/replies',                [XReplyRuleController::class, 'index'])->name('replies');
            Route::post('/x/replies',               [XReplyRuleController::class, 'store'])->name('replies.store');
            Route::post('/x/replies/{rule}/toggle', [XReplyRuleController::class, 'toggle'])->whereNumber('rule')->name('replies.toggle');
            Route::delete('/x/replies/{rule}',      [XReplyRuleController::class, 'destroy'])->whereNumber('rule')->name('replies.destroy');
        });

        // Insights dashboard — sub-gated on x_insights.
        Route::get('/x/insights', [XInsightsController::class, 'index'])->middleware('plan:x_insights')->name('insights');
    });

// ── Admin credentials page. ──
Route::middleware(['web', 'auth', 'admin'])->prefix('admin/settings')->name('admin.settings.')
    ->group(function () {
        Route::get('/x',  [XSettingsController::class, 'settings'])->name('x');
        Route::post('/x', [XSettingsController::class, 'save'])->name('x.save');
    });

// ── Health ping ──
Route::middleware('web')->get('/x/_health', fn () => response()->json(['ok' => true, 'channel' => 'x', 'version' => '1.0.0']));
