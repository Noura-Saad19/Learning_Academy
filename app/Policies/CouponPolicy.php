<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Coupon;

/**
 * Coupons, from the dashboard's side.
 *
 * Every signed-in admin may run them: a code is a discount the academy offers,
 * not a record about a person, so there is nothing here to narrow. The
 * abilities are separate so a narrower rule has somewhere to go.
 */
class CouponPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    public function view($user, Coupon $coupon): bool
    {
        return $user instanceof Admin;
    }

    public function create($user): bool
    {
        return $user instanceof Admin;
    }

    public function update($user, Coupon $coupon): bool
    {
        return $user instanceof Admin;
    }

    public function delete($user, Coupon $coupon): bool
    {
        return $user instanceof Admin;
    }
}
