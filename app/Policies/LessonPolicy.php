<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Lesson;
use App\Models\Trainer;

/**
 * Who may write a lesson.
 *
 * The admin maintains the whole catalogue. A trainer writes the lessons of the
 * courses the course row assigns to them, and of no others. The rule is the one
 * CoursePolicy already states for a course, asked about a lesson through the
 * course it belongs to, so there is one answer to "is this yours" in the
 * application rather than one per page.
 *
 * A trainer who asks for another trainer's lesson gets a 404 from the pages that
 * use this, not a 403: confirming that a lesson exists on a course that is not
 * theirs would tell them something about another trainer's work, and the rest of
 * the trainer workspace answers the same way.
 */
class LessonPolicy
{
    /**
     * Creating a lesson on a course, and editing, reordering, publishing or
     * deleting one that is already there.
     */
    public function manage($user, Lesson $lesson): bool
    {
        return $this->owns($user, (int) $lesson->course->trainer_id);
    }

    /**
     * Whether this user may write lessons on a course at all.
     */
    public function writeOnCourse($user, int $trainerId): bool
    {
        return $this->owns($user, $trainerId);
    }

    private function owns($user, int $trainerId): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        return $user instanceof Trainer && $trainerId === (int) $user->getKey();
    }
}
