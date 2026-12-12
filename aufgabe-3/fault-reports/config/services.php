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

    // Claude, for "Suggest priority". The key is secret: .env locally, Secret
    // Manager in production.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        // Set here, so an ANTHROPIC_BASE_URL in the environment can't send
        // reports and the key to another server (review R12).
        'base_url' => 'https://api.anthropic.com',
        // In seconds. The SDK doesn't enforce a timeout itself; the HTTP client
        // does (finding A2).
        'timeout' => 10,
        'connect_timeout' => 3,
        // No automatic retry: before a retry the SDK waits as long as the
        // server's "retry-after" asks, without any limit, while a person is
        // waiting (review R1). So one attempt of at most 10 seconds; after a
        // failure the person sees "try again".
        'max_retries' => 0,
    ],

    // Firebase Authentication. None of these values is secret: the project ID
    // is part of every ID token ("aud"), and the web config is meant to be in
    // the browser ("non-secret identifiers", research.md topic 9, F11).
    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'api_key' => env('FIREBASE_API_KEY'),
        'auth_domain' => env('FIREBASE_AUTH_DOMAIN'),
        'app_id' => env('FIREBASE_APP_ID'),
    ],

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

];
