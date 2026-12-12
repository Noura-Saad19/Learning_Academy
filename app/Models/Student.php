<?php

namespace App\Models;

use App\Mail\StudentVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

class Student extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $dates = [
        'email_verified_at',
    ];

    public function courses()
    {
        return $this->belongsToMany('App\Models\Course')->withPivot('status', 'created_at');
    }

    public function reviews()
    {
        return $this->hasMany('App\Models\Review');
    }

    /**
     * The default notification builds a link for the "web" guard. Students
     * have their own guard, so the link has to point at the student route.
     */
    public function sendEmailVerificationNotification()
    {
        Mail::to($this->email)->send(new StudentVerifyEmail($this));
    }
}
