<?php

// Sent to the app on login and /me. Change here → app picks it up on next /me call.
return [
    'interval_moving_sec' => 10,
    'interval_still_sec' => 60,
    'min_distance_m' => 10,
    'max_accuracy_m' => 30,      // drop points less accurate than this
    'max_heartbeat_accuracy_m' => 100, // is_heartbeat points (still, often Wi-Fi/cell fix) keep the map "alive"
    'max_speed_kmh' => 150,      // drop GPS jumps faster than this
    'upload_every_min' => 3,
    'max_backlog_days' => 7,     // server drops points older than this (raise to 30 for remote areas)
    'stop_radius_m' => 75,
    'stop_min_minutes' => 5,

    // Not tracking tuning, but kept here (one config file). Nothing secret: whole file is sent to the app.
    'min_app_version' => (int) env('MIN_APP_VERSION', 0), // versionCode; 0 = off. Set to 1 at first release
    'apk_url' => env('APK_URL'),                          // where the app downloads the update
    'latest_app_version' => (int) env('LATEST_APP_VERSION', 0), // versionCode of the newest APK; newer than the phone → optional "Update available" banner
    'privacy_version' => env('PRIVACY_VERSION', '2026-12-23'), // bump when /privacy text changes → app asks again (11/12 app: breaks + heartbeat)
    'retention_days' => 90,                               // raw locations (Step 3 prune)
    'purge_after_months' => 12,

    // Admin live map (Step 14)
    'map' => [
        'poll_sec' => 30,
        'fresh_min' => 5,           // design 03-map §3.2
        'offline_min' => 15,
        'moving_speed_ms' => 1.0,   // ≥ 3.6 km/h = moving
        'gap_min' => 10,            // route: dashed line across gaps longer than this
    ],                           // deactivated employee PII purge (Step 7)
];
