<?php

namespace App\Models;

use App\Exceptions\AppendOnlyRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of the dashboard's own record of what was done in it.
 *
 * The row is written by App\Services\AuditLog, which is the only thing that
 * creates one, and nothing changes it afterwards. The model says that out loud:
 * a save of an existing row and a delete both throw, so a screen that grows a
 * "delete" button later fails loudly here instead of quietly emptying the
 * record. What it cannot stop is a query built by hand
 * (AuditEntry::query()->delete()): the guard is on the model, and the answer to
 * that is that no code in the application builds such a query.
 *
 * The names are copies, not lookups: admin_name is the username as it was when
 * the change was made, and subject_label is what the record was called then, so
 * the page still reads after the account or the record has been deleted.
 */
class AuditEntry extends Model
{
    /**
     * Written once. There is no updated_at column to write.
     */
    public const UPDATED_AT = null;

    /**
     * The subject types the log groups by. A type not listed here is still
     * written (a model added later falls back to its own class name), it just
     * has no entry in the filter's list until it is added.
     */
    public const SUBJECT_TYPES = [
        'student',
        'trainer',
        'course',
        'category',
        'review',
        'rejection_reason',
        'settings',
        'admin',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::updating(function () {
            throw AppendOnlyRecord::cannotBeChanged();
        });

        static::deleting(function () {
            throw AppendOnlyRecord::cannotBeRemoved();
        });
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * What this entry was done to: an admin, a course, a student's enrolment.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    public function scopeForSubject($query, string $type, int $id)
    {
        return $query->where('subject_type', $type)->where('subject_id', $id);
    }

    /**
     * The name to print for the record this entry is about.
     *
     * A copy is kept for the subjects that have a name of their own; the rest
     * (the settings row, a review) are named by their type, which the page
     * translates.
     */
    public function subjectName(): ?string
    {
        return $this->subject_label;
    }

    /**
     * The subject as "#12", for the page's filter links.
     */
    public function subjectReference(): ?string
    {
        return $this->subject_id === null ? null : '#'.$this->subject_id;
    }
}
