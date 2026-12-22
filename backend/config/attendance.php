<?php

// Sent to the app in /login and /me (`attendance`), except the report-only keys.
return [
    // One office. Leave OFFICE_LAT empty for "no office" (no distance shown, no blocking).
    'office' => filled(env('OFFICE_LAT')) ? [
        'lat' => (float) env('OFFICE_LAT'),
        'lng' => (float) env('OFFICE_LNG'),
        'radius_m' => (int) env('OFFICE_RADIUS_M', 200),
    ] : null,
    'office_required' => (bool) env('OFFICE_REQUIRED', false),   // block check-in outside the radius (phone side)

    'selfie_on_checkout' => false,  // decided: check-out with GPS only

    'break_types' => [
        'lunch' => 'Lunch',
        'tea' => 'Tea',
        'prayer' => 'Prayer',
        'personal' => 'Personal',
        'other' => 'Other',          // note required on the phone
    ],
    'break_reminder_min' => 30,      // "Still on break?" every N minutes (no break limit)
    'checkin_reminder_min' => 10,    // "Not checked in yet" at duty start + N minutes

    // Report only (admin Daily page)
    'late_grace_min' => 15,
    'early_checkout_grace_min' => 15,
    'half_day_min' => 240,           // worked less than this → Half day
    'selfie_retention_days' => 180,
];
