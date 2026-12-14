<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\Trainer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * What the academy earned, over one period, broken down the ways an admin
 * actually asks the question: by course, by trainer, and how much is still
 * owed rather than paid.
 *
 * It only reads. Every number comes from the payments table, which is where the
 * money is recorded, so the report cannot disagree with a student's pay page or
 * with the gateway's callback.
 *
 * Three kinds of money are kept apart on purpose:
 *
 * - collected: what came in during the period, whether or not it was later
 *   given back, so a period always reads the same whenever it is opened.
 * - refunded: the part of it that was given back. Net is what is left.
 * - still owed: unpaid payments that can still be paid (the link works, the
 *   place is held), which is money the academy is waiting for right now rather
 *   than money it earned. A payment whose window has closed is counted apart
 *   as lapsed, because nobody is going to pay it without being asked again.
 */
class RevenueReport
{
    /**
     * @var \Illuminate\Support\Carbon
     */
    private $from;

    /**
     * @var \Illuminate\Support\Carbon
     */
    private $to;

    public function __construct(Carbon $from, Carbon $to)
    {
        $this->from = $from->copy()->startOfDay();
        $this->to = $to->copy()->endOfDay();
    }

    /**
     * The report the request asked for: the two dates it carried, and this
     * month when it carried none. A date that does not parse, or a period the
     * wrong way round, falls back instead of failing the page.
     */
    public static function forRequest($from, $to): self
    {
        $toDate = self::parse($to) ?: Carbon::now();
        $fromDate = self::parse($from) ?: $toDate->copy()->startOfMonth();

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return new self($fromDate, $toDate);
    }

    public function from(): Carbon
    {
        return $this->from->copy();
    }

    public function to(): Carbon
    {
        return $this->to->copy();
    }

    public function fromInput(): string
    {
        return $this->from->format('Y-m-d');
    }

    public function toInput(): string
    {
        return $this->to->format('Y-m-d');
    }

    /**
     * The headline numbers.
     *
     * @return array{collected: int, paid_count: int, refunded: int, refunded_count: int, net: int, outstanding: int, outstanding_count: int, lapsed: int, lapsed_count: int, discounts: int}
     */
    public function totals(): array
    {
        // Everything that came in during the period, refunded or not: a
        // payment that was taken and given back still arrived, and net is what
        // is left after the giving back.
        $settled = DB::table('payments')
            ->whereIn('status', [Payment::PAID, Payment::REFUNDED])
            ->whereBetween('paid_at', [$this->from, $this->to])
            ->selectRaw('coalesce(sum(amount), 0) as collected')
            // Money taken, so a payment of nothing is not counted: a coupon
            // that covered the whole fee settles a row of zero, and a count
            // that included it would disagree with the sum beside it.
            ->selectRaw('sum(case when amount > 0 then 1 else 0 end) as paid_count')
            ->selectRaw('coalesce(sum(case when status = ? then amount else 0 end), 0) as refunded', [Payment::REFUNDED])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as refunded_count', [Payment::REFUNDED])
            ->first();

        $outstanding = $this->stillOwed()
            ->selectRaw('coalesce(sum(amount), 0) as amount')
            ->selectRaw('count(*) as entry_count')
            ->first();

        $lapsed = $this->lapsed()
            ->selectRaw('coalesce(sum(amount), 0) as amount')
            ->selectRaw('count(*) as entry_count')
            ->first();

        $collected = (int) ($settled->collected ?? 0);
        $refunded = (int) ($settled->refunded ?? 0);

        return [
            'collected' => $collected,
            'paid_count' => (int) ($settled->paid_count ?? 0),
            'refunded' => $refunded,
            'refunded_count' => (int) ($settled->refunded_count ?? 0),
            // What the academy kept from what came in during the period.
            'net' => $collected - $refunded,
            'outstanding' => (int) ($outstanding->amount ?? 0),
            'outstanding_count' => (int) ($outstanding->entry_count ?? 0),
            'lapsed' => (int) ($lapsed->amount ?? 0),
            'lapsed_count' => (int) ($lapsed->entry_count ?? 0),
            // What the codes took off the fees that were actually paid in the
            // period, so the report shows what a discount cost.
            'discounts' => (int) DB::table('coupon_redemptions')
                ->join('payments', 'payments.id', '=', 'coupon_redemptions.payment_id')
                ->where('payments.status', Payment::PAID)
                ->whereBetween('payments.paid_at', [$this->from, $this->to])
                ->sum('coupon_redemptions.amount_off'),
        ];
    }

    /**
     * The same numbers per course, biggest earner first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function byCourse(): array
    {
        $rows = $this->aggregate('payments.course_id');

        $names = DB::table('courses')
            ->whereIn('id', array_keys($rows))
            ->pluck('name', 'id')
            ->all();

        foreach ($rows as $id => $row) {
            $rows[$id]['label'] = $names[$id] ?? __('admin.revenue.unknown_course');
        }

        return $this->biggestFirst($rows);
    }

    /**
     * The same numbers per trainer, which is the question "which teacher's
     * courses bring the money in".
     *
     * @return array<int, array<string, mixed>>
     */
    public function byTrainer(): array
    {
        $rows = $this->aggregate('courses.trainer_id');

        $names = Trainer::whereIn('id', array_keys($rows))->pluck('name', 'id')->all();

        foreach ($rows as $id => $row) {
            $rows[$id]['label'] = $names[$id] ?? __('admin.revenue.no_trainer');
        }

        return $this->biggestFirst($rows);
    }

    /**
     * Money per bucket, for one column: the course, or the trainer behind the
     * course. Two reads - what was settled in the period, and what is still
     * owed right now - added together under the same key.
     *
     * @return array<string, array<string, mixed>>
     */
    private function aggregate(string $key): array
    {
        $settled = DB::table('payments')
            ->leftJoin('courses', 'courses.id', '=', 'payments.course_id')
            ->whereIn('payments.status', [Payment::PAID, Payment::REFUNDED])
            ->whereBetween('payments.paid_at', [$this->from, $this->to])
            ->groupBy($key)
            ->selectRaw($key.' as bucket')
            ->selectRaw('coalesce(sum(payments.amount), 0) as collected')
            // Money taken, so a payment of nothing is not counted: a coupon
            // that covered the whole fee settles a row of zero, and a count
            // that included it would disagree with the sum beside it.
            ->selectRaw('sum(case when amount > 0 then 1 else 0 end) as paid_count')
            ->selectRaw('coalesce(sum(case when payments.status = ? then payments.amount else 0 end), 0) as refunded', [Payment::REFUNDED])
            ->get();

        $open = $this->stillOwed('courses')
            ->groupBy($key)
            ->selectRaw($key.' as bucket')
            ->selectRaw('coalesce(sum(payments.amount), 0) as outstanding')
            ->selectRaw('count(*) as outstanding_count')
            ->get();

        $lapsed = $this->lapsed('courses')
            ->groupBy($key)
            ->selectRaw($key.' as bucket')
            ->selectRaw('coalesce(sum(payments.amount), 0) as lapsed')
            ->selectRaw('count(*) as lapsed_count')
            ->get();

        $out = [];

        foreach ([$settled, $open, $lapsed] as $set) {
            foreach ($set as $row) {
                $bucket = (string) ($row->bucket ?? '');

                if (! isset($out[$bucket])) {
                    $out[$bucket] = [
                        'key' => $bucket,
                        'collected' => 0,
                        'paid_count' => 0,
                        'refunded' => 0,
                        'outstanding' => 0,
                        'outstanding_count' => 0,
                        'lapsed' => 0,
                        'lapsed_count' => 0,
                    ];
                }

                foreach (['collected', 'paid_count', 'refunded', 'outstanding', 'outstanding_count', 'lapsed', 'lapsed_count'] as $field) {
                    if (isset($row->{$field})) {
                        $out[$bucket][$field] += (int) $row->{$field};
                    }
                }
            }
        }

        return $out;
    }

    /**
     * Unpaid payments that can still be paid: the link works and the place is
     * still held. That is what "pending" means to an admin chasing money.
     *
     * @return \Illuminate\Database\Query\Builder
     */
    private function stillOwed(?string $join = null)
    {
        $query = DB::table('payments');

        if ($join !== null) {
            $query->leftJoin('courses', 'courses.id', '=', 'payments.course_id');
        }

        return $query
            ->where('payments.status', Payment::UNPAID)
            ->whereNull('payments.expired_at')
            ->where(function ($payment) {
                $payment->whereNull('payments.pay_link_expires_at')
                    ->orWhere('payments.pay_link_expires_at', '>', now());
            });
    }

    /**
     * Unpaid payments nobody can pay any more: the place went back, or the
     * link ran out. Kept apart from what is still owed, because chasing these
     * means sending a new link first.
     *
     * @return \Illuminate\Database\Query\Builder
     */
    private function lapsed(?string $join = null)
    {
        $query = DB::table('payments');

        if ($join !== null) {
            $query->leftJoin('courses', 'courses.id', '=', 'payments.course_id');
        }

        return $query
            ->where('payments.status', Payment::UNPAID)
            ->where(function ($payment) {
                $payment->whereNotNull('payments.expired_at')
                    ->orWhere(function ($payment) {
                        $payment->whereNotNull('payments.pay_link_expires_at')
                            ->where('payments.pay_link_expires_at', '<=', now());
                    });
            });
    }

    /**
     * @param  array<string, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function biggestFirst(array $rows): array
    {
        $rows = array_values($rows);

        usort($rows, function ($left, $right) {
            if ($left['collected'] === $right['collected']) {
                return $right['outstanding'] <=> $left['outstanding'];
            }

            return $right['collected'] <=> $left['collected'];
        });

        return $rows;
    }

    /**
     * A date from the address bar, or null when it is not one.
     */
    private static function parse($value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', trim($value));
        } catch (Throwable $exception) {
            return null;
        }

        return $date ?: null;
    }
}
