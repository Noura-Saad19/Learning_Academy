<?php

namespace App\Policies;

use App\Models\Admin;

/**
 * Who may read the dashboard's audit log.
 *
 * Reading only, and that is the whole policy on purpose. There is no ability to
 * change or remove an entry, so there is nothing for a screen to be granted: an
 * admin who is allowed to read the record is not allowed to touch it, and the
 * model refuses a change even if some future route asks for one.
 */
class AuditEntryPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }
}
