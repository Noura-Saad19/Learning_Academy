<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * A code that takes something off a course fee.
 *
 * The coupon decides how much comes off and when it may be used; it never
 * decides what a course costs. The amount a student owes is worked out from
 * the course fee and the coupon together in App\Support\CourseFee, which is the
 * only place a price is calculated.
 */
class Coupon extends Model
{
    /** A percentage of the fee. */
    public const TYPE_PERCENT = 'percent';

    /** A sum in the currency's whole units. */
    public const TYPE_FIXED = 'fixed';

    public const TYPES = [self::TYPE_PERCENT, self::TYPE_FIXED];

    /**
     * The largest percentage a code may take off: the whole fee.
     *
     * A code that covers everything is allowed, and the payment it leaves is
     * settled by the coupon itself instead of by the gateway: there is nothing
     * left to charge, so nothing is sent to a card.
     */
    public const MAX_PERCENT = 100;

    /**
     * The longest code a student has to type.
     */
    public const CODE_MAX = 32;

    protected $guarded = ['id'];

    protected $casts = [
        'value' => 'integer',
        'max_uses' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'trainer_id' => 'integer',
        'approved_at' => 'datetime',
    ];

    /**
     * A coupon a trainer wrote. Its cost comes off that trainer's share, it
     * works only on that trainer's own courses, and it stays out of use until an
     * admin approves it. A coupon with no trainer is the academy's own.
     */
    public function isTrainerOwned(): bool
    {
        return $this->trainer_id !== null;
    }

    /**
     * Whether the academy has let a trainer's coupon out. The academy's own
     * coupons are always usable; they are not waiting for anybody's approval.
     */
    public function isApproved(): bool
    {
        return ! $this->isTrainerOwned() || $this->approved_at !== null;
    }

    /**
     * Whether the academy has said no. A refusal carries a reason with it, so a
     * trainer can write a code the academy can say yes to.
     */
    public function isRefused(): bool
    {
        return $this->isTrainerOwned() && $this->approved_at === null && filled($this->refusal_reason);
    }

    /**
     * Where a trainer's coupon stands with the academy. The academy's own
     * coupons are not waiting for anybody, so they read as approved.
     */
    public function approvalState(): string
    {
        if (! $this->isTrainerOwned() || $this->approved_at !== null) {
            return 'approved';
        }

        return $this->isRefused() ? 'refused' : 'awaiting';
    }

    /**
     * Whose money the discount comes out of: the academy's, or the trainer who
     * wrote the code.
     */
    public function issuer(): string
    {
        return $this->isTrainerOwned() ? 'trainer' : 'academy';
    }

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function redemptions()
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /**
     * The code as it is stored and compared: trimmed, in capitals, and with the
     * spaces a phone keyboard likes to add taken out. " launch 20 " and
     * "LAUNCH20" are the same code.
     */
    public static function normalise(?string $code): string
    {
        $code = preg_replace('/\s+/u', '', (string) $code);

        return mb_strtoupper(trim((string) $code));
    }

    public function isPercent(): bool
    {
        return $this->type === self::TYPE_PERCENT;
    }

    /**
     * The value as a page prints it: "20%" or "150 EGP".
     */
    public function valueLabel(): string
    {
        return $this->isPercent()
            ? $this->value.'%'
            : Money::whole($this->value);
    }

    /**
     * Whether the window has opened.
     */
    public function hasStarted(): bool
    {
        return $this->starts_at === null || $this->starts_at->isPast();
    }

    /**
     * Whether the window has closed.
     */
    public function hasEnded(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Uses that still hold: a use whose payment was paid, or whose payment is
     * still waiting to be paid. A use on a payment that was abandoned - unpaid
     * and past its link - is given back, so a student who never paid does not
     * quietly eat the academy's last use.
     */
    public function liveUses(): int
    {
        return $this->redemptions()->live()->count();
    }

    /**
     * Uses left, or null when the coupon has no limit.
     */
    public function usesLeft(): ?int
    {
        if ($this->max_uses === null) {
            return null;
        }

        return max(0, $this->max_uses - $this->liveUses());
    }

    public function isUsedUp(): bool
    {
        $left = $this->usesLeft();

        return $left !== null && $left <= 0;
    }

    /**
     * Whether the coupon can be used right now, before the payment it would be
     * applied to is looked at.
     */
    public function isLive(): bool
    {
        return $this->is_active
            && $this->hasStarted()
            && ! $this->hasEnded()
            && ! $this->isUsedUp();
    }

    /**
     * The state a dashboard table prints, as one of the keys in the coupons
     * lang file.
     */
    public function state(): string
    {
        if (! $this->is_active) {
            return 'stopped';
        }

        if (! $this->hasStarted()) {
            return 'scheduled';
        }

        if ($this->hasEnded()) {
            return 'expired';
        }

        if ($this->isUsedUp()) {
            return 'used_up';
        }

        return 'live';
    }

    public function stateLabel(): string
    {
        return __('admin.coupons.states.'.$this->state());
    }
}
