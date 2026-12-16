<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Audience (`aud`) that identity tokens from the mobile app must carry.
    // Comma-separated, like Apple's: every OAuth client whose ID tokens we accept
    // (the Android app's tokens carry the *web* client id of its Cloud project).
    'google' => [
        'client_id' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('GOOGLE_CLIENT_ID', ''))
        ))),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // Sign in with Apple. `client_ids` is a comma-separated list because the app
    // ships three bundle ids (production / .dev / .preview, see the mobile
    // repo's app.config.js) and each mints identity tokens with its own `aud`.
    // The first entry is the primary — the one the .p8 key is registered
    // against, used when calling Apple's token and revoke endpoints.
    'apple' => [
        'client_ids' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('APPLE_CLIENT_ID', ''))
        ))),
        // Credentials for the ES256 client secret. Only revocation needs these;
        // sign-in verifies tokens against Apple's public JWKS and works without.
        'team_id' => env('APPLE_TEAM_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        'private_key' => env('APPLE_PRIVATE_KEY'),
        'private_key_path' => env('APPLE_PRIVATE_KEY_PATH'),
    ],

    // RevenueCat sends this exact string in the Authorization header of every
    // webhook (configured on the RevenueCat webhook screen). The endpoint
    // fails closed when it's unset, so no unauthenticated payload is processed.
    'revenuecat' => [
        'webhook_auth' => env('REVENUECAT_WEBHOOK_AUTH'),
    ],

    // The in-app assistant (ChatService). V4 reasons before answering unless
    // told not to, which made DailyHair's replies take 12-47 s and time out;
    // with thinking disabled they come back in ~3 s.
    'deepseek' => [
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'api_key' => env('DEEPSEEK_API_KEY'),
        'model' => env('DEEPSEEK_MODEL', 'deepseek-v4-flash'),
        'timeout' => (int) env('DEEPSEEK_TIMEOUT', 45),
        'thinking' => env('DEEPSEEK_THINKING', 'disabled'),
    ],

];
