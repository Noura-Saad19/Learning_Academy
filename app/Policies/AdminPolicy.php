<?php

namespace App\Policies;

use App\Models\Admin;

/**
 * The dashboard account itself.
 *
 * An admin manages their own name, address and password, and only their own:
 * the profile routes read the account from the guard, and this policy is what
 * says so out loud.
 */
class AdminPolicy
{
    public function view($user, Admin $account): bool
    {
        return $this->owns($user, $account);
    }

    public function update($user, Admin $account): bool
    {
        return $this->owns($user, $account);
    }

    public function updatePassword($user, Admin $account): bool
    {
        return $this->owns($user, $account);
    }

    private function owns($user, Admin $account): bool
    {
        return $user instanceof Admin && $user->is($account);
    }
}
