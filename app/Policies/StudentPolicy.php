<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Student;

/**
 * Student records and their enrolments, from the dashboard's side.
 *
 * Every signed-in admin may do all of this. The abilities are separate rather
 * than one "manage", so a narrower rule for one of them (removing an enrolment,
 * say) has a place to go without touching the rest.
 */
class StudentPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    public function view($user, Student $student): bool
    {
        return $user instanceof Admin;
    }

    public function create($user): bool
    {
        return $user instanceof Admin;
    }

    public function update($user, Student $student): bool
    {
        return $user instanceof Admin;
    }

    public function delete($user, Student $student): bool
    {
        return $user instanceof Admin;
    }

    public function archive($user, Student $student): bool
    {
        return $user instanceof Admin;
    }

    public function unarchive($user, Student $student): bool
    {
        return $user instanceof Admin;
    }

    /**
     * Adding a course to a student by hand, which is a decision the admin has
     * already taken rather than a request waiting for an answer.
     */
    public function assignCourses($user): bool
    {
        return $user instanceof Admin;
    }

    /**
     * Taking one student off one course, with the removal left on record.
     */
    public function removeCourse($user, Student $student): bool
    {
        return $user instanceof Admin;
    }

    /**
     * Money the academy took at the desk for one of this student's places.
     * Taking money is the admin's own act, so it is named here rather than
     * riding on update.
     */
    public function recordPayment($user, Student $student): bool
    {
        return $user instanceof Admin;
    }

    /**
     * Answering a request: approve or reject it, and reverse an earlier answer.
     */
    public function decideEnrollment($user): bool
    {
        return $user instanceof Admin;
    }

    /**
     * The queue of every request in the academy, across students and courses.
     */
    public function viewEnrollmentQueue($user): bool
    {
        return $user instanceof Admin;
    }

    /**
     * The waiting lists in front of the full courses, and the two things an
     * admin does there: offering the next place by hand and taking somebody
     * off a queue.
     */
    public function viewWaitingList($user): bool
    {
        return $user instanceof Admin;
    }
}
