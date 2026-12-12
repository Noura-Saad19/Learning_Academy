<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;
    protected $guarded =['id'];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function Category(){
        return $this->belongsTo('App\Models\Category');
    }
    public function trainer(){
        return $this->belongsTo('App\Models\Trainer');
    }
    public function students(){
     return   $this->belongsToMany('App\Models\Student');
    }

    /**
     * A course that is still on the public site and still takes enrolments.
     * Archiving is the reversible alternative to deleting a course that
     * already has enrolments, so every public listing starts here.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    /**
     * A course that was taken off the public site but is still on record in
     * the admin and in the reports.
     */
    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): void
    {
        if (! $this->isArchived()) {
            $this->archived_at = now();
            $this->save();
        }
    }

    public function unarchive(): void
    {
        if ($this->isArchived()) {
            $this->archived_at = null;
            $this->save();
        }
    }
}
