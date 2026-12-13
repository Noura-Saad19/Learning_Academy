<?php

/*
 * Paying for a place: the page the emailed link opens, the page the gateway
 * sends the student back to, and the words the admin tables use for the state
 * of the money.
 */

return [

    // How each currency PAYMENT_CURRENCY can name is written for a reader.
    'currencies' => [
        'EGP' => 'EGP',
    ],

    // The state of one payment, as a badge reads it. Unpaid-expired is an
    // unpaid payment whose place went back to the course.
    'states' => [
        'unpaid' => 'Unpaid',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
        'failed' => 'Failed',
        'unpaid_expired' => 'Unpaid - place released',
    ],

    // What the gateway is told the student is buying.
    'item_description' => 'Course fee: :course',

    'show' => [
        'title' => 'Pay for your place',
        'meta_description' => 'Pay the fee for the place you asked for.',
        'eyebrow' => 'payment',
        'crumb' => 'Payment',
        'heading' => 'Pay for your place',
        'intro' => 'This is the fee for the place you asked for. Paying it does not approve the request on its own: the academy still answers it, and that answer is about capacity and eligibility.',
        'course' => 'Course',
        'student' => 'Student',
        'amount' => 'Amount due',
        'state' => 'Payment state',
        'pay' => 'Pay :amount',
        'pay_hint' => 'You will be sent to Paymob to pay by card or wallet. Card details are never entered on this site.',
        'not_configured' => 'Online payment is not set up on this site yet, so no payment can be taken here. Please contact the academy.',
        'paid_title' => 'This place is paid for',
        'paid_body' => 'We received :amount on :date. Nothing more is needed here.',
        'refunded_title' => 'This payment was refunded',
        'refunded_body' => 'The academy returned :amount. Please contact them if you were not expecting this.',
        'expired_title' => 'The place was released',
        'expired_body' => 'This request was not paid for within :hours hours, so its place went back to the course. You can still pay below, and the academy will confirm a place if one is free, or contact them about the next intake.',
        'no_link' => 'This payment link can no longer be used. Please contact the academy for a new one.',
        'back' => 'Back to the site',
        'test_title' => 'Test mode',
        'test_body' => 'This site is using Paymob test keys: no real money moves. The button below stands in for the bank confirming the payment.',
        'test_pay' => 'Simulate a successful payment (test mode only)',
    ],

    'return' => [
        'title' => 'Payment status',
        'meta_description' => 'What happened to your payment.',
        'heading' => 'Payment status',
        'paid_title' => 'Thank you, the payment went through',
        'paid_body' => 'We received :amount for :course. The academy can see it on your request.',
        'waiting_title' => 'Waiting for the bank to confirm',
        'waiting_body' => 'The payment is not confirmed yet. This page shows it as paid as soon as Paymob confirms it, and you do not need to pay again.',
        'failed_title' => 'The payment did not go through',
        'failed_body' => 'Nothing was taken. You can try again from the link in your email, or contact the academy.',
        'refunded_title' => 'The payment was refunded',
        'refunded_body' => 'The academy returned this payment. Please contact them if you were not expecting it.',
        'refresh' => 'Check again',
        'back' => 'Back to the site',
    ],

    'errors' => [
        'not_configured' => 'Online payment is not set up on this site yet, so nothing was charged. Please contact the academy.',
        'start_failed' => 'We could not start the payment just now. Nothing was charged; please try again.',
    ],

];
