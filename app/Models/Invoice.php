<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One invoice, as it was issued.
 *
 * Every field the paper prints is stored here, not read back from the student,
 * the course or the settings: an invoice that changed when a price or an
 * address changed would be a different document from the one the student was
 * given, and a business record has to stay what it was.
 *
 * The number is gap-free per year. It is taken inside the transaction that
 * inserts the row, and nothing deletes an invoice: a cancelled one keeps its
 * number and says on its face that it was cancelled.
 */
class Invoice extends Model
{
    /** Issued and paid for: the ordinary invoice. */
    public const ISSUED = 'issued';

    /** The money went back. The invoice keeps its number and says so. */
    public const REFUNDED = 'refunded';

    /** Issued in error. Kept, with its number, so the books have no gap. */
    public const VOID = 'void';

    protected $guarded = ['id'];

    protected $casts = [
        'issued_on' => 'date',
        'refunded_on' => 'date',
        'voided_on' => 'date',
        'subtotal' => 'integer',
        'discount' => 'integer',
        'tax_amount' => 'integer',
        'total' => 'integer',
        'tax_rate' => 'float',
        'year' => 'integer',
        'sequence' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * The next number in this year, as "INV-2026-0007".
     *
     * Called only from inside the issuing transaction, with the year's last row
     * locked, so two admins issuing at the same moment cannot take the same
     * number. A number is never reused and never skipped: nothing deletes an
     * invoice, and a failed issue rolls the number back with the transaction.
     */
    public static function nextNumber(int $year): array
    {
        $last = static::where('year', $year)->orderByDesc('sequence')->lockForUpdate()->first();

        $sequence = $last === null ? 1 : (int) $last->sequence + 1;

        return [
            'sequence' => $sequence,
            'number' => sprintf('INV-%d-%04d', $year, $sequence),
        ];
    }

    /**
     * Whether the tax line belongs on this invoice at all.
     */
    public function hasTaxLine(): bool
    {
        return (int) $this->tax_amount > 0;
    }

    public function isIssued(): bool
    {
        return $this->status === self::ISSUED;
    }

    public function subtotalLabel(): string
    {
        return Money::minor($this->subtotal);
    }

    public function discountLabel(): string
    {
        return Money::minor($this->discount);
    }

    public function taxLabel(): string
    {
        return Money::minor($this->tax_amount);
    }

    public function totalLabel(): string
    {
        return Money::minor($this->total);
    }

    public function issuedOnLabel(): string
    {
        return Carbon::parse($this->issued_on)->translatedFormat('d F Y');
    }

    /**
     * How the money was taken, in the reader's language: "Paymob · 987654" or
     * "Cash · receipt-17".
     */
    public function paymentLabel(): string
    {
        $parts = [];

        if ($this->payment_source === Payment::SOURCE_MANUAL) {
            $parts[] = __('invoices.methods.'.($this->payment_method ?: 'cash'));
        } else {
            $parts[] = __('invoices.methods.gateway');
        }

        if (filled($this->payment_reference)) {
            $parts[] = $this->payment_reference;
        }

        return implode(' · ', $parts);
    }
}
