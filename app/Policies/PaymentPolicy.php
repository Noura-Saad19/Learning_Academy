<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Payment;

/**
 * The money side of the academy, from the dashboard's side.
 *
 * Every signed-in admin may read it. A student's own payment is not read
 * through this policy at all: they reach it through the signed link they were
 * sent, which is what proves the payment is theirs.
 */
class PaymentPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    public function view($user, Payment $payment): bool
    {
        return $user instanceof Admin;
    }
}
