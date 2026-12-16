<?php

/*
|--------------------------------------------------------------------------
| Shop details shown to customers
|--------------------------------------------------------------------------
*/

return [
    'name' => 'Kettenblatt',
    'subtitle' => 'Bike Workshop · Leipzig',
    'display_name' => 'Kettenblatt Bike Workshop',
    'legal_name' => 'Kettenblatt Bike Workshop, Inh. Jonas Weber',
    'street' => 'Speichenweg 12',
    'postal_code' => '04109',
    'city' => 'Leipzig',
    'phone' => env('SHOP_PHONE', '0341 0004711'),
    'email' => env('SHOP_EMAIL', 'werkstatt@kettenblatt.example'),
    'hours' => [
        'Di–Fr 9:00–18:30 (13:00–14:00 Mittagspause)',
        'Sa 10:00–14:00 · Montag geschlossen',
    ],
    // Days the workshop is open, 0 = Sunday. Keep in step with WORKDAYS in ticketUtils.js.
    'workdays' => [2, 3, 4, 5, 6],
];
