<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // SATUSEHAT_SSL_VERIFY=false disables TLS verification (development only);
    // SATUSEHAT_CACERT_PATH points to a custom CA bundle.
    'satusehat' => [
        'ssl_verify' => env('SATUSEHAT_SSL_VERIFY', true),
        'cacert_path' => env('SATUSEHAT_CACERT_PATH'),
    ],

    // Content Plan insights (Instagram API). INSTAGRAM_CACERT_PATH points to a CA bundle when PHP has none
    // (cURL error 60 on WAMP); falls back to the SatuSehat bundle.
    'instagram' => [
        'cacert_path' => env('INSTAGRAM_CACERT_PATH', env('SATUSEHAT_CACERT_PATH')),
    ],

    // MikroTik router (RouterOS API) for the WiFi page in Kos BCL > Pengaturan.
    // The router only accepts API logins from the server's IP (IP > Services > api > Available From).
    'mikrotik' => [
        'host' => env('MIKROTIK_HOST'),
        'port' => (int) env('MIKROTIK_PORT', 8728),
        'user' => env('MIKROTIK_USER'),
        'password' => env('MIKROTIK_PASSWORD'),
        'timeout' => (int) env('MIKROTIK_TIMEOUT', 5),
        // SSID shown to kos tenants next to their hotspot username/password.
        'kos_ssid' => env('MIKROTIK_KOS_SSID', 'BCL Premium Hostel'),
        // WiFi the room TVs use (named in the tenant announcement; its password is not shared with tenants)
        'tv_ssid' => env('MIKROTIK_TV_SSID', 'BCLSquare'),
        // On "Proses Keluar": give the room's hotspot user a new password and disconnect its devices.
        'reset_on_checkout' => (bool) env('MIKROTIK_RESET_ON_CHECKOUT', true),
    ],

];
