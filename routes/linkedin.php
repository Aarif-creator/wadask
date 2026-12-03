<?php

/*
|--------------------------------------------------------------------------
| LinkedIn channel routes — WaDesk core.
|--------------------------------------------------------------------------
| Official LinkedIn API. A workspace connects a LinkedIn profile (and, when the
| Community Management product is approved, Company Pages) via OAuth, then
| composes / schedules shares published through /v2/ugcPosts. Publishing only —
| LinkedIn exposes no messaging/DM API to self-serve apps. Loaded from
| bootstrap/app.php in the same slot as facebook/threads.
*/

use App\Http\Controllers\LinkedIn\LinkedInConnectController;
use App\Http\Controllers\LinkedIn\LinkedInPostsController;
use App\Http\Controllers\LinkedIn\LinkedInReplyRuleController;
use App\Http\Controllers\LinkedIn\LinkedInSettingsController;
use Illuminate\Support\Facades\Route;

// ── Connect + compose — session + workspace + plan-gated. ──
Route::middleware(['web', 'auth', 'plan:access_linkedin'])
    ->name('user.linkedin.')
    ->group(function () {
        Route::get('/linkedin',            [LinkedInConnectController::class, 'index'])->name('index');
        Route::get('/linkedin/connect',    [LinkedInConnectController::class, 'start'])->name('connect');
        Route::get('/linkedin/callback',   [LinkedInConnectController::class, 'callback'])->name('callback');
        Route::delete('/linkedin/{account}', [LinkedInConnectController::class, 'disconnect'])->whereNumber('account')->name('disconnect');
        Route::post('/linkedin/keys',       [LinkedInConnectController::class, 'saveKeys'])->name('keys');
        Route::post('/linkedin/pages/sync', [LinkedInConnectController::class, 'syncPages'])->name('pages.sync');

        // Composer & scheduler — sub-gated on linkedin_posts.
        Route::get('/linkedin/posts', [LinkedInPostsController::class, 'index'])->name('posts');
        Route::middleware('plan:linkedin_posts')->group(function () {
            Route::get('/linkedin/posts/create',    [LinkedInPostsController::class, 'create'])->name('posts.create');
            Route::post('/linkedin/posts',          [LinkedInPostsController::class, 'store'])->name('posts.store');
            Route::delete('/linkedin/posts/{post}', [LinkedInPostsController::class, 'destroy'])->whereNumber('post')->name('posts.destroy');
        });

        // Comment auto-reply — sub-gated on linkedin_replies.
        Route::middleware('plan:linkedin_replies')->group(function () {
            Route::get('/linkedin/replies',                [LinkedInReplyRuleController::class, 'index'])->name('replies');
            Route::post('/linkedin/replies',               [LinkedInReplyRuleController::class, 'store'])->name('replies.store');
            Route::post('/linkedin/replies/{rule}/toggle', [LinkedInReplyRuleController::class, 'toggle'])->whereNumber('rule')->name('replies.toggle');
            Route::delete('/linkedin/replies/{rule}',      [LinkedInReplyRuleController::class, 'destroy'])->whereNumber('rule')->name('replies.destroy');
        });
    });

// ── Admin credentials page. ──
Route::middleware(['web', 'auth', 'admin'])->prefix('admin/settings')->name('admin.settings.')
    ->group(function () {
        Route::get('/linkedin',  [LinkedInSettingsController::class, 'settings'])->name('linkedin');
        Route::post('/linkedin', [LinkedInSettingsController::class, 'save'])->name('linkedin.save');
    });

// ── Health ping ──
Route::middleware('web')->get('/linkedin/_health', fn () => response()->json(['ok' => true, 'channel' => 'linkedin', 'version' => '1.0.0']));
