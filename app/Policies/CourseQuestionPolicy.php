<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\CourseQuestion;

/**
 * The course questions, from the dashboard's side.
 *
 * Any signed-in admin may read and moderate them: a question on a course is
 * something the academy is answerable for, not a private record about a person.
 */
class CourseQuestionPolicy
{
    public function viewAny($user): bool
    {
        return $user instanceof Admin;
    }

    public function update($user, ?CourseQuestion $question = null): bool
    {
        return $user instanceof Admin;
    }
}
