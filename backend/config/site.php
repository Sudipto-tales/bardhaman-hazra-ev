<?php

/*
 * Public website pages (Step 16). Views: resources/views/site/<page>.blade.php, generated from html/website/
 * by html/website/tools/to-blade.py. Route name: site.<page>.
 */
return [
    // page => URI. "/privacy" stays the field-employee tracking notice the app opens.
    'pages' => [
        'index' => '/',
        'models' => 'models',
        'ev-details' => 'ev-details',
        'our-story' => 'our-story',
        'showroom' => 'showroom',
        'test-ride' => 'test-ride',
        'service-support' => 'service-support',
        'warranty-policy' => 'warranty-policy',
        'warranty-registration' => 'warranty-registration',
        'extended-warranty' => 'extended-warranty',
        'become-a-dealer' => 'become-a-dealer',
        'contact' => 'contact',
        'career' => 'career',
        'contest' => 'contest',
        'app-download-page' => 'app-download-page',
        'blog' => 'blog',
        'blog-single' => 'blog-single',
        'news' => 'news',
        'news-single' => 'news-single',
        'privacy' => 'privacy-policy',
        'terms' => 'terms',
    ],

    // Pages whose backend calls are not built yet (16c-2 OTP + warranty, 16c-3 careers + contest): they keep
    // the design's prototype mode (nothing sent). All other pages post their forms to /api/*.
    'prototype' => [
        'warranty-policy',
        'warranty-registration',
        'extended-warranty',
        'career',
        'contest',
    ],

    // test rides booked per showroom per hourly slot (Step 16c)
    'test_ride_slot_capacity' => 1,

    // old file names with no page of their own => page
    'aliases' => [
        'warranty-free' => 'warranty-registration',
        'warranty-paid' => 'extended-warranty',
        'dealer-locator' => 'showroom',
    ],
];
