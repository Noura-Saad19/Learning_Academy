<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Review;

/**
 * Student reviews waiting for a decision.
 *
 * Nothing a student writes reaches a course page until an admin publishes it
 * here, so this is the only door between the two.
 */
class ReviewPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    /**
     * Publish or reject a review. Either answer can be taken back by the other.
     */
    public function moderate($user, Review $review): bool
    {
        return $user instanceof Admin;
    }
}
