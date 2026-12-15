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

    // A coupon on the page the student pays on. One code per payment, and the
    // amount due above it already carries the discount.
    'coupon' => [
        'label' => 'Coupon code',
        'placeholder' => 'For example LAUNCH20',
        'hint' => 'If the academy gave you a code, enter it here and the amount due goes down.',
        'apply' => 'Apply',
        'remove' => 'Remove the code',
        'on_payment' => 'is applied: :amount off this fee.',
        'full_fee' => 'Fee before the code',
        'discount' => 'Code :code',
        'applied' => 'The code :code is applied.',
        // A code that covers the whole fee is the answer as well as the money.
        'enrolled' => 'The code :code covered the whole fee, so you are enrolled on this course now and your place is taken.',
        'waiting' => 'The code covers the whole fee, but the course is full, so the code has not been used and nothing was charged. You are on this course\'s waiting list now.',
        'removed' => 'The code was taken off, so the full fee is due again.',

        'errors' => [
            'missing' => 'This code is not valid.',
            'inactive' => 'This code is no longer available.',
            'not_started' => 'This code is not active yet.',
            'expired' => 'This code has expired.',
            'wrong_course' => 'This code is not valid for this course.',
            'not_approved' => 'This code is not available yet.',
            'another_trainers_course' => 'This code is not valid for this course.',
            'used_up' => 'This code has been used the maximum number of times.',
            'already_used' => 'You have already used this code.',
            'stacked' => 'Only one code can be used on a payment. Remove the current one first.',
            'settled' => 'This payment is already settled, so a code cannot be applied to it.',
            'covers_all' => 'This code covers the whole fee, which cannot be paid through the site. Please contact the academy.',
            'course_closed' => 'This course is not open for enrolment, so the code cannot be used on it. Nothing was charged.',
            'not_applied' => 'There is no code on this payment.',
        ],
    ],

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
        'expired_body' => 'This request was not paid for within :hours hours, so its place went back to the course. Nothing has been charged, and there is nothing to pay here now. If you still want a place, contact the academy.',
        'no_link' => 'This payment link can no longer be used. Please contact the academy for a new one.',
        'back' => 'Back to the site',
        'test_title' => 'Test mode',
        'test_body' => 'This site is using Paymob test keys: no real money moves. The button below stands in for the bank confirming the payment.',
        'simulated_note' => 'This is a simulation in test mode: no money moves and no card is charged.',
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
        'start_duplicate' => 'The payment gateway treated this as a second attempt at an order it already has, so it refused to start. Nothing was charged. Wait a moment and press the button again.',
        'start_integration' => 'The academy\'s payment setup was refused by the gateway, so nothing was charged. That is on our side, not yours: please contact the academy and tell them the online payment is not going through.',
        'start_unavailable' => 'The payment gateway is not answering right now, so nothing was charged. Please try again in a few minutes.',
        'start_failed' => 'We could not start the payment just now. Nothing was charged; please try again.',
        // The place went back to the course before this payment was made, so
        // there is nothing here to pay for.
        'place_released' => 'The place on this request has been released, so it cannot be paid for now. Nothing was charged. Contact the academy if you still want a place.',
    ],


    // Money the academy gave back, and the document that records it.
    'refunds' => [
        'title' => 'Refund',
        'button' => 'Record a refund',
        'form_intro' => 'Record money you have already returned. The payment is marked refunded and the student is given the document number.',
        'amount' => 'Amount returned',
        'method' => 'How it went back',
        'reference' => 'Reference (optional)',
        'note' => 'Note (optional)',
        'submit' => 'Record the refund',
        // The refund document itself.
        'document' => [
            'title' => 'Refund document',
            'number_label' => 'Document number',
            'heading' => 'Refund of a course fee',
            'intro' => 'This document records money the academy returned. The payment it reverses is named below.',
            'student' => 'Student',
            'course' => 'Course',
            'paid' => 'Amount paid',
            'returned' => 'Amount returned',
            'method' => 'Returned by',
            'reference' => 'Reference',
            'recorded_by' => 'Recorded by',
            'reverses' => 'Reverses',
            'payment_row' => 'Payment #:id',
            'note' => 'Note',
            'foot' => 'Issued by :academy. Keep this document with your records.',
        ],
        'document_link' => 'Refund document :number',

        'recorded' => 'The refund was recorded.',
        'methods' => [
            'cash' => 'cash',
            'bank' => 'bank transfer',
            'paymob' => 'Paymob',
        ],
        'not_paid' => 'This payment was never taken, so there is nothing to give back.',
        'already' => 'A refund is already recorded for this payment.',
        'blocked_by_refund' => 'This student paid for this course, so the decision is held until the money is given back. Use "Record a refund" on this course row, then try again.',
    ],

];
