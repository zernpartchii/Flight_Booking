<?php

/*
|--------------------------------------------------------------------------
| Flight booking settings
|--------------------------------------------------------------------------
| Business rules for fares, cancellations and appointments. Every value can
| be overridden from .env so they can change without touching code.
*/

return [

    'company' => [
        'name' => env('BOOKING_COMPANY_NAME', 'Flight Booking'),
        'email' => env('BOOKING_COMPANY_EMAIL', 'support@example.com'),
        'phone' => env('BOOKING_COMPANY_PHONE', '+63 2 0000 0000'),
        'address' => env('BOOKING_COMPANY_ADDRESS', 'Metro Manila, Philippines'),
        'hours' => env('BOOKING_COMPANY_HOURS', 'Mon–Sat, 9:00 AM – 6:00 PM'),
    ],

    'currency' => env('BOOKING_CURRENCY', 'PHP'),
    'currency_symbol' => env('BOOKING_CURRENCY_SYMBOL', '₱'),

    // Share of the adult fare charged per passenger type.
    'child_fare_rate' => (float) env('BOOKING_CHILD_FARE_RATE', 0.75),
    'infant_fare_rate' => (float) env('BOOKING_INFANT_FARE_RATE', 0.10),

    // Taxes apply to the base fare; the service fee is per seated passenger, per flight.
    'tax_rate' => (float) env('BOOKING_TAX_RATE', 0.12),
    'service_fee' => (float) env('BOOKING_SERVICE_FEE', 150),

    'max_passengers' => 9,

    // Flights departing sooner than this can no longer be booked.
    'booking_cutoff_hours' => (int) env('BOOKING_CUTOFF_HOURS', 3),

    // Customers can cancel their own booking up to this many hours before departure.
    'cancellation_cutoff_hours' => (int) env('BOOKING_CANCELLATION_CUTOFF_HOURS', 24),

    // Manual payment channels. No online gateway is integrated: customers submit
    // a payment reference and staff verify it before a booking is confirmed.
    'payment_instructions' => [
        'gcash' => env('BOOKING_GCASH_DETAILS', 'GCash number to be provided by our team'),
        'bank_transfer' => env('BOOKING_BANK_DETAILS', 'Bank account details to be provided by our team'),
        'over_the_counter' => env('BOOKING_OTC_DETAILS', 'Pay at our office during business hours'),
    ],

    // Show a notice that flights are demonstration data (set false once real schedules are loaded).
    'demo_notice' => (bool) env('BOOKING_DEMO_NOTICE', false),
];
