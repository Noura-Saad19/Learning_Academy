<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignCourseRequest;
use App\Http\Requests\Admin\ManualPaymentRequest;
use App\Http\Requests\Admin\StudentRequest;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Payment;
use App\Models\Student;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\ListPage;
use App\Services\DecideEnrollment;
use App\Services\Payments\RecordManualPayment;
use App\Services\RemoveEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        // The two column filters. The specialities offered are the ones the
        // table really holds, so the list can never offer an answer that
        // returns nothing.
        $status = ListFilters::value($request, 'status', ['active', 'archived']);
        $specialities = ListFilters::distinct('students', 'speciality');
        $speciality = ListFilters::value($request, 'speciality', array_keys($specialities));

        $query = Student::select('id', 'name', 'email', 'speciality', 'archived_at')
            ->orderBy('id', 'DESC');

        // The dashboard links here with ?pending=1 to show only the students
        // who are still waiting for an answer on one of their requests.
        if ($request->boolean('pending')) {
            $query->whereHas('courses', function ($courses) {
                $courses->where('course_student.status', 'pending');
            });
        }

        $query = ListFilters::archived($query, 'archived_at', $status);
        $query = ListFilters::equals($query, 'speciality', $speciality);

        $scope = clone $query;
        $data['search'] = ListSearch::term($request);
        $data['students'] = ListSearch::apply($query, $data['search'], ['name', 'email', 'speciality'])
            ->paginate(ListPage::SIZE)->withQueryString();
        $data['scopeCount'] = $data['search'] === '' ? $data['students']->total() : $scope->count();
        $data['pending_only'] = $request->boolean('pending');

        $data['filters'] = [
            [
                'name' => 'status',
                'label' => __('common.status_label'),
                'all' => __('common.filter.all_statuses'),
                'value' => $status,
                'options' => ['active' => __('common.active'), 'archived' => __('common.archived')],
            ],
            [
                'name' => 'speciality',
                'search' => route('admin.search.specialities'),
                'label' => __('admin.students.speciality'),
                'all' => __('common.filter.all_specialities'),
                'value' => $speciality,
                'options' => $specialities,
            ],
        ];

        // The pending-only toggle keeps the filters and the search, so turning
        // it on or off does not quietly throw the rest of the bar away.
        $data['pending_url'] = route('admin.students.index', array_filter([
            'pending' => $data['pending_only'] ? null : 1,
            'q' => $data['search'],
            'status' => $status,
            'speciality' => $speciality,
        ], fn ($value) => $value !== null && $value !== ''));

        return view('admin.students.index')->with($data);
    }

    public function create()
    {
        $this->authorize('create', Student::class);

        return view('admin.students.create');
    }

    public function store(StudentRequest $request)
    {
        $this->authorize('create', Student::class);

        $data = $request->validated();

        // The name field is optional and students.name is NOT NULL, so a blank
        // one falls back to the part of the email before the @: the same rule
        // the public enrolment form uses, and something recognisable in the
        // list. Without it the insert fails on the column.
        if (blank($data['name'] ?? null)) {
            $data['name'] = Str::before($data['email'], '@');
        }

        Student::create($data);

        return redirect(route('admin.students.index'))->with('status', __('admin.flash.students.created'));
    }

    public function edit($id)
    {

        $data['students'] = Student::findOrFail($id);
        $this->authorize('update', $data['students']);

        return view('admin.students.edit')->with($data);

    }

    public function update(StudentRequest $request)
    {
        $data = $request->validated();

        $student = Student::findOrFail($request->id);
        $this->authorize('update', $student);

        // An emptied name field keeps the name the student already has: the
        // column cannot hold nothing, and blanking it should not lose what was
        // there.
        if (blank($data['name'] ?? null)) {
            $data['name'] = $student->name;
        }

        $student->update($data);

        return back()->with('status', __('admin.flash.students.updated'));
    }

    public function delete($id)
    {
        $student = Student::findOrFail($id);
        $this->authorize('delete', $student);

        // A request is the record of what the student asked for and what they
        // were told. The foreign key keeps it, so say how many are in the way
        // rather than letting the database error reach the page. Archiving is
        // the way to take a student like this out of the working lists.
        $requests = DB::table('course_student')->where('student_id', $student->id)->count();

        if ($requests > 0) {
            return back()->with('error', trans_choice('admin.flash.students.delete_blocked', $requests, [
                'name' => $student->name,
                'count' => $requests,
            ]));
        }

        $student->delete();

        return back()->with('status', __('admin.flash.students.deleted'));
    }

    /**
     * Take a student out of the working lists. Their requests, their courses
     * and the removals on record all stay, and unarchive puts them back.
     */
    public function archive($id)
    {
        $student = Student::findOrFail($id);
        $this->authorize('archive', $student);

        $student->archive();

        return back()->with('status', __('admin.flash.students.archived', ['name' => $student->name]));
    }

    public function unarchive($id)
    {
        $student = Student::findOrFail($id);
        $this->authorize('unarchive', $student);

        $student->unarchive();

        return back()->with('status', __('admin.flash.students.unarchived', ['name' => $student->name]));
    }

    /**
     * Take one student off one course: the enrolment row goes, and the removal
     * is written down with the admin who did it and when, so it is traceable
     * after the row is gone. The removal itself belongs to RemoveEnrollment,
     * which the trainer's roster uses too.
     */
    public function removeCourse($id, $c_id, RemoveEnrollment $removals)
    {
        $student = Student::findOrFail($id);
        $this->authorize('removeCourse', $student);

        $course = Course::findOrFail($c_id);

        $status = $removals->handle($course, $student, auth('admin')->user());

        if ($status === null) {
            abort(404);
        }

        return back()->with('status', __('admin.flash.students.course_removed', [
            'student' => $student->name,
            'course' => $course->name,
        ]));
    }

    /**
     * Record money the academy took outside the gateway: cash at the desk, or a
     * transfer that arrived.
     *
     * It writes the same payment row a gateway payment writes, so the student's
     * row, the revenue report and the refund control read one answer to "has
     * this student paid" rather than a second one.
     */
    public function recordPayment($id, $c_id, ManualPaymentRequest $request, RecordManualPayment $payments)
    {
        $student = Student::findOrFail($id);
        $this->authorize('recordPayment', $student);

        $course = Course::findOrFail($c_id);
        $data = $request->validated();

        $result = $payments->handle($student, $course, [
            // The form takes whole pounds; the row keeps the smallest unit,
            // like every other amount in this table.
            'amount' => (int) $data['amount'] * 100,
            'method' => $data['method'],
            'received_on' => $data['received_on'],
            'reference' => $data['reference'] ?? null,
        ], auth('admin')->user());

        $key = $result['outcome'] === RecordManualPayment::RECORDED ? 'recorded' : $result['outcome'];

        return back()->with(
            $result['outcome'] === RecordManualPayment::RECORDED ? 'status' : 'error',
            __('admin.payments.flash.'.$key)
        );
    }

    public function showCourses(Request $request, $id)
    {
        $this->authorize('view', Student::findOrFail($id));

        // One student's own courses, filtered by the state of each request.
        $status = ListFilters::value($request, 'status', ['pending', 'approve', 'reject']);
        $data['status'] = $status;
        $data['courses'] = Student::findOrFail($id)->courses
            ->when($status !== '', fn ($courses) => $courses->where('pivot.status', $status))
            ->values();
        $data['student_id'] = $id;

        // What is owed on each of this student's places, in one query for the
        // whole list.
        $data['payments'] = Payment::whereIn('course_student_id', $data['courses']->pluck('pivot.id')->filter())
            ->get()
            ->keyBy('course_student_id');
        $data['filters'] = [
            [
                'name' => 'status',
                'label' => __('common.status_label'),
                'all' => __('common.filter.all_statuses'),
                'value' => $status,
                'options' => [
                    'pending' => __('common.status.pending'),
                    'approve' => __('common.status.approve'),
                    'reject' => __('common.status.reject'),
                ],
            ],
        ];

        // Who took this student off a course, and when. The row it came from
        // is gone, so this is the only place the history of a removal lives.
        $data['removals'] = EnrollmentRemoval::where('student_id', $id)
            ->orderByDesc('removed_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.students.showCourses')->with($data);
    }

    public function approveCourses(Request $request, $id, $c_id, DecideEnrollment $decisions)
    {
        return $this->decide($request, $decisions, $id, $c_id, 'approve');
    }

    public function rejectCourses(Request $request, $id, $c_id, DecideEnrollment $decisions)
    {
        return $this->decide($request, $decisions, $id, $c_id, 'reject');
    }

    public function addCourse($id)
    {
        $this->authorize('assignCourses', Student::class);

        $data['student_id'] = $id;
        // An archived course takes no new enrolments, so it is not offered here.
        $data['courses'] = Course::active()->select('id', 'name')->get();
        return view('admin.students.addCourse')->with($data);
    }

    public function storeCourse($id, AssignCourseRequest $request, DecideEnrollment $decisions)
    {
        $this->authorize('assignCourses', Student::class);

        $data = $request->validated();

        $course_id = $data['course_id'];

        // An archived course is off the public site and takes no new
        // enrolments, and assigning one here would be a new enrolment.
        $course = Course::findOrFail($data['course_id']);

        if ($course->isArchived()) {
            return back()->withErrors([
                'course_id' => 'That course is archived, so it cannot be assigned. Unarchive it first.',
            ]);
        }

        // Assigning a course is a decision the admin has already taken, not a
        // request waiting for an answer.
        $existing = DB::table('course_student')
            ->where('student_id', $id)
            ->where('course_id', $course_id);

        if ($existing->exists()) {
            // A row is already there, so this is a decision on it: it goes
            // through the same path the queue uses, which emails the student
            // and leaves a date on the change. Writing the row here instead
            // used to approve a pending or rejected request in silence.
            $result = $decisions->handle((int) $course_id, (int) $id, 'approve');

            if ($result === DecideEnrollment::FULL) {
                $status = __('messages.enrollments.course_full', ['course' => $course->name]);
            } elseif ($result === DecideEnrollment::UNCHANGED) {
                $status = __('admin.decisions.course_already');
            } elseif ($result === DecideEnrollment::DELIVERY_FAILED) {
                $status = __('admin.decisions.course_email_failed');
            } else {
                $status = __('admin.decisions.course_approved');
            }
        } else {
            // Adding the course by hand fills the same place an approval fills,
            // so it takes the same lock and the same check.
            $assigned = $decisions->assign((int) $course_id, (int) $id);

            $status = $assigned
                ? __('admin.decisions.course_assigned')
                : __('messages.enrollments.course_full', ['course' => $course->name]);
        }

        return redirect(route('admin.students.showCourses', $id))->with('status', $status);
    }

    /**
     * Record the decision on a request and tell the student about it. The
     * decision itself is recorded through DecideEnrollment.
     */
    private function decide(Request $request, DecideEnrollment $decisions, $studentId, $courseId, string $status)
    {
        $this->authorize('decideEnrollment', Student::class);

        if (! ctype_digit((string) $studentId) || ! ctype_digit((string) $courseId)) {
            return back();
        }

        // The reject button opens a box that asks why. The reason is read only
        // for a rejection, so nothing an approval sends can be stored on it.
        $result = $decisions->handle(
            (int) $courseId,
            (int) $studentId,
            $status,
            $status === 'reject' ? $request->input('rejection_reason') : null,
            $status === 'reject' ? $request->input('rejection_reason_other') : null
        );

        // Missing or unavailable reasons leave the enrollment unchanged.
        if ($result === DecideEnrollment::NO_REASON) {
            return back()->withErrors(['rejection_reason' => __('rejection.required')]);
        }

        // A course that is already full keeps the request waiting instead of
        // putting a student on a roster that has no room for them.
        if ($result === DecideEnrollment::FULL) {
            $course = Course::find((int) $courseId);

            return back()->with('status', __('messages.enrollments.course_full', [
                'course' => $course === null ? __('messages.front.this_course') : $course->name,
            ]));
        }

        if ($result === DecideEnrollment::DELIVERY_FAILED) {
            return back()->with('error', __('admin.decisions.delivery_failed'));
        }

        if ($result === DecideEnrollment::UNCHANGED) {
            return back()->with('status', $status === 'approve'
                ? __('admin.decisions.already_approved')
                : __('admin.decisions.already_rejected'));
        }

        return back()->with('status', $status === 'approve'
            ? __('admin.decisions.approved')
            : __('admin.decisions.rejected'));
    }
}
