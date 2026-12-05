<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Meta Graph API Version
    |--------------------------------------------------------------------------
    |
    | Single source of truth for Meta Graph API calls across WhatsApp Cloud,
    | Facebook Pages, Messenger, Lead Ads, and Marketing API (CTWA).
    | Individual channels may still be overridden in Admin → Channel Settings.
    |
    */
    'graph_version' => env('META_GRAPH_VERSION', 'v26.0'),
];
