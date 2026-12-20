<?php

/*
 * Warranty rules (Step 16c-2). Copied from the website design, html/website/scripts/data.js HZ.WARRANTY —
 * keep both in step. Years count from the purchase date.
 *   std:  standard cover
 *   free: free extended years, only when registered on the purchase day
 *   paid: years a paid extended plan can add (after std + free)
 */
return [
    'components' => [
        'chassis' => ['name' => 'Chassis', 'std' => 1, 'free' => 1, 'paid' => true],
        'motor' => ['name' => 'Motor', 'std' => 1, 'free' => 1, 'paid' => true],
        'controller' => ['name' => 'Controller', 'std' => 1, 'free' => 1, 'paid' => true],
        'lithium' => ['name' => 'Lithium battery', 'std' => 3, 'free' => 0, 'paid' => false, 'battery' => 'lithium'],
        'graphene' => ['name' => 'Graphene battery', 'std' => 1, 'free' => 0, 'paid' => false, 'battery' => 'graphene'],
        'charger' => ['name' => 'Charger', 'std' => 1, 'free' => 0, 'paid' => false],
        'tyres' => ['name' => 'Tyres', 'std' => 1, 'free' => 0, 'paid' => false],
    ],

    // the "warranty" shown as the vehicle's own start / end = this component
    'main_component' => 'motor',

    'plans' => [
        'basic' => ['name' => 'Basic', 'years' => 1, 'price' => 2000],
        'premium' => ['name' => 'Premium', 'years' => 2, 'price' => 3500],
    ],

    // a paid plan can be bought this many months after the purchase date
    'paid_window_months' => 3,
];
