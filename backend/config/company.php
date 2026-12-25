<?php

// Step 18e "General" + Step 19.2 website contact: shown in the admin, the app (/me) and the public
// website footer/contact. Editable on Settings (values override these at boot via App\Support\Settings).
// Website defaults equal the html/website design values so the design-parity test stays byte-identical.
return [
    'name' => env('COMPANY_NAME', env('APP_NAME', 'Tracker')),
    'support_phone' => env('COMPANY_SUPPORT_PHONE'),

    // Public website contact (footer + contact page). Phone is the display string; call/WhatsApp
    // links use its digits. Empty social URLs render as "#", exactly like the design placeholders.
    'phone' => env('COMPANY_PHONE', '+91 98290 16542'),
    'email' => env('COMPANY_EMAIL', 'info@hazraev.com'),
    // null (unset) renders as the design "#" placeholder; a saved URL overrides it. Must stay null,
    // not '', so an empty value equals this default and no blank row is written (App\Support\Settings).
    'social' => [
        'instagram' => env('COMPANY_INSTAGRAM'),
        'youtube' => env('COMPANY_YOUTUBE'),
        'facebook' => env('COMPANY_FACEBOOK'),
    ],
];
