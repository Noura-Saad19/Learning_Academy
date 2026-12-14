<?php

/*
 * The invoice: the paper the academy hands a student for money it has taken.
 * The words are on the document itself; the methods are the two ways money
 * arrives.
 */

return [

    'methods' => [
        'gateway' => 'Paymob',
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
    ],

    'document' => [
        'title' => 'Invoice',
        'tax_number' => 'Tax registration number',
        'issued_on' => 'Issued',
        'student' => 'Student',
        'student_email' => 'Email',
        'course' => 'Course',
        'paid_with' => 'Paid with',
        'received_by' => 'received by',
        'description' => 'Description',
        'amount' => 'Amount',
        'course_fee' => 'Course fee',
        'discount' => 'Discount',
        'tax_line' => 'Of which tax (:rate%)',
        'total' => 'Total paid',
        'refunded_note' => 'This invoice was refunded on :date. The money has gone back to the student.',
        'void_note' => 'This invoice was cancelled. It keeps its number so the academy\'s records have no gap.',
        'footer' => 'Invoice :number - issued by the academy and kept on its records.',
    ],

    'admin' => [
        'title' => 'Invoices',
        'intro' => 'Every invoice the academy has issued, newest first. An invoice states what was charged on the day it was issued and never changes afterwards; a cancelled one keeps its number.',
        'none' => 'No invoice has been issued yet.',
        'number' => 'Number',
        'issued_on' => 'Issued',
        'student' => 'Student',
        'course' => 'Course',
        'total' => 'Total',
        'status' => 'Status',
        'statuses' => [
            'issued' => 'Issued',
            'refunded' => 'Refunded',
            'void' => 'Cancelled',
        ],
        'download' => 'Download the PDF',
        'open' => 'Open',
        'issue' => 'Issue an invoice',
        'issue_hint' => 'An invoice is issued for money that has already come in.',
        'issued' => 'Invoice :number was issued.',
        'already_issued' => 'That payment already has an invoice: :number.',
        'not_paid' => 'That payment has not been paid, so there is nothing to invoice.',
        'show_title' => 'Invoice :number',
        'back' => 'Back to invoices',
        'tax_off' => 'The tax line stays off every invoice until the academy\'s tax registration number and rate are filled in under Academy settings.',
    ],
];
