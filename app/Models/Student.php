<?php

namespace App\Models;

use App\Mail\StudentVerifyEmail;
use App\Rules\EgyptianMobile;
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

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    /**
     * The mobile number in its one stored shape: the local eleven digits,
     * whether it was typed as 01012345678 or +20 101 234 5678.
     *
     * @param  mixed  $value
     */
    public function setPhoneAttribute($value): void
    {
        $normalised = EgyptianMobile::normalise($value);

        $this->attributes['phone'] = $normalised ?? (blank($value) ? null : trim((string) $value));
    }

    public function courses()
    {
        // The pivot's own id is what a payment points at, so the enrolment
        // lists can read the payment state of each row; the reason columns are
        // the snapshot the student reads when a request is refused.
        return $this->belongsToMany('App\Models\Course')->withPivot(
            'id',
            'status',
            'created_at',
            'updated_at',
            'rejection_reason',
            'rejection_reason_en',
            'rejection_reason_ar'
        );
    }

    public function enrollmentRemovals()
    {
        return $this->hasMany('App\Models\EnrollmentRemoval');
    }

    /**
     * What this student owes, or has paid, for the places they asked for.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * A student the academy still works with. Archiving is the reversible
     * alternative to deleting a student who has requests on record.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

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

    public function reviews()
    {
        return $this->hasMany('App\Models\Review');
    }

    /**
     * The hash a password reset link carries.
     *
     * It covers the address and the password on the row, so the link stops
     * working the moment either one changes. That is what makes a reset link
     * single use: the password it was issued for is gone after the first reset.
     */
    public function passwordResetHash(): string
    {
        return sha1($this->getEmailForPasswordReset().'|'.$this->password);
    }

    /**
     * The hash a set-password link carries.
     *
     * A student the admin writes by hand has no password, so the same rule
     * gives the same value for every account in that state: the link works
     * until a password exists, and the moment one does the value changes and
     * the link is dead.
     */
    public function passwordSetupHash(): string
    {
        return sha1($this->getEmailForPasswordReset().'|'.(string) $this->password);
    }

    /**
     * Whether this account has a password of its own. A row created by an
     * enrolment request, or by the admin's own form, has none until its owner
     * sets one from the link we email.
     */
    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    /**
     * The default notification builds a link for the "web" guard. Students
     * have their own guard, so the link has to point at the student route.
     */
    public function sendEmailVerificationNotification()
    {
        Mail::to($this->email)
            ->locale($this->locale ?: app()->getLocale())
            ->send(new StudentVerifyEmail($this));
    }
}
