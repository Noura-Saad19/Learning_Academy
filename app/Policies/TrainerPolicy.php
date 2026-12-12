<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Trainer;

/**
 * Trainer records.
 *
 * The admin manages the records. A trainer edits their own profile and their
 * own password, and only those: the trainer workspace has no route to anyone
 * else's.
 */
class TrainerPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    public function view($user, Trainer $trainer): bool
    {
        return $this->owns($user, $trainer);
    }

    public function create($user): bool
    {
        return $user instanceof Admin;
    }

    public function update($user, Trainer $trainer): bool
    {
        return $this->owns($user, $trainer);
    }

    public function delete($user, Trainer $trainer): bool
    {
        return $user instanceof Admin;
    }

    public function updatePassword($user, Trainer $account): bool
    {
        return $user instanceof Trainer && $user->is($account);
    }

    /**
     * The admin edits any trainer record. A trainer edits only their own.
     */
    private function owns($user, Trainer $trainer): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        return $user instanceof Trainer && $user->is($trainer);
    }
}
