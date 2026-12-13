<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One student's progress through one lesson: when they opened it, how far they
 * got, and whether they say they have finished it.
 *
 * The row is written once, the first time the lesson is opened, and updated
 * after that, so a student who reads a lesson five times has one row rather than
 * five. There is exactly one of these per student per lesson, which is what
 * makes the course page, the trainer's report and the certificate that will be
 * built on it read the same fact.
 *
 * Completion is not inferred. Opening a lesson records an open and nothing else;
 * `completed_at` is written by the student's own action, because it is the fact
 * a certificate will be issued on.
 */
class LessonProgress extends Model
{
    public $timestamps = false;

    /**
     * Eloquent would pluralise the class to "lesson_progresses". The table is
     * named for the thing it holds, not for one row of it.
     *
     * @var string
     */
    protected $table = 'lesson_progress';

    protected $guarded = ['id'];

    protected $casts = [
        'furthest_seconds' => 'integer',
        'duration_seconds' => 'integer',
        'first_opened_at' => 'datetime',
        'last_opened_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * The student has said they finished this lesson.
     */
    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * How much of the video was watched, from 0 to 1, or null when the player
     * never reported a length.
     *
     * A length of zero is not a length: a player that has not read the file's
     * metadata yet reports one, and dividing by it would say every lesson was
     * watched in full.
     */
    public function watchedShare(): ?float
    {
        $duration = (int) $this->duration_seconds;

        if ($duration <= 0 || $this->furthest_seconds === null) {
            return null;
        }

        return min(1.0, max(0.0, (int) $this->furthest_seconds / $duration));
    }

    /**
     * Whether the video was watched to the end, near enough: the last tenth of
     * it is where the credits are, and a player that stops on the final second
     * never reports the very end.
     */
    public function reachedTheEnd(): bool
    {
        $share = $this->watchedShare();

        return $share !== null && $share >= (float) config('lessons.progress.near_end_share', 0.9);
    }
}
