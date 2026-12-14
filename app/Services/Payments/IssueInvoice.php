<?php

namespace App\Services\Payments;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Support\Academy;
use App\Support\CourseFee;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Issuing an invoice for money that came in.
 *
 * The row is written once, with everything the paper will state copied onto
 * it, and the number is taken inside the same transaction: a number that was
 * handed out but never used would be a gap in the academy's books, and a gap is
 * the one thing an invoice sequence may not have.
 *
 * The invoice is issued for a payment that is paid. It states the price before
 * any code, what the code took off, and the total that was actually taken, so
 * the arithmetic on the paper adds up to the money in the bank.
 *
 * Tax is built and left off. The line appears only when the academy has filled
 * in its tax registration number and a rate; when it does, the tax is the part
 * of the total that is tax, not an addition to it, because the total is money
 * the student has already paid.
 */
class IssueInvoice
{
    public const ISSUED = 'issued';

    /** This payment already has an invoice; nothing new is written. */
    public const ALREADY_ISSUED = 'already_issued';

    /** The money is not in yet, so there is nothing to invoice. */
    public const NOT_PAID = 'not_paid';

    public function handle(Payment $payment, ?Admin $admin = null, ?Carbon $issuedOn = null): array
    {
        return DB::transaction(function () use ($payment, $admin, $issuedOn) {
            $payment = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            $existing = Invoice::where('payment_id', $payment->id)
                ->where('status', '!=', Invoice::VOID)
                ->first();

            if ($existing !== null) {
                return ['outcome' => self::ALREADY_ISSUED, 'invoice' => $existing];
            }

            if (! $payment->isSettled()) {
                return ['outcome' => self::NOT_PAID, 'invoice' => null];
            }

            $student = Student::find($payment->student_id);
            $course = Course::find($payment->course_id);
            $settings = Academy::settings();

            $issuedOn = ($issuedOn ?: Carbon::now())->copy()->startOfDay();
            $next = Invoice::nextNumber((int) $issuedOn->year);

            $total = (int) $payment->amount;
            $discount = $payment->couponDiscount();
            $subtotal = $total + $discount;

            $taxRate = (float) ($settings->tax_rate ?? 0);
            $taxNumber = trim((string) ($settings->tax_number ?? ''));
            $taxEnabled = $taxRate > 0 && $taxNumber !== '';
            // The part of the total that is tax. Rounded to the smallest unit,
            // so the printed figures add up to the printed total.
            $taxAmount = $taxEnabled ? (int) round($total * $taxRate / (100 + $taxRate)) : 0;

            $invoice = Invoice::create([
                'number' => $next['number'],
                'year' => (int) $issuedOn->year,
                'sequence' => $next['sequence'],
                'student_id' => $payment->student_id,
                'course_id' => $payment->course_id,
                'payment_id' => $payment->id,
                'course_student_id' => $payment->course_student_id,
                'issued_on' => $issuedOn->toDateString(),
                'status' => Invoice::ISSUED,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_code' => $payment->couponCode(),
                'tax_rate' => $taxEnabled ? $taxRate : 0,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'currency' => $payment->currency ?: Money::code(),
                'payment_source' => $payment->source ?: Payment::SOURCE_GATEWAY,
                'payment_method' => $payment->method,
                'payment_reference' => $payment->source === Payment::SOURCE_MANUAL
                    ? $payment->reference
                    : $payment->gateway_reference,
                'received_by' => $this->receivedBy($payment, $admin),
                // The paper, as it stood today.
                'academy_name' => Academy::name(),
                'academy_address' => $this->address($settings),
                'academy_phone' => $settings->phone ?: null,
                'academy_email' => $settings->email ?: null,
                'academy_tax_number' => $taxNumber !== '' ? $taxNumber : null,
                'student_name' => (string) optional($student)->name,
                'student_email' => optional($student)->email,
                'course_name' => (string) optional($course)->name,
                'course_trainer' => optional(optional($course)->trainer)->name,
            ]);

            return ['outcome' => self::ISSUED, 'invoice' => $invoice];
        }, 3);
    }

    /**
     * The academy's address as one line: the street, then the city.
     */
    private function address($settings): ?string
    {
        $parts = array_filter([
            trim((string) ($settings->address ?? '')),
            trim((string) ($settings->city ?? '')),
        ]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * Who took the money: the admin who recorded a desk payment, or nobody for
     * a gateway one, which no person took.
     */
    private function receivedBy(Payment $payment, ?Admin $admin): ?string
    {
        if ($payment->source !== Payment::SOURCE_MANUAL) {
            return null;
        }

        $recorder = $payment->recorded_by !== null ? Admin::find($payment->recorded_by) : null;
        $name = optional($recorder)->username ?: optional($admin)->username;

        return $name ?: null;
    }

    /**
     * What the form starts with: the price of the place before any code.
     */
    public function suggestedSubtotal(?Course $course): int
    {
        return $course === null ? 0 : CourseFee::full($course);
    }
}
