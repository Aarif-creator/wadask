<?php

/*
|--------------------------------------------------------------------------
| Native email channel routes — part of WaDesk core (IMAP + SMTP).
|--------------------------------------------------------------------------
|
| Email is a non-WhatsApp channel modelled on SMS: a mailbox is connected with
| its own IMAP/SMTP credentials (EmailAccount), inbound lands in the unified team
| inbox via the request-driven poller, and replies/campaigns go out over SMTP.
| This is the NATIVE path — it does not depend on the external MailTrixy app
| (whose mirror routes `/email/available|link|unlink|sync` and `/api/email/flow-*`
| remain for workspaces still connected that way; the two coexist).
|
| Every action answers JSON so the connect sheet on the Channels page stays
| on-page, the way the WhatsApp device connect does. Loaded from bootstrap/app.php
| in the same slot as sms.php — BEFORE the workspace-slug catch-all.
|
*/

use App\Http\Controllers\Email\EmailConnectController;
use App\Http\Controllers\Email\EmailSettingsController;
use App\Http\Controllers\Email\EmailTemplateController;
use Illuminate\Support\Facades\Route;

// Plan-gated: email is a paid channel, so the whole surface requires
// access_email (mirrors sms/telegram). There are no provider webhooks — email
// has none; inbound is polled by SweepEmailMailboxes.
Route::middleware(['web', 'auth', 'plan:access_email'])
    ->prefix('email')
    ->name('user.email.')
    ->group(function () {
        Route::get('/', [EmailSettingsController::class, 'index'])->name('index');
        Route::post('/connect', [EmailConnectController::class, 'store'])->name('connect');

        // One-click OAuth connect (Gmail / Outlook). start() hands back an
        // authorize URL opened in a popup; callback() lands the redirect and
        // posts the result back to the opener.
        Route::post('/oauth/{provider}/start', [EmailConnectController::class, 'oauthStart'])
            ->whereIn('provider', ['google', 'microsoft'])->name('oauth.start');
        Route::get('/oauth/{provider}/callback', [EmailConnectController::class, 'oauthCallback'])
            ->whereIn('provider', ['google', 'microsoft'])->name('oauth.callback');

        Route::post('/{id}/toggle', [EmailConnectController::class, 'toggle'])->whereNumber('id')->name('toggle');
        Route::post('/{id}/fetch', [EmailConnectController::class, 'fetch'])->whereNumber('id')->name('fetch');
        Route::delete('/{id}', [EmailConnectController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

// ── Email templates — the visual (GrapesJS) builder + library. Plan-gated the
//    same as the channel; picked as an email campaign's content. ──
Route::middleware(['web', 'auth', 'plan:access_email'])
    ->prefix('email-templates')
    ->name('user.email-templates.')
    ->group(function () {
        Route::get('/', [EmailTemplateController::class, 'index'])->name('index');
        Route::get('/create', [EmailTemplateController::class, 'create'])->name('create');
        Route::post('/', [EmailTemplateController::class, 'store'])->name('store');
        Route::get('/api/list', [EmailTemplateController::class, 'apiList'])->name('api.list');
        Route::get('/{id}/edit', [EmailTemplateController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::post('/{id}', [EmailTemplateController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [EmailTemplateController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

// ── Email open/click tracking — PUBLIC (no auth, no CSRF). The signed token in
//    the path is the key; a hit can only flip a recipient to read/clicked, never
//    read data out. These feed the campaign analytics (delivered/read/clicked).
Route::middleware('web')
    ->prefix('e')
    ->name('email.track.')
    ->group(function () {
        Route::get('/o/{campaign}/{contact}/{token}', [\App\Http\Controllers\Email\EmailTrackingController::class, 'open'])
            ->whereNumber('campaign')->whereNumber('contact')->name('open');
        Route::get('/c/{campaign}/{contact}/{token}', [\App\Http\Controllers\Email\EmailTrackingController::class, 'click'])
            ->whereNumber('campaign')->whereNumber('contact')->name('click');
    });
