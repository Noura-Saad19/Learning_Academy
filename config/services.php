<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paymob
    |--------------------------------------------------------------------------
    |
    | The Intention API authenticates with the account's Secret Key, not with
    | the older API key: the header is "Authorization: Token <secret key>".
    | Test and live use the same addresses - the keys and the integration id
    | are what decide which one a payment lands in - so PAYMOB_MODE is here to
    | say which set of them this installation holds, and to keep the test-only
    | button out of a live site.
    |
    */

    'paymob' => [
        'mode' => env('PAYMOB_MODE', 'test'),
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com'),
        'checkout_url' => env('PAYMOB_CHECKOUT_URL', 'https://eg.checkout.paymob.com/'),
        'secret_key' => env('PAYMOB_SECRET_KEY'),
        'public_key' => env('PAYMOB_PUBLIC_KEY'),
        'integration_id' => env('PAYMOB_INTEGRATION_ID'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        // Paymob refuses an intention without a billing phone number, and a
        // student account has never had one. Left empty, the academy's own
        // number from the settings is used.
        'billing_phone' => env('PAYMOB_BILLING_PHONE'),
        // How long this application is willing to send a student back to the
        // intention it already made, instead of asking Paymob for another one.
        // Paymob's documentation does not publish the lifetime of a client
        // secret, so this is our own conservative window; 0 always asks for a
        // fresh intention.
        'intention_minutes' => (int) env('PAYMOB_INTENTION_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment rules that are ours, not the gateway's
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Push, when the academy has it
    |--------------------------------------------------------------------------
    |
    | Four values, all optional. Empty means the bell uses its own timer and
    | nothing leaves the machine; filled in, a notice also arrives by push. No
    | code changes either way.
    |
    */

    'pusher' => [
        'app_id' => env('PUSHER_APP_ID'),
        'key' => env('PUSHER_APP_KEY'),
        'secret' => env('PUSHER_APP_SECRET'),
        'cluster' => env('PUSHER_APP_CLUSTER'),
    ],

    'payments' => [
        'currency' => env('PAYMENT_CURRENCY', 'EGP'),
        // How long an unpaid request keeps its place. 0 means no hold at all.
        'seat_hold_hours' => (int) env('PAYMENT_SEAT_HOLD_HOURS', 48),
        // How long the link we email keeps working.
        'link_hours' => (int) env('PAYMENT_LINK_HOURS', 72),
        // How many times one student may lose a place on one course to an
        // expired link before the site stops offering another and leaves the
        // decision to the academy.
        'expiry_cap' => (int) env('PAYMENT_EXPIRY_CAP', 3),
    ],

    // How long the person at the front of a waiting list keeps the place that
    // opened for them before it goes to the next person in the queue.
    'waiting_list' => [
        'offer_hours' => (int) env('WAITING_LIST_OFFER_HOURS', 48),
    ],

];
