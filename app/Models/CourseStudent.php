<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One student's place on one course: the enrolment row itself.
 *
 * Most of the application reads this table through the query builder, because
 * a request and a decision are two updates on one row. The model exists for the
 * relationships: a request carries its payment, and the payment points back at
 * the request.
 */
class CourseStudent extends Model
{
    protected $table = 'course_student';

    protected $guarded = ['id'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'course_student_id');
    }

    /**
     * The id of one student's row on one course, or null when they have none.
     */
    public static function rowId(int $studentId, int $courseId): ?int
    {
        $id = self::query()
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
