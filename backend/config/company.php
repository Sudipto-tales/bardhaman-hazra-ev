<?php

// Step 18e "General": shown in the admin and sent to the app (/me). Editable on Settings.
return [
    'name' => env('COMPANY_NAME', env('APP_NAME', 'Tracker')),
    'support_phone' => env('COMPANY_SUPPORT_PHONE'),
];
