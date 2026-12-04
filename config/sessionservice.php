<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Session Service
    |--------------------------------------------------------------------------
    |
    | Connection details for Session Service.
    |
    */

    'connection' => [
        'tenant_id' => env('SESSION_SERVICE_TENANT_ID'),
        'client_id' => env('SESSION_SERVICE_CLIENT_ID'),
        'secret' => env('SESSION_SERVICE_CLIENT_SECRET'),

        'base_url' => env('SESSION_SERVICE_BASE_URL'),
        'redirect_uri' => env('SESSION_SERVICE_REDIRECT_URL'),
        // null = URL of the "logout_callback" route
        'logout_redirect_uri' => env('SESSION_SERVICE_LOGOUT_REDIRECT_URL'),
        'scope' => env('SESSION_SERVICE_SCOPE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Paths are relative to the /sessionservice prefix.
    | The callback route must match the configured redirect_uri, the
    | logout_callback route the logout_redirect_uri (if set).
    | after_logout: redirect target after the Session Service logout.
    |
    */

    'routes' => [
        'login' => '/login',
        'callback' => '/callback',
        'logout' => '/logout',
        'logout_callback' => '/logout/callback',
        'home' => '/',
        'after_logout' => '/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Return Origins
    |--------------------------------------------------------------------------
    |
    | Origins (wildcards allowed, e.g. "https://*.wika.com") the login route
    | may return to via ?return=. APP_URL is always allowed.
    | null = use config('cors.allowed_origins').
    |
    */

    'allowed_return_origins' => null,

];
