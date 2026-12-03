<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Simulated Payment Latency
    |--------------------------------------------------------------------------
    |
    | Milliseconds the checkout waits, while holding the event row lock, to
    | simulate a payment gateway round trip. Set to 0 to disable the wait.
    |
    */

    'payment_latency_ms' => (int) env('PAYMENT_LATENCY_MS', 50),

    /*
    |--------------------------------------------------------------------------
    | Event Defaults
    |--------------------------------------------------------------------------
    |
    | Single source of truth for the flash sale event used by the seeder and
    | by the benchmark reset. The price is stored in cents.
    |
    */

    'event' => [
        'name' => 'Beer and Code Fest',
        'price' => 15000,
        'total_tickets' => 1000,
    ],

];
