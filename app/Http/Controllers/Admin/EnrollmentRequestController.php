<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use App\Support\EnrollmentRequests;
use App\Support\ListFilters;
use App\Support\ListSort;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnrollmentRequestController extends Controller
{
    /**
     * Every enrolment request in one list, so an admin can answer one without
     * opening the student's own page first.
     *
     * Approving and rejecting still go through the student routes that already
     * exist (admin.students.approveCourses / rejectCourses): they record the
     * decision and email the student. This page only reads, and what it reads
     * now includes the money: a request is unpaid from the moment it is made,
     * and the academy can narrow the queue to the ones nobody has paid for.
     */
    public function index(Request $request)
    {
        $this->authorize('viewEnrollmentQueue', Student::class);

        $status = (string) $request->query('status', 'pending');

        if (! in_array($status, ['pending', 'approve', 'reject', 'all'], true)) {
            $status = 'pending';
        }

        $search = trim((string) $request->query('q', ''));

        // The course filter, on top of the status tabs. Only the courses that
        // have a request are offered, so the filter cannot lead nowhere.
        $courses = DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->distinct()
            ->orderBy('courses.name')
            ->pluck('courses.name', 'course_student.course_id')
            ->all();
        $course = ListFilters::value($request, 'course', array_keys($courses));

        // The money filter. "Unpaid" includes a request written before
        // payments existed: nothing was ever recorded as paid for it either.
        $payment = ListFilters::value($request, 'payment', [
            'unpaid',
            'paid',
            'refunded',
            'unpaid-expired',
            'failed',
        ]);

        // The columns an admin can put the queue in order by, and the column
        // each one reads. The Answer column is not here: it holds buttons, not
        // something to order.
        $sortColumns = [
            'student' => 'students.name',
            'course' => 'courses.name',
            'requested' => 'course_student.created_at',
            'status' => 'course_student.status',
            'payment' => 'payments.status',
        ];

        $sort = ListSort::key($request, $sortColumns);
        $dir = ListSort::direction($request, $sort);

        $query = DB::table('course_student')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            // One payment per request (unique on course_student_id), so the
            // join cannot repeat a row.
            ->leftJoin('payments', 'payments.course_student_id', '=', 'course_student.id')
            ->select(
                'course_student.id',
                'course_student.status',
                'course_student.created_at',
                'course_student.student_id',
                'course_student.course_id',
                'course_student.reported_at',
                'course_student.reported_by_trainer_name',
                'course_student.report_reason_en',
                'course_student.report_reason_ar',
                'course_student.report_reason_text',
                'course_student.report_note',
                'students.name as student_name',
                'students.email as student_email',
                // A request for an archived course, or from an archived
                // student, is still a real request waiting for an answer, so
                // it stays in the queue and the queue says why it looks odd.
                'students.archived_at as student_archived_at',
                'courses.name as course_name',
                'courses.archived_at as course_archived_at'
            );

        if ($status !== 'all') {
            $query->where('course_student.status', $status);
        }

        // The queue is worked from the top, so the pending list starts with the
        // request that has been waiting longest. A decided list shows the
        // newest decision first. A column the admin asked for replaces that
        // order rather than stacking on top of it, and the id keeps the rows
        // steady between pages when two of them share a value.
        if ($sort !== '') {
            $query = ListSort::apply($query, $sortColumns, $sort, $dir);
            $query->orderBy('course_student.id');
        } elseif ($status === 'pending') {
            $query->orderBy('course_student.created_at')->orderBy('course_student.id');
        } else {
            $query->orderByDesc('course_student.created_at')->orderByDesc('course_student.id');
        }

        if ($search !== '') {
            $like = '%'.$search.'%';

            $query->where(function ($matches) use ($like) {
                $matches->where('students.name', 'like', $like)
                    ->orWhere('students.email', 'like', $like)
                    ->orWhere('courses.name', 'like', $like);
            });
        }

        $query = ListFilters::equals($query, 'course_student.course_id', $course);
        $query = $this->narrowToPayment($query, $payment);

        $data['requests'] = $query->paginate(ListPage::SIZE)->withQueryString();
        $data['status'] = $status;
        $data['search'] = $search;
        $data['sort'] = $sort;
        $data['dir'] = $dir;
        $data['sortColumns'] = [
            'student' => __('admin.requests.th_student'),
            'course' => __('admin.requests.th_course'),
            'requested' => __('admin.requests.th_requested'),
            'status' => __('admin.requests.th_status'),
            'payment' => __('admin.requests.th_payment'),
        ];

        // What each row owes, read once for the page rather than once per row.
        // The rows without a payment row are the requests written before
        // payments existed, and they read as "no payment recorded".
        $data['payments'] = Payment::whereIn('course_student_id', $data['requests']->pluck('id'))
            ->get()
            ->keyBy('course_student_id');

        $data['filters'] = [
            [
                'name' => 'course',
                'search' => route('admin.search.courses'),
                'label' => __('admin.requests.th_course'),
                'all' => __('common.filter.all_courses'),
                'value' => $course,
                'options' => $courses,
            ],
            [
                'name' => 'payment',
                'label' => __('admin.requests.payment_filter'),
                'all' => __('admin.requests.payment_all'),
                'value' => $payment,
                'options' => [
                    'unpaid' => __('payments.states.unpaid'),
                    'unpaid-expired' => __('payments.states.unpaid_expired'),
                    'paid' => __('payments.states.paid'),
                    'refunded' => __('payments.states.refunded'),
                    'failed' => __('payments.states.failed'),
                ],
            ],
        ];

        // The tabs and the Clear button carry the search and the filters, so a
        // tab switch narrows the same list instead of starting over.
        $data['carried'] = array_filter([
            'q' => $search,
            'course' => $course,
            'payment' => $payment,
            'sort' => $sort,
            'dir' => $dir,
        ], fn ($value) => $value !== '');

        // The same counts the sidebar badge and the dashboard banner show.
        $data['counts'] = EnrollmentRequests::counts();

        return view('admin.requests.index')->with($data);
    }

    /**
     * The money filter, as SQL.
     *
     * Unpaid means no money has been recorded: a payment row that is still
     * unpaid, or no payment row at all. Unpaid-expired is the same money, with
     * the place already given back.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function narrowToPayment($query, string $payment)
    {
        if ($payment === '') {
            return $query;
        }

        if ($payment === 'unpaid') {
            return $query->where(function ($money) {
                $money->whereNull('payments.id')
                    ->orWhere(function ($open) {
                        $open->where('payments.status', Payment::UNPAID)
                            ->whereNull('payments.expired_at')
                            ->where(function ($holding) {
                                $holding->whereNull('payments.hold_expires_at')
                                    ->orWhere('payments.hold_expires_at', '>', now());
                            });
                    });
            });
        }

        if ($payment === 'unpaid-expired') {
            return $query->where('payments.status', Payment::UNPAID)
                ->where(function ($released) {
                    $released->whereNotNull('payments.expired_at')
                        ->orWhere(function ($ranOut) {
                            $ranOut->whereNotNull('payments.hold_expires_at')
                                ->where('payments.hold_expires_at', '<=', now());
                        });
                });
        }

        return $query->where('payments.status', $payment);
    }
}
