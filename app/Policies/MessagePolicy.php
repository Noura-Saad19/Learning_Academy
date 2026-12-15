<?php

namespace App\Policies;

use App\Models\Admin;

/**
 * The contact-form inbox, from the dashboard's side.
 *
 * Every signed-in admin may read a message a visitor sent and answer it: the
 * academy is the addressee, and an inbox nobody may open is a form that goes
 * nowhere.
 */
class MessagePolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    public function view($user): bool
    {
        return $user instanceof Admin;
    }
}
