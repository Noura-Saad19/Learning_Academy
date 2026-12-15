<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * What a student owes for one enrolment request, and what happened to it.
 *
 * The payment is created with the request and starts unpaid. Only a verified
 * answer from the gateway marks it paid: a student coming back to a "thank
 * you" address has proved nothing, because that address is only a redirect the
 * browser follows.
 */
class Payment extends Model
{
    /** Nothing has been taken yet. */
    public const UNPAID = 'unpaid';

    /** The gateway confirmed the money. */
    public const PAID = 'paid';

    /** The academy gave the money back. */
    public const REFUNDED = 'refunded';

    /** The gateway answered and refused, or the attempt did not go through. */
    public const FAILED = 'failed';

    /** The gateway this application talks to. */
    public const GATEWAY_PAYMOB = 'paymob';

    /** Taken online, by a gateway. */
    public const SOURCE_GATEWAY = 'gateway';

    /** Taken at the academy's desk: cash or a bank transfer. */
    public const SOURCE_MANUAL = 'manual';

    /**
     * How money that did not come through a gateway arrives. The list is short
     * on purpose: it is the two ways the academy actually takes money, and a
     * method that is not here is a method the academy has not told us about.
     */
    public const METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
    ];

    /**
     * The states a page can print. Unpaid-expired is not a stored status: it
     * is an unpaid payment whose place was given back.
     */
    public const EXPIRED_LABEL = 'unpaid-expired';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
        'hold_expires_at' => 'datetime',
        'expired_at' => 'datetime',
        'pay_link_expires_at' => 'datetime',
        'link_expiry_notice_sent_at' => 'datetime',
        'intention_made_at' => 'datetime',
    ];

    public function enrollment()
    {
        return $this->belongsTo(CourseStudent::class, 'course_student_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The coupon use on this payment, if there is one. One payment carries at
     * most one: codes do not stack.
     */
    public function redemption()
    {
        return $this->hasOne(CouponRedemption::class);
    }

    /**
     * What a coupon took off this payment, in the smallest unit, or 0 when no
     * coupon is on it.
     */
    public function couponDiscount(): int
    {
        return (int) optional($this->redemption)->amount_off;
    }

    /**
     * The fee before the coupon: what the course costs, as this payment was
     * written. Reading it from the payment and not from the course is what
     * keeps an old request readable after the course fee changes.
     */
    public function fullAmount(): int
    {
        return (int) $this->amount + $this->couponDiscount();
    }

    /**
     * The code on this payment, ready to print, or null when there is none.
     */
    public function couponCode(): ?string
    {
        $code = optional($this->redemption)->code;

        return filled($code) ? (string) $code : null;
    }

    public function scopeUnpaid($query)
    {
        return $query->where('status', self::UNPAID);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public function isRefunded(): bool
    {
        return $this->status === self::REFUNDED;
    }

    /**
     * Money that has been settled one way or the other, so there is nothing
     * left to pay and the pay link has nothing to do.
     */
    public function isSettled(): bool
    {
        return in_array($this->status, [self::PAID, self::REFUNDED], true);
    }

    /**
     * Whether the place this payment holds is still kept for the student.
     *
     * A payment with no hold holds nothing: the hold window is switched off, or
     * the course had no free place when the request was made.
     */
    public function holdIsActive(): bool
    {
        return $this->status === self::UNPAID
            && $this->expired_at === null
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isFuture();
    }

    /**
     * An unpaid payment whose hold has run out, whether or not the command has
     * written expired_at yet: the page has to read the same either way.
     */
    public function hasExpired(): bool
    {
        if ($this->status !== self::UNPAID) {
            return false;
        }

        if ($this->expired_at !== null) {
            return true;
        }

        return $this->hold_expires_at !== null && $this->hold_expires_at->isPast();
    }

    /**
     * The state a page prints, as one of the keys in the payments lang file.
     */
    public function state(): string
    {
        if ($this->hasExpired()) {
            return self::EXPIRED_LABEL;
        }

        return $this->status;
    }

    public function stateLabel(): string
    {
        return __('payments.states.'.str_replace('-', '_', $this->state()));
    }

    /**
     * The amount as the gateway wants it: minor units, no decimals.
     */
    public function amountInMinorUnits(): int
    {
        return (int) $this->amount;
    }

    /**
     * The amount as a person reads it, with the currency beside it. The
     * currency and the shape of the number are App\Support\Money's business.
     */
    public function formattedAmount(): string
    {
        return Money::minor($this->amount);
    }

    /**
     * The link we email: signed, so it cannot be guessed or edited, and expiring,
     * so an old message is not a way in for ever.
     */
    public function payUrl(): ?string
    {
        if ($this->pay_link_expires_at === null) {
            return null;
        }

        return URL::temporarySignedRoute('payments.show', $this->pay_link_expires_at, ['payment' => $this->id]);
    }

    /**
     * Whether the pay page still has something to offer: a link that works,
     * money that is still owed, and a place that is still held.
     *
     * The link window and the hold window are separate settings, and the link
     * is normally the longer of the two. So a payment can have a working link
     * after its place has already gone back to the course: paying on it would
     * take money for a place that does not exist. An expired payment is
     * therefore not payable, whatever its link still says.
     */
    public function canBePaid(): bool
    {
        return ! $this->isSettled()
            && ! $this->hasExpired()
            && $this->pay_link_expires_at !== null
            && $this->pay_link_expires_at->isFuture();
    }

    public function courseName(): string
    {
        return (string) optional($this->course)->name;
    }

    public function studentName(): string
    {
        return (string) optional($this->student)->name;
    }

    public function studentEmail(): ?string
    {
        return optional($this->student)->email;
    }

    public function paidAtLabel(): ?string
    {
        return $this->paid_at ? Carbon::parse($this->paid_at)->translatedFormat('d M Y, H:i') : null;
    }

    /**
     * The client secret of an intention made recently enough to send the
     * student back to it, or null when a fresh one has to be asked for.
     *
     * Paymob's own documentation does not publish how long a client secret
     * lives (the intention's `expiration` field is listed without a unit), so
     * the window is the one this application sets and can be changed in
     * config/services.php. It is deliberately shorter than a seat hold.
     */
    public function liveIntentionSecret(): ?string
    {
        $secret = trim((string) $this->intention_client_secret);

        if ($secret === '' || $this->intention_made_at === null) {
            return null;
        }

        $minutes = (int) config('services.paymob.intention_minutes', 30);

        if ($minutes <= 0) {
            return null;
        }

        return $this->intention_made_at->gt(now()->subMinutes($minutes)) ? $secret : null;
    }
}
