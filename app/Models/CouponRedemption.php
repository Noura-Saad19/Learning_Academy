<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One use of one coupon on one payment.
 *
 * The row exists from the moment the student applies the code, and it is what
 * "used up" is counted from. It carries the amount it took off, so taking the
 * code back off the payment restores exactly what was added, whatever the
 * course fee or the coupon says by then.
 */
class CouponRedemption extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'amount_off' => 'integer',
    ];

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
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
     * The uses that still count against a coupon's limit.
     *
     * A use holds while its payment is paid, refunded, or still waiting to be
     * paid. A payment that was abandoned - unpaid, with its link gone - gives
     * its use back: the money never came, so the use should not be spent.
     */
    public function scopeLive($query)
    {
        return $query->whereHas('payment', function ($payments) {
            $payments->where(function ($payment) {
                $payment->whereIn('status', [Payment::PAID, Payment::REFUNDED])
                    ->orWhere(function ($payment) {
                        $payment->where('status', Payment::UNPAID)
                            ->whereNull('expired_at')
                            ->where('pay_link_expires_at', '>', now());
                    });
            });
        });
    }
}
