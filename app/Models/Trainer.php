<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Trainer extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'phone', 'speciality', 'img'];

    protected $hidden = ['email', 'password', 'remember_token'];

    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    /**
     * The capabilities the admin has granted this trainer.
     */
    public function permissions()
    {
        return $this->hasMany(TrainerPermission::class);
    }

    /**
     * Whether this trainer holds an ability.
     *
     * Read from the rows the admin wrote, so a trainer who was never granted
     * anything answers no: the default is off for everyone.
     */
    public function hasAbility(string $ability): bool
    {
        return $this->permissions->contains('ability', $ability);
    }

    /**
     * Grant one ability. Granting one that is already held changes nothing and
     * adds no second row.
     */
    public function grantAbility(string $ability): void
    {
        $this->permissions()->firstOrCreate(['ability' => $ability]);

        // The collection may already have been read; drop it so the next
        // question reads what was just written.
        $this->unsetRelation('permissions');
    }

    /**
     * Take one ability back. A trainer who did not hold it stays as they were.
     */
    public function revokeAbility(string $ability): void
    {
        $this->permissions()->where('ability', $ability)->delete();

        $this->unsetRelation('permissions');
    }

    /**
     * The trainer's photo, or the academy's default for one, or the one the
     * project ships: the card draws this rather than the column.
     */
    public function photoUrl(): string
    {
        return \App\Support\DefaultImages::trainer($this->img);
    }
}
