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

    // SMS for website OTPs (Step 16c). 'log' writes messages to the Laravel log; a real provider is picked at deploy.
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    // Admin live map (Step 14). Both optional: empty = "Map not set up yet", the rest of the page works.
    'google_maps' => [
        'js_key' => env('GOOGLE_MAPS_JS_KEY'),
        'map_id' => env('GOOGLE_MAPS_MAP_ID'),
    ],

];
