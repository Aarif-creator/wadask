<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Public, signed unsubscribe / re-subscribe endpoints for admin email
 * campaigns. The link in every campaign email is a signed URL
 * (URL::signedRoute), so no login is needed and the link can't be forged.
 * Honours RFC 8058 one-click POST too.
 *
 * Opting out affects MARKETING/campaign email only — transactional mail
 * (password reset, verification, invites) ignores email_opt_out_at.
 */
class EmailUnsubscribeController extends Controller
{
    public function unsubscribe(Request $request, int $user)
    {
        $model = User::find($user);
        if ($model && is_null($model->email_opt_out_at)) {
            $model->forceFill(['email_opt_out_at' => now()])->save();
        }

        // One-click (List-Unsubscribe-Post) — the mail client POSTs and wants a
        // bare 200, not an HTML page.
        if ($request->isMethod('post')) {
            return response('', 200);
        }

        return view('email.unsubscribe', [
            'mode'          => 'unsubscribed',
            'appName'       => config('app.name'),
            'email'         => $model?->email,
            // A safe way back for an accidental click — a signed re-subscribe link.
            'resubscribeUrl'=> $model ? URL::signedRoute('email.resubscribe', ['user' => $model->id]) : null,
        ]);
    }

    /** Clears the opt-out so the user receives campaign email again. */
    public function resubscribe(Request $request, int $user)
    {
        $model = User::find($user);
        if ($model && ! is_null($model->email_opt_out_at)) {
            $model->forceFill(['email_opt_out_at' => null])->save();
        }

        return view('email.unsubscribe', [
            'mode'    => 'resubscribed',
            'appName' => config('app.name'),
            'email'   => $model?->email,
        ]);
    }
}
