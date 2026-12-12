<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One line of the record kept when a student is taken off a course.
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

    /**
     * The admin who ended the enrolment, on the rows written while only an
     * admin could. New rows say who it was in removedBy() instead.
     */
    public function admin()
    {
        return $this->belongsTo('App\Models\Admin');
    }

    /**
     * Who ended the enrolment: an admin, or the trainer whose roster the
     * student was taken from. Either way it is the person, not a column that
     * means admin, which is why a trainer removal is no longer written as an
     * empty admin id.
     *
     * The name to print comes from removed_by_name, the copy taken when the
     * removal happened: the student's page reads it without loading this, and
     * it stays right if the account is deleted afterwards.
     */
    public function removedBy()
    {
        return $this->morphTo();
    }
}
