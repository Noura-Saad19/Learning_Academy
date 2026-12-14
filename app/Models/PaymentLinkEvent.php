<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One thing that happened to a link a request was given.
 *
 * The request and the payment are reused when a student asks again, so neither
 * of them can hold the history. This is the history: every expiry the site
 * caused, every extra expiry an admin allowed, and every link an admin sent by
 * hand. The cap is a count of the first kind; the second kind is a decision,
 * written beside the count rather than on top of it.
 */
class PaymentLinkEvent extends Model
{
    /** The hold ran out and the request was closed. Nobody decided this. */
    public const EXPIRED = 'expired';

    /** An admin allowed one more expiry, past the cap. */
    public const GRANTED = 'granted';

    /** An admin sent a fresh link by hand. */
    public const ISSUED = 'issued';

    protected $guarded = ['id'];

    /**
     * How many times this student has lost a place on this course because a
     * link ran out: across requests, and for ever.
     */
    public static function expiriesFor(int $studentId, int $courseId): int
    {
        return static::query()
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->where('kind', self::EXPIRED)
            ->count();
    }

    /**
     * How many extra expiries the academy has allowed on this course for this
     * student. Each grant is one more, and nothing takes one back.
     */
    public static function grantsFor(int $studentId, int $courseId): int
    {
        return static::query()
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->where('kind', self::GRANTED)
            ->count();
    }

    public static function record(string $kind, Payment $payment, ?int $adminId = null): self
    {
        return static::create([
            'kind' => $kind,
            'payment_id' => $payment->id,
            'course_student_id' => $payment->course_student_id,
            'student_id' => $payment->student_id,
            'course_id' => $payment->course_id,
            'admin_id' => $adminId,
        ]);
    }
}
