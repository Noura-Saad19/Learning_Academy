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

    /**
     * When the trainer last opened the request queue; a request newer than
     * this is work they have not seen yet.
     */
    protected $casts = [
        'requests_seen_at' => 'datetime',
    ];

    public function courses()
    {
        return $this->hasMany(Course::class);
    }
}
