<?php

return [
    // type => [label, severity, state alert (resolves itself)]
    'types' => [
        'mock_location' => ['Fake GPS', 'critical', false],
        'gps_off' => ['Location turned off', 'critical', true],
        'permission_removed' => ['Location permission removed', 'critical', true],
        'tracking_stopped' => ['Tracking stopped', 'critical', true],
        'offline' => ['Offline', 'warning', true],
        'no_location' => ['No location', 'warning', true],
        'low_battery' => ['Low battery', 'warning', false],
        'long_stop' => ['Long stop', 'warning', true],
        'long_break' => ['Long break', 'warning', true],
        'not_checked_in' => ['Not checked in', 'warning', true],
        'visit_far_from_store' => ['Visit far from store', 'warning', false],
        'late_check_in' => ['Late check-in', 'info', false],
        'clock_changed' => ['Phone clock changed', 'info', false],
    ],

    'offline_after_min' => 30,
    'no_location_after_min' => 20,
    'long_stop_min' => 60,
    'long_break_min' => 90,
    'not_checked_in_after_min' => 30,
    'low_battery_pct' => 15,

    'email_critical' => (bool) env('ALERT_EMAIL_CRITICAL', false),
    'email_to' => [],               // Step 18e: empty = every staff member who can see Alerts
    'retention_days' => 180,
];
