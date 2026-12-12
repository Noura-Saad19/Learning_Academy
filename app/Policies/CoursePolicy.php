<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Trainer;
use App\Models\TrainerPermission;

/**
 * Courses, in both areas that guard them.
 *
 * The admin manages the whole catalog. A trainer reads the courses assigned to
 * them and answers requests on those, and no others; that ownership rule used
 * to live only in the queries the trainer workspace ran, and it is stated here
 * so the admin and trainer areas ask the same question.
 */
class CoursePolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin || $user instanceof Trainer;
    }

    public function view($user, Course $course): bool
    {
        return $this->manages($user, $course);
    }

    public function create($user): bool
    {
        return $user instanceof Admin;
    }

    public function update($user, Course $course): bool
    {
        return $this->manages($user, $course);
    }

    public function delete($user, Course $course): bool
    {
        return $user instanceof Admin;
    }

    public function archive($user, Course $course): bool
    {
        return $user instanceof Admin;
    }

    public function unarchive($user, Course $course): bool
    {
        return $user instanceof Admin;
    }

    /**
     * Answering an enrolment request: approve or reject a student's place.
     */
    public function decide($user, Course $course): bool
    {
        return $this->manages($user, $course);
    }

    /**
     * Taking a student off the roster. The place they held goes back to the
     * course, which is why it is not a decision the student's own area makes.
     *
     * Teaching the course is not enough on its own: the admin grants the
     * ability, and until they do, the trainer's roster carries no Remove
     * button and this answers no for a request that skips the button.
     */
    public function removeStudent($user, Course $course): bool
    {
        if (! $this->manages($user, $course)) {
            return false;
        }

        // The admin is the one who grants it, so the admin already holds it.
        return ! $user instanceof Trainer || $user->hasAbility(TrainerPermission::REMOVE_STUDENT);
    }

    /**
     * Writing to everyone whose place on the course is confirmed.
     */
    public function announce($user, Course $course): bool
    {
        return $this->manages($user, $course);
    }

    /**
     * The admin works on every course. A trainer works on the ones the course
     * row assigns to them.
     */
    private function manages($user, Course $course): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        return $user instanceof Trainer && (int) $course->trainer_id === (int) $user->getKey();
    }
}
