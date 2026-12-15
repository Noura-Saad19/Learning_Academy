<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A question a student asked on a course, and the answer everybody on it reads.
 *
 * The question belongs to the course, not to a private conversation: every
 * approved student on that course reads it, and so does the trainer who answers
 * it. The student's first name is what the course sees; the surname stays out of
 * a page other students read.
 */
class CourseQuestion extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'hidden_at' => 'datetime',
        'course_id' => 'integer',
        'lesson_id' => 'integer',
        'student_id' => 'integer',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function answer()
    {
        return $this->hasOne(CourseAnswer::class);
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * The name the course sees: the first word of the student's name.
     */
    public function askerName(): string
    {
        $name = trim((string) optional($this->student)->name);

        return $name === '' ? '' : explode(' ', $name)[0];
    }

    public function isAnswered(): bool
    {
        return $this->answer !== null;
    }
}
