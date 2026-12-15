<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignCourseRequest;
use App\Http\Requests\Admin\ManualPaymentRequest;
use App\Http\Requests\Admin\StudentRequest;
use App\Mail\StudentPasswordSetup;
use App\Services\Payments\ReissuePaymentLink;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Payment;
use App\Models\Student;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\ListSort;
use App\Support\ListPage;
use App\Support\PhotoUpload;
use App\Services\DecideEnrollment;
use App\Services\Payments\RecordManualPayment;
use App\Services\RemoveEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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

        // img comes along because the list shows the student's face in the same
        // column the trainers list uses.
        // What the list can be put in order by. The photo column and the
        // actions hold no order, so they are not offered.
        $sortColumns = [
            'name' => 'students.name',
            'email' => 'students.email',
            'speciality' => 'students.speciality',
            'status' => 'students.archived_at',
        ];

        $sort = ListSort::key($request, $sortColumns);
        $dir = ListSort::direction($request, $sort);

        $query = Student::select('id', 'name', 'email', 'speciality', 'archived_at', 'img');

        // Newest first is the list's own order; a column the admin asked for
        // replaces it, with the id keeping the pages steady.
        if ($sort !== '') {
            $query = ListSort::apply($query, $sortColumns, $sort, $dir);
            $query->orderBy('students.id');
        } else {
            $query->orderBy('id', 'DESC');
        }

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
        $data['sort'] = $sort;
        $data['dir'] = $dir;
        $data['sortColumns'] = [
            'name' => __('admin.students.name'),
            'email' => __('admin.students.email'),
            'speciality' => __('admin.students.speciality'),
            'status' => __('common.status_label'),
        ];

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

        $student = Student::create($data);

        // The academy never types a password and never sees one: the account
        // is handed to its owner by a link that sets one, and that link is the
        // only way in. A mail server that is down is reported, and the account
        // is still created, so the admin can send the link again from the
        // student's page.
        $sent = $this->sendSetPasswordLink($student);

        return redirect(route('admin.students.index'))->with(
            'status',
            __($sent ? 'admin.flash.students.created_and_invited' : 'admin.flash.students.created_not_invited')
        );
    }

    /**
     * Send a fresh pay link for one course, by hand. The site's cap does not
     * apply to a person deciding, and the expiry count is not touched: what the
     * site did stays on record beside what the academy allowed.
     */
    public function issueLink($id, $c_id, ReissuePaymentLink $links)
    {
        $student = Student::findOrFail($id);
        $this->authorize('update', $student);

        $outcome = $links->issue($student, (int) $c_id, auth('admin')->user());

        return back()->with(
            in_array($outcome, [ReissuePaymentLink::ISSUED, ReissuePaymentLink::GRANTED], true) ? 'status' : 'error',
            __('admin.flash.students.link_'.$outcome)
        );
    }

    /**
     * Allow one more expiry for this course, past the cap.
     */
    public function grantExpiry($id, $c_id, ReissuePaymentLink $links)
    {
        $student = Student::findOrFail($id);
        $this->authorize('update', $student);

        $outcome = $links->grant($student, (int) $c_id, auth('admin')->user());

        return back()->with(
            in_array($outcome, [ReissuePaymentLink::ISSUED, ReissuePaymentLink::GRANTED], true) ? 'status' : 'error',
            __('admin.flash.students.grant_'.$outcome)
        );
    }

    /**
     * Send the set-password link again: for a student whose message never
     * arrived, and for a link that has expired. A student who has a password
     * already is not sent one, because that would be a way to take the account
     * over without their address.
     */
    public function sendPasswordLink($id)
    {
        $student = Student::findOrFail($id);
        $this->authorize('update', $student);

        if ($student->hasPassword()) {
            return back()->with('error', __('admin.flash.students.has_password'));
        }

        $sent = $this->sendSetPasswordLink($student);

        return back()->with(
            $sent ? 'status' : 'error',
            __($sent ? 'admin.flash.students.invited' : 'admin.flash.students.not_invited')
        );
    }

    /**
     * The one place the set-password message is sent from, so the form and the
     * resend button cannot send different things.
     */
    private function sendSetPasswordLink(Student $student): bool
    {
        if ($student->hasPassword()) {
            return false;
        }

        try {
            Mail::to($student->email)->send(new StudentPasswordSetup($student));

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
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

        // The photo is a file, not a column value, so it is taken out of the
        // validated array and handled here: a new upload wins over the remove
        // box, the box on its own clears the column, and neither leaves the
        // picture the student already has.
        unset($data['img'], $data['remove_img']);

        $oldPhoto = $student->img;
        $newPhoto = null;
        $cleared = false;

        if ($request->hasFile('img')) {
            $newPhoto = PhotoUpload::store($request->file('img'), 'students');
            $data['img'] = $newPhoto;
        } elseif ($request->boolean('remove_img')) {
            $data['img'] = '';
            $cleared = true;
        }

        try {
            $student->update($data);
        } catch (\Throwable $exception) {
            // The record still points at the old photo, so the new one is the
            // only file that can go.
            PhotoUpload::delete($newPhoto, 'students');

            throw $exception;
        }

        // The old file goes once the record has stopped pointing at it.
        if ($newPhoto !== null || $cleared) {
            PhotoUpload::delete($oldPhoto, 'students');
        }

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

        if ($status === RemoveEnrollment::PAID_UNREFUNDED) {
            return back()->withErrors(['payment' => __('payments.refunds.blocked_by_refund')]);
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

    /**
     * The academy gave the money back, and this is the record of it.
     *
     * The money itself moves outside the site, so this asks for what happened:
     * how much, how it went back, a reference if there is one, and a note. The
     * refund then marks the payment refunded and writes the document number the
     * student is given.
     */
    public function refundCourse($id, $c_id, Request $request, \App\Services\Payments\RecordRefund $refunds)
    {
        $student = Student::findOrFail($id);
        $this->authorize('removeCourse', $student);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', \Illuminate\Validation\Rule::in(\App\Models\PaymentRefund::METHODS)],
            'reference' => ['nullable', 'string', 'max:191'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $payment = \App\Models\Payment::query()
            ->where('student_id', $student->id)
            ->where('course_id', (int) $c_id)
            ->where('status', \App\Models\Payment::PAID)
            ->latest('id')
            ->first();

        if ($payment === null) {
            return back()->withErrors(['amount' => __('payments.refunds.not_paid')]);
        }

        // The form asks in whole pounds, like every other amount a person
        // types on this site; the payment and the refund are stored in minor
        // units, so the conversion happens once, here.
        $outcome = $refunds->handle(
            $payment,
            (int) round(((float) $data['amount']) * 100),
            $data['method'],
            $data['reference'] ?? null,
            $data['note'] ?? null,
            auth('admin')->user()
        );

        if ($outcome['outcome'] !== \App\Services\Payments\RecordRefund::RECORDED) {
            return back()->withErrors(['amount' => __('payments.refunds.'.$outcome['outcome'])]);
        }

        return back()->with('status', __('payments.refunds.recorded').' '.$outcome['refund']->number);
    }

    /**
     * The refund document, as a download.
     *
     * Drawn when it is asked for, from the row that holds the facts, so the
     * paper always says what the record says.
     */
    public function refundDocument($id)
    {
        $refund = \App\Models\PaymentRefund::findOrFail($id);
        $this->authorize('viewAny', Student::class);

        return response()->streamDownload(function () use ($refund) {
            echo \App\Support\RefundDocument::render($refund);
        }, \App\Support\RefundDocument::fileName($refund), [
            'Content-Type' => 'application/pdf',
        ]);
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

        // A refund already recorded for one of these payments, so the row can
        // offer the document instead of the form.
        $data['refunds'] = \App\Models\PaymentRefund::query()
            ->whereIn('payment_id', $data['payments']->pluck('id'))
            ->get()
            ->keyBy('payment_id');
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

        // Which of these places has already been nudged, so the row offers the
        // send only where it would actually go out.
        $data['winbacks'] = \App\Models\WinbackEmail::where('student_id', $id)
            ->pluck('sent_at', 'course_id');
        // The name the preview of the nudge greets, so the words on the screen
        // are the words the student will read.
        $data['student_name'] = Student::findOrFail($id)->name;

        return view('admin.students.showCourses')->with($data);
    }

    /**
     * The nudge by hand: one student, one course, previewed before it is sent.
     *
     * A scheduled command already writes to a student who goes quiet. This is for
     * the case the command cannot see - a trainer who knows why somebody stopped -
     * and it writes the same record row, so the automatic one never follows it.
     */
    public function winback(Request $request, $id, $c_id)
    {
        $this->authorize('view', Student::findOrFail($id));

        $student = Student::findOrFail($id);
        $course = \App\Models\Course::findOrFail($c_id);

        // Only a place the academy approved: a refused or removed one is not
        // somebody who stopped.
        $status = \Illuminate\Support\Facades\DB::table('course_student')
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->value('status');

        if ($status !== 'approve') {
            return back()->withErrors(['winback' => __('admin.winback.not_enrolled')]);
        }

        if (\App\Models\WinbackEmail::where('student_id', $student->id)->where('course_id', $course->id)->exists()) {
            return back()->withErrors(['winback' => __('admin.winback.already_sent')]);
        }

        $student->notify(
            (new \App\Notifications\CourseWentQuiet($student, $course))->locale($student->locale ?: config('app.locale'))
        );

        \App\Models\WinbackEmail::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'last_seen_at' => now(),
            'sent_at' => now(),
        ]);

        return back()->with('status', __('admin.winback.sent', ['course' => $course->name]));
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

        // What this student already holds, course by course. The form reads it
        // so a course the student was rejected from is asked about before it is
        // approved, and a course they already hold is not offered as a decision
        // at all.
        $data['existing'] = DB::table('course_student')
            ->where('student_id', $id)
            ->pluck('status', 'course_id');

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

        $existingRow = $existing->first();

        if ($existingRow && $existingRow->status === 'approve') {
            // The student is on the roster. Re-approving would say a change
            // happened that did not, and would mail the student about it.
            $status = __('admin.decisions.course_already_enrolled', ['course' => $course->name]);
        } elseif ($existingRow && $existingRow->status === 'pending') {
            // The student asked for this place and is waiting for an answer.
            // Assigning the course is not that answer: the queue keeps it, so
            // nothing is decided here.
            $status = __('admin.decisions.course_already_waiting', ['course' => $course->name]);
        } elseif ($existingRow) {
            // The row is a rejection, which was the admin's own earlier
            // decision. Reversing it is asked for on the form, in a box that
            // names the course. Without that answer the row keeps its rejection
            // and the student is told nothing: assigning a course is not a way
            // to overturn a rejection by accident.
            if (! $request->boolean('confirm_approve')) {
                return back()->withErrors([
                    'course_id' => __('admin.decisions.course_rejected_needs_confirm', ['course' => $course->name]),
                ]);
            }

            // Confirmed, so the decision goes through the same path the queue
            // uses, which emails the student and leaves a date on the change.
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

        // Money that was taken and not given back holds the decision. The
        // message names the way forward rather than only refusing.
        if ($result === DecideEnrollment::PAID_UNREFUNDED) {
            return back()->withErrors(['payment' => __('payments.refunds.blocked_by_refund')]);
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
