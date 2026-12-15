<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One nudge sent to a student about one course.
 *
 * The row is the reason the command can be run every morning without writing to
 * the same person twice: the unique index on the pair is the guard.
 */
class WinbackEmail extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
