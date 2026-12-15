<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One payment to one trainer.
 *
 * The row is the source of truth for money that has left the academy: a balance
 * is worked out from the payments that came in and the payouts that went out,
 * never stored, so the two can never disagree. Nothing here is edited to correct
 * a balance; a correction is another row.
 */
class Payout extends Model
{
    use HasFactory;

    /** Cash over the desk. */
    public const CASH = 'cash';

    /** A transfer into the trainer's account. */
    public const BANK_TRANSFER = 'bank_transfer';

    /** A wallet transfer, for the trainers who are paid that way. */
    public const WALLET = 'wallet';

    /** How a payout is made. The short list is on purpose. */
    public const METHODS = [
        self::CASH => 'Cash',
        self::BANK_TRANSFER => 'Bank transfer',
        self::WALLET => 'Wallet',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'date',
    ];

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(Admin::class, 'recorded_by');
    }
}
