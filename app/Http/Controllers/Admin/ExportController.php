<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use App\Support\Csv;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\RevenueReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The same lists the dashboard shows, as one file each.
 *
 * Every export here reads the filters out of the address the same way the page
 * it sits on does, with the same helpers and the same allowed values, so the
 * file cannot quietly hold a different set of rows than the screen the admin
 * pressed the button on. A value the page does not offer is ignored here too.
 *
 * The columns are written in the language the admin is reading, and the money
 * is a plain number, so a column of it can be summed in the sheet.
 */
class ExportController extends Controller
{
    public function students(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $status = ListFilters::value($request, 'status', ['active', 'archived']);
        $specialities = ListFilters::distinct('students', 'speciality');
        $speciality = ListFilters::value($request, 'speciality', array_keys($specialities));
        $search = ListSearch::term($request);

        $query = Student::query()->orderByDesc('id');

        if ($request->boolean('pending')) {
            $query->whereHas('courses', function ($courses) {
                $courses->where('course_student.status', 'pending');
            });
        }

        $query = ListFilters::archived($query, 'archived_at', $status);
        $query = ListFilters::equals($query, 'speciality', $speciality);
        $query = ListSearch::apply($query, $search, ['name', 'email', 'speciality']);

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $student) {
                yield [
                    $student->id,
                    $student->name,
                    $student->email,
                    $student->speciality,
                    $student->archived_at ? __('common.archived') : __('common.active'),
                    Csv::date($student->created_at),
                ];
            }
        })();

        return Csv::download('students', [
            __('admin.exports.th_id'),
            __('admin.students.th_name'),
            __('admin.exports.th_email'),
            __('admin.students.speciality'),
            __('common.status_label'),
            __('admin.exports.th_joined'),
        ], $rows);
    }

    public function requests(Request $request)
    {
        $this->authorize('viewEnrollmentQueue', Student::class);

        $status = (string) $request->query('status', 'pending');

        if (! in_array($status, ['pending', 'approve', 'reject', 'all'], true)) {
            $status = 'pending';
        }

        $search = trim((string) $request->query('q', ''));

        $courses = DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->distinct()
            ->orderBy('courses.name')
            ->pluck('courses.name', 'course_student.course_id')
            ->all();
        $course = ListFilters::value($request, 'course', array_keys($courses));

        $payment = ListFilters::value($request, 'payment', [
            'unpaid', 'paid', 'refunded', 'unpaid-expired', 'failed',
        ]);

        $query = DB::table('course_student')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->leftJoin('payments', 'payments.course_student_id', '=', 'course_student.id')
            ->select(
                'course_student.id',
                'course_student.status',
                'course_student.created_at',
                'students.name as student_name',
                'students.email as student_email',
                'courses.name as course_name',
                'payments.status as payment_status',
                'payments.amount as payment_amount'
            )
            ->orderByDesc('course_student.id');

        if ($status !== 'all') {
            $query->where('course_student.status', $status);
        }

        if ($course !== '') {
            $query->where('course_student.course_id', $course);
        }

        if ($payment !== '') {
            if ($payment === 'unpaid-expired') {
                $query->where('payments.status', Payment::UNPAID)->whereNotNull('payments.expired_at');
            } elseif ($payment === 'unpaid') {
                $query->where(function ($inner) {
                    $inner->whereNull('payments.status')
                        ->orWhere('payments.status', Payment::UNPAID);
                });
            } else {
                $query->where('payments.status', $payment);
            }
        }

        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('students.name', 'like', '%'.$search.'%')
                    ->orWhere('students.email', 'like', '%'.$search.'%')
                    ->orWhere('courses.name', 'like', '%'.$search.'%');
            });
        }

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $row) {
                yield [
                    $row->student_name,
                    $row->student_email,
                    $row->course_name,
                    $row->status,
                    $row->payment_status ?? '',
                    $row->payment_amount === null ? '' : Csv::money($row->payment_amount / 100),
                    Csv::date($row->created_at),
                ];
            }
        })();

        return Csv::download('enrolment-requests', [
            __('admin.exports.th_student'),
            __('admin.exports.th_email'),
            __('admin.exports.th_course'),
            __('admin.exports.th_request_state'),
            __('admin.exports.th_payment_state'),
            __('admin.exports.th_amount'),
            __('admin.exports.th_requested_at'),
        ], $rows);
    }

    /**
     * The payments in one period, the same period the revenue page is showing.
     */
    public function payments(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $report = RevenueReport::forRequest($request->query('from'), $request->query('to'));

        $query = Payment::query()
            ->with(['student:id,name,email', 'course:id,name'])
            ->where(function ($inner) use ($report) {
                $inner->whereBetween('paid_at', [$report->from(), $report->to()])
                    ->orWhere(function ($second) use ($report) {
                        $second->whereNull('paid_at')
                            ->whereBetween('created_at', [$report->from(), $report->to()]);
                    });
            })
            ->orderBy('id');

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $payment) {
                yield [
                    Csv::date($payment->paid_at ?? $payment->created_at),
                    $payment->student->name ?? '',
                    $payment->student->email ?? '',
                    $payment->course->name ?? '',
                    Csv::money($payment->amount / 100),
                    $payment->currency,
                    $payment->status,
                    $payment->gateway ?? '',
                ];
            }
        })();

        return Csv::download('payments', [
            __('admin.exports.th_date'),
            __('admin.exports.th_student'),
            __('admin.exports.th_email'),
            __('admin.exports.th_course'),
            __('admin.exports.th_amount'),
            __('admin.exports.th_currency'),
            __('admin.exports.th_payment_state'),
            __('admin.exports.th_gateway'),
        ], $rows);
    }

    /**
     * The revenue page's two breakdowns, in one file: a line for the period,
     * then the totals by course and by trainer, each under its own heading.
     */
    public function revenue(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $report = RevenueReport::forRequest($request->query('from'), $request->query('to'));
        $totals = $report->totals();

        // The money columns of one breakdown row. The report keeps minor units
        // and no net, so both are worked out here rather than in the sheet.
        $line = function (array $row) {
            return [
                $row['label'] ?? '',
                Csv::money($row['collected'] / 100),
                Csv::money($row['refunded'] / 100),
                Csv::money(($row['collected'] - $row['refunded']) / 100),
                Csv::money($row['outstanding'] / 100),
                Csv::money($row['lapsed'] / 100),
            ];
        };

        $heading = [
            __('admin.exports.th_name'),
            __('admin.exports.th_collected'),
            __('admin.exports.th_refunded'),
            __('admin.exports.th_net'),
            __('admin.exports.th_outstanding'),
            __('admin.exports.th_lapsed'),
        ];

        $rows = (function () use ($report, $totals, $line, $heading) {
            yield [__('admin.exports.period'), $report->from()->format('Y-m-d').' - '.$report->to()->format('Y-m-d')];
            yield [];

            foreach ($totals as $key => $value) {
                $label = __('admin.exports.total_'.$key);
                yield [
                    $label === 'admin.exports.total_'.$key ? $key : $label,
                    is_int($value) && ! str_ends_with($key, '_count') ? Csv::money($value / 100) : $value,
                ];
            }

            yield [];
            yield [__('admin.exports.by_course')];
            yield $heading;

            foreach ($report->byCourse() as $row) {
                yield $line($row);
            }

            yield [];
            yield [__('admin.exports.by_trainer')];
            yield $heading;

            foreach ($report->byTrainer() as $row) {
                yield $line($row);
            }
        })();

        return Csv::download('revenue', [__('admin.exports.th_column'), __('admin.exports.th_value')], $rows);
    }
}
