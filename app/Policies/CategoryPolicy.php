<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Category;

/**
 * The catalog's categories.
 *
 * Every signed-in admin may list, create, change and delete them: the dashboard
 * has one admin role. This is where a narrower rule would live if it ever grew
 * a second one, and it is what the category routes ask before they run.
 *
 * Each ability takes the user without a type, so a request that arrives on
 * another guard is refused instead of breaking the page.
 */
class CategoryPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    public function view($user, Category $category): bool
    {
        return $user instanceof Admin;
    }

    public function create($user): bool
    {
        return $user instanceof Admin;
    }

    public function update($user, Category $category): bool
    {
        return $user instanceof Admin;
    }

    public function delete($user, Category $category): bool
    {
        return $user instanceof Admin;
    }
}
