<?php

// Sent to the app in /login and /me (visit_options). Labels shown in the app and admin.
return [
    'outcomes' => [
        'order' => 'Order / deal',
        'follow_up' => 'Interested – follow up',
        'not_interested' => 'Not interested',
        'closed' => 'Shop closed / owner not available',
    ],
    'not_interested_reasons' => [
        'price' => 'Price too high',
        'has_supplier' => 'Already has a supplier',
        'no_demand' => 'No demand',
        'not_decision_maker' => 'Not the decision maker',
        'other' => 'Other',
    ],
    'store_types' => [
        'retail' => 'Retail',
        'wholesale' => 'Wholesale',
        'distributor' => 'Distributor',
        'other' => 'Other',
    ],
    'designations' => [
        'owner' => 'Owner',
        'manager' => 'Manager',
        'purchase' => 'Purchase',
        'other' => 'Other',
    ],
    'payment_modes' => ['cash' => 'Cash', 'online' => 'Online'],
    'max_photos' => 10,
    'max_photo_kb' => 1024,      // per photo; see 17 §17.3 limits table
    'far_from_store_m' => 100,   // flag when submitted farther than this (or store radius, whichever is larger)
    'review_valid_days' => 7,
];
