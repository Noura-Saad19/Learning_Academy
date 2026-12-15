<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The answer to one course question: written by the course's trainer, or by an
 * admin moderating the course.
 */
class CourseAnswer extends Model
{
    protected $guarded = ['id'];

    public function question()
    {
        return $this->belongsTo(CourseQuestion::class, 'course_question_id');
    }

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * Who wrote it, as the page says it.
     */
    public function authorName(): string
    {
        if ($this->trainer !== null) {
            return (string) $this->trainer->name;
        }

        return (string) optional($this->admin)->username;
    }

    public function writtenByAcademy(): bool
    {
        return $this->trainer_id === null && $this->admin_id !== null;
    }
}
