<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SSO Enabled
    |--------------------------------------------------------------------------
    |
    | Aktifkan atau nonaktifkan fitur SSO. Jika false, route SSO tidak
    | akan didaftarkan.
    |
    */
    'enabled' => env('SSO_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | SSO Server URL
    |--------------------------------------------------------------------------
    |
    | URL server SSO Banjar Kabupaten.
    |
    */
    'base_url' => env('SSO_SERVER_URL', 'https://sso.banjarkab.go.id'),

    /*
    |--------------------------------------------------------------------------
    | Client Credentials
    |--------------------------------------------------------------------------
    |
    | Client ID dan Client Secret yang diberikan oleh administrator SSO.
    |
    */
    'client_id' => env('SSO_CLIENT_ID'),
    'client_secret' => env('SSO_CLIENT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Redirect URI
    |--------------------------------------------------------------------------
    |
    | URI callback setelah login di SSO server. Harus sesuai dengan
    | yang didaftarkan di server SSO.
    |
    */
    'redirect_uri' => env('SSO_REDIRECT_URI', 'https://subdomain.banjarkab.go.id/auth/sso/callback'),

    /*
    |--------------------------------------------------------------------------
    | Redirect After Login
    |--------------------------------------------------------------------------
    |
    | Path yang dituju setelah berhasil login via SSO.
    |
    */
    'redirect_after_login' => env('SSO_REDIRECT_AFTER_LOGIN', '/dashboard'),

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | Model User yang digunakan aplikasi. Default: App\Models\User
    |
    */
    'user_model' => env('SSO_USER_MODEL', App\Models\User::class),

    /*
    |--------------------------------------------------------------------------
    | Route Prefix
    |--------------------------------------------------------------------------
    |
    | Prefix untuk route SSO. Default: auth/sso
    |
    */
    'route_prefix' => env('SSO_ROUTE_PREFIX', 'auth/sso'),

    /*
    |--------------------------------------------------------------------------
    | Route Middleware
    |--------------------------------------------------------------------------
    |
    | Middleware yang diterapkan pada route SSO.
    |
    */
    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Admin Handling
    |--------------------------------------------------------------------------
    |
    | Strategi penanganan admin dari SSO:
    | - 'role': Cari user dengan role 'admin' (membutuhkan spatie/laravel-permission)
    | - 'first': Gunakan user pertama di database
    | - 'disabled': Tidak melakukan auto-login admin
    |
    */
    'admin_strategy' => env('SSO_ADMIN_STRATEGY', 'first'),

    /*
    |--------------------------------------------------------------------------
    | Login Route Name
    |--------------------------------------------------------------------------
    |
    | Nama route login aplikasi untuk redirect jika gagal.
    |
    */
    'login_route' => env('SSO_LOGIN_ROUTE', 'login'),

    /*
    |--------------------------------------------------------------------------
    | Dashboard Route Name
    |--------------------------------------------------------------------------
    |
    | Nama route dashboard untuk redirect setelah login berhasil.
    |
    */
    'dashboard_route' => env('SSO_DASHBOARD_ROUTE', 'dashboard'),
];
