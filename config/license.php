<?php

/*
|--------------------------------------------------------------------------
| Licence Verification
|--------------------------------------------------------------------------
| Remote endpoint used by the installer, admin Updater, and add-on manager
| to verify purchase codes and domain bindings.
*/

return [
    'verify_url' => env('LICENSE_VERIFY_URL', 'https://codemeonline.in/api/verify'),
];
