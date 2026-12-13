<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One student's record of having opened one lesson.
 *
 * Nothing is stored but when it was first opened and when it was last opened:
 * enough for the course page to say "not opened yet" and to sort nothing else.
 * The row is written once and then touched, so a student who watches a lesson
 * five times has one row rather than five.
 */
class LessonOpen extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'first_opened_at' => 'datetime',
        'last_opened_at' => 'datetime',
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
