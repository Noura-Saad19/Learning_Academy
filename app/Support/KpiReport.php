<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The numbers the owner opens the dashboard for: what came in, what is still
 * owed, who is new, which courses are filling, and who has gone quiet.
 *
 * It only reads, and every figure is counted from a record that already
 * exists, so each one can be defended when somebody asks where it came from:
 *
 * - money comes from App\Support\RevenueReport, which reads the payments
 *   table. This page cannot disagree with the revenue report or with a
 *   student's own pay page, because it is the same read.
 * - people come from the students and course_student rows, and a place is
 *   counted the way the course page counts it when it refuses one: a student
 *   who is on the course, plus a request that is still holding a place while
 *   it waits to be paid for.
 *
 * What the database cannot answer honestly is not on the page. The site
 * records no sign-ins, so "activity" here means one of the dated actions a
 * student themselves wrote (asked for a place, paid, wrote a review, opened
 * their notifications), never a guess at whether they were around.
 */
class KpiReport
{
    /**
     * A student with nothing recorded for this long counts as quiet. Courses
     * run for weeks to a few months, so this is longer than one term's worth
     * of doing nothing.
     */
    public const QUIET_AFTER_DAYS = 60;

    /**
     * A course with a capacity at or above this share of its places taken is
     * shown as filling rather than as having room.
     */
    public const FILLING_AT_PERCENT = 75;

    /**
     * How many of the quietest students the page names. The rest are a count
     * and a link to the student list.
     */
    public const QUIET_LIST_LIMIT = 8;

    /**
     * @var \Illuminate\Support\Carbon
     */
    private $from;

    /**
     * @var \Illuminate\Support\Carbon
     */
    private $to;

    /**
     * @var \App\Support\RevenueReport|null
     */
    private $revenue;

    public function __construct(Carbon $from, Carbon $to)
    {
        $this->from = $from->copy()->startOfDay();
        $this->to = $to->copy()->endOfDay();
    }

    /**
     * The period the request asked for: the two dates it carried, and this
     * month when it carried none. The same answer as the revenue report gives,
     * so the two pages open on the same period and their money agrees.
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
     * The money for this period, read once and kept: the page prints it in
     * several places and the numbers have to be the same in all of them.
     *
     * @return array{collected: int, paid_count: int, refunded: int, refunded_count: int, net: int, outstanding: int, outstanding_count: int, lapsed: int, lapsed_count: int, discounts: int}
     */
    public function money(): array
    {
        if ($this->revenue === null) {
            $this->revenue = new RevenueReport($this->from, $this->to);
        }

        return $this->revenue->totals();
    }

    /**
     * The people: how many joined in the period, how many are on record, how
     * many are on a course, and how many asked for a place in the period.
     *
     * @return array{new: int, total: int, on_a_course: int, asked: int, waiting: int, approved: int, rejected: int}
     */
    public function students(): array
    {
        $asked = DB::table('course_student')
            ->whereBetween('created_at', [$this->from, $this->to])
            ->groupBy('status')
            ->selectRaw('status, count(*) as entry_count')
            ->pluck('entry_count', 'status')
            ->all();

        $waiting = (int) ($asked['pending'] ?? 0);
        $approved = (int) ($asked['approve'] ?? 0);
        $rejected = (int) ($asked['reject'] ?? 0);

        return [
            'new' => DB::table('students')->whereBetween('created_at', [$this->from, $this->to])->count(),
            'total' => DB::table('students')->whereNull('archived_at')->count(),
            'on_a_course' => DB::table('course_student')->where('status', 'approve')->distinct()->count('student_id'),
            'asked' => $waiting + $approved + $rejected,
            'waiting' => $waiting,
            'approved' => $approved,
            'rejected' => $rejected,
        ];
    }

    /**
     * The courses that are on the site, fullest first, so the ones that are
     * filling and the ones that are not sit at two ends of one table.
     *
     * A place is taken by a student who is on the course and by a request that
     * is still holding one while it waits to be paid for. That is the same
     * rule the course page uses when it refuses another student, so "full"
     * here means what it means there.
     *
     * @return array<int, array{id: int, name: string, trainer: string|null, capacity: int|null, taken: int, approved: int, waiting: int, fill: int|null, state: string}>
     */
    public function courses(): array
    {
        $courses = DB::table('courses')
            ->leftJoin('trainers', 'trainers.id', '=', 'courses.trainer_id')
            ->whereNull('courses.archived_at')
            ->orderBy('courses.name')
            ->get(['courses.id', 'courses.name', 'courses.capacity', 'trainers.name as trainer_name']);

        $approved = DB::table('course_student')
            ->where('status', 'approve')
            ->groupBy('course_id')
            ->selectRaw('course_id, count(*) as entry_count')
            ->pluck('entry_count', 'course_id')
            ->all();

        $pending = DB::table('course_student')
            ->where('status', 'pending')
            ->groupBy('course_id')
            ->selectRaw('course_id, count(*) as entry_count')
            ->pluck('entry_count', 'course_id')
            ->all();

        // Requests that are waiting and still inside their payment window:
        // they are holding a place, so they count against the capacity even
        // though nobody has approved them yet.
        $held = DB::table('course_student')
            ->join('payments', 'payments.course_student_id', '=', 'course_student.id')
            ->where('course_student.status', 'pending')
            ->where('payments.status', Payment::UNPAID)
            ->whereNull('payments.expired_at')
            ->whereNotNull('payments.hold_expires_at')
            ->where('payments.hold_expires_at', '>', now())
            ->groupBy('course_student.course_id')
            ->selectRaw('course_student.course_id as course_id, count(*) as entry_count')
            ->pluck('entry_count', 'course_id')
            ->all();

        $rows = [];

        foreach ($courses as $course) {
            $approvedCount = (int) ($approved[$course->id] ?? 0);
            $heldCount = (int) ($held[$course->id] ?? 0);
            $waiting = max(0, (int) ($pending[$course->id] ?? 0) - $heldCount);
            $capacity = $course->capacity === null ? null : (int) $course->capacity;
            $taken = $approvedCount + $heldCount;

            if ($capacity === null) {
                $fill = null;
                $state = 'open';
            } else {
                $fill = $capacity > 0 ? (int) min(100, round($taken / $capacity * 100)) : 100;
                $state = $taken >= $capacity ? 'full' : ($fill >= self::FILLING_AT_PERCENT ? 'filling' : 'room');
            }

            $rows[] = [
                'id' => (int) $course->id,
                'name' => (string) $course->name,
                'trainer' => $course->trainer_name,
                'capacity' => $capacity,
                'taken' => $taken,
                'approved' => $approvedCount,
                'waiting' => $waiting,
                'fill' => $fill,
                'state' => $state,
            ];
        }

        return $this->fullestFirst($rows);
    }

    /**
     * Who is active and who has gone quiet.
     *
     * A student's last action is the latest of the dated rows only they can
     * write: a place asked for, a payment made, a review written, and their
     * notifications opened (opening that page marks them read, which is the
     * one place the site learns they were there). Editing a student row does
     * not count, because the academy edits those too.
     *
     * @return array{window_days: int, active: int, quiet: int, new: int, total: int, quiet_students: array<int, array<string, mixed>>}
     */
    public function activity(): array
    {
        $window = Carbon::now()->subDays(self::QUIET_AFTER_DAYS);

        $asked = DB::table('course_student')
            ->groupBy('student_id')
            ->selectRaw('student_id, max(created_at) as at')
            ->pluck('at', 'student_id')
            ->all();

        $paid = DB::table('payments')
            ->whereNotNull('paid_at')
            ->groupBy('student_id')
            ->selectRaw('student_id, max(paid_at) as at')
            ->pluck('at', 'student_id')
            ->all();

        $reviewed = DB::table('reviews')
            ->groupBy('student_id')
            ->selectRaw('student_id, max(created_at) as at')
            ->pluck('at', 'student_id')
            ->all();

        $read = DB::table('notifications')
            ->where('notifiable_type', Student::class)
            ->whereNotNull('read_at')
            ->groupBy('notifiable_id')
            ->selectRaw('notifiable_id, max(read_at) as at')
            ->pluck('at', 'notifiable_id')
            ->all();

        $students = DB::table('students')
            ->whereNull('archived_at')
            ->get(['id', 'name', 'email', 'created_at']);

        $active = 0;
        $quiet = 0;
        $new = 0;
        $quietStudents = [];

        foreach ($students as $student) {
            $last = $this->latest([
                'asked' => $asked[$student->id] ?? null,
                'paid' => $paid[$student->id] ?? null,
                'reviewed' => $reviewed[$student->id] ?? null,
                'notifications' => $read[$student->id] ?? null,
            ]);

            $joined = $student->created_at ? Carbon::parse($student->created_at) : null;

            if ($last !== null && $last['at']->gte($window)) {
                $active++;
                continue;
            }

            // Nothing recorded since they joined, and they joined inside the
            // window: they have not had the chance to be quiet yet.
            if ($last === null && $joined !== null && $joined->gte($window)) {
                $new++;
                continue;
            }

            $quiet++;

            $quietStudents[] = [
                'id' => (int) $student->id,
                'name' => (string) $student->name,
                'email' => (string) $student->email,
                'action' => $last['action'] ?? null,
                'at' => $last['at'] ?? null,
                'days' => $last !== null
                    ? (int) $last['at']->diffInDays(Carbon::now())
                    : ($joined !== null ? (int) $joined->diffInDays(Carbon::now()) : null),
            ];
        }

        usort($quietStudents, function ($left, $right) {
            $leftAt = $left['at'] ? $left['at']->getTimestamp() : PHP_INT_MIN;
            $rightAt = $right['at'] ? $right['at']->getTimestamp() : PHP_INT_MIN;

            if ($leftAt === $rightAt) {
                return strcmp($left['name'], $right['name']);
            }

            return $leftAt <=> $rightAt;
        });

        return [
            'window_days' => self::QUIET_AFTER_DAYS,
            'active' => $active,
            'quiet' => $quiet,
            'new' => $new,
            'total' => $students->count(),
            'quiet_students' => array_slice($quietStudents, 0, self::QUIET_LIST_LIMIT),
        ];
    }

    /**
     * The latest of the actions on record, with the name of the action that
     * holds that date.
     *
     * @param  array<string, mixed>  $actions
     * @return array{action: string, at: \Illuminate\Support\Carbon}|null
     */
    private function latest(array $actions): ?array
    {
        $latest = null;

        foreach ($actions as $action => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            try {
                $at = Carbon::parse($value);
            } catch (Throwable $exception) {
                continue;
            }

            if ($latest === null || $at->gt($latest['at'])) {
                $latest = ['action' => $action, 'at' => $at];
            }
        }

        return $latest;
    }

    /**
     * Full first, then the fullest, then the emptiest, then the courses with
     * no limit at all.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function fullestFirst(array $rows): array
    {
        $rank = ['full' => 0, 'filling' => 1, 'room' => 2, 'open' => 3];

        usort($rows, function ($left, $right) use ($rank) {
            if ($rank[$left['state']] !== $rank[$right['state']]) {
                return $rank[$left['state']] <=> $rank[$right['state']];
            }

            // The fullest first inside a state: a course at 67% belongs above
            // one at 0%, whatever either of them has waiting.
            $leftFill = $left['fill'] === null ? -1 : (int) $left['fill'];
            $rightFill = $right['fill'] === null ? -1 : (int) $right['fill'];

            if ($leftFill !== $rightFill) {
                return $rightFill <=> $leftFill;
            }

            if ($left['waiting'] !== $right['waiting']) {
                return $right['waiting'] <=> $left['waiting'];
            }

            return strcmp($left['name'], $right['name']);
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
