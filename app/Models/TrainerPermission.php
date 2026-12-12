<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One capability the admin has granted one trainer.
 *
 * The row exists only while the capability is held. Its absence is the
 * default, which is what makes every capability off until the admin grants
 * it.
 */
class TrainerPermission extends Model
{
    /**
     * Taking a confirmed student off one of the trainer's own courses.
     *
     * The name is the one the policies ask for and the one the row stores, so
     * a grant and the check that reads it cannot drift apart.
     */
    public const REMOVE_STUDENT = 'remove-student';

    protected $fillable = ['ability'];

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }
}
