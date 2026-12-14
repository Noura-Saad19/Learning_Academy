<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * One refund the academy gave, and the document that records it.
 */
class PaymentRefund extends Model
{
    /** Cash over the counter. */
    public const CASH = 'cash';

    /** A transfer into the student's account. */
    public const BANK = 'bank';

    /** Returned through Paymob, the way it came in. */
    public const PAYMOB = 'paymob';

    public const METHODS = [self::CASH, self::BANK, self::PAYMOB];

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'integer',
        'refunded_at' => 'datetime',
    ];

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
     * The amount as a person reads it.
     */
    public function formattedAmount(): string
    {
        return Money::minor($this->amount);
    }

    /**
     * How the money went back, in the reader's language.
     */
    public function methodLabel(): string
    {
        return __('payments.refunds.methods.'.$this->method);
    }
}
