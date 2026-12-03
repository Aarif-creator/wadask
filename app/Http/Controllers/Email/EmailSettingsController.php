<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/**
 * Native email channel settings.
 *
 * Email is connected and managed entirely from the Channels hub (/devices) via
 * the connect modal — the same place every other channel is added — so there is
 * no separate settings page to maintain. This entry point (and the sidebar
 * "Email" item) simply lands the operator there with the modal ready to open.
 */
class EmailSettingsController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->to(url('/devices') . '#connect-email');
    }
}
