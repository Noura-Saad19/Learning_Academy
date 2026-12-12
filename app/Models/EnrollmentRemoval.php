<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One line of the record kept when an admin takes a student off a course.
 *
 * The course_student row is deleted by that action, so this is what is left to
 * say that the enrolment ever existed, who ended it, and when. The names are
 * copied in rather than read through the relations: the student and the course
 * can be deleted afterwards, and the record still has to be readable.
 */
class EnrollmentRemoval extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'removed_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo('App\Models\Student');
    }

    public function course()
    {
        return $this->belongsTo('App\Models\Course');
    }

    public function admin()
    {
        return $this->belongsTo('App\Models\Admin');
    }
}
