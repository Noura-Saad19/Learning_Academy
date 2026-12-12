<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignCourseRequest;
use App\Http\Requests\Admin\StudentRequest;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\ListPage;
use App\Services\DecideEnrollment;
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

        return redirect(route('admin.students.index'))->with('status', 'Student added.');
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

        return back()->with('status', 'Student updated.');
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
            return back()->with('error', sprintf(
                '%s has %d course %s on record, so the student cannot be deleted. '
                .'Archive the student instead: they leave the working lists and keep their history.',
                $student->name,
                $requests,
                Str::plural('request', $requests)
            ));
        }

        $student->delete();

        return back()->with('status', 'Student deleted.');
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

        return back()->with('status', $student->name.' is archived. They are out of the working lists and keep their history.');
    }

    public function unarchive($id)
    {
        $student = Student::findOrFail($id);
        $this->authorize('unarchive', $student);

        $student->unarchive();

        return back()->with('status', $student->name.' is back in the working lists.');
    }

    /**
     * Take one student off one course: the enrolment row goes, and the removal
     * is written down with the admin who did it and when, so it is traceable
     * after the row is gone.
     */
    public function removeCourse($id, $c_id)
    {
        $student = Student::findOrFail($id);
        $this->authorize('removeCourse', $student);

        $course = Course::findOrFail($c_id);

        $enrollment = DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        if ($enrollment === null) {
            abort(404);
        }

        $admin = auth('admin')->user();

        DB::transaction(function () use ($enrollment, $student, $course, $admin) {
            EnrollmentRemoval::create([
                'student_id' => $student->id,
                'student_name' => $student->name,
                'student_email' => $student->email,
                'course_id' => $course->id,
                'course_name' => $course->name,
                'status_at_removal' => $enrollment->status,
                'admin_id' => $admin === null ? null : $admin->id,
                'admin_username' => $admin === null ? null : $admin->username,
                'removed_at' => now(),
            ]);

            DB::table('course_student')->where('id', $enrollment->id)->delete();
        });

        return back()->with('status', sprintf(
            '%s was removed from %s. The removal is on record below.',
            $student->name,
            $course->name
        ));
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

    public function approveCourses($id, $c_id, DecideEnrollment $decisions)
    {
        return $this->decide($decisions, $id, $c_id, 'approve');
    }

    public function rejectCourses($id, $c_id, DecideEnrollment $decisions)
    {
        return $this->decide($decisions, $id, $c_id, 'reject');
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
                $status = 'The student already has this course, so nothing changed.';
            } elseif ($result === DecideEnrollment::DELIVERY_FAILED) {
                $status = 'Course approved, but the confirmation email could not be sent.';
            } else {
                $status = 'Course approved and the student has been emailed.';
            }
        } else {
            // Adding the course by hand fills the same place an approval fills,
            // so it takes the same lock and the same check.
            $assigned = $decisions->assign((int) $course_id, (int) $id);

            $status = $assigned
                ? 'Course assigned. The student now has it.'
                : __('messages.enrollments.course_full', ['course' => $course->name]);
        }

        return redirect(route('admin.students.showCourses', $id))->with('status', $status);
    }

    /**
     * Record the decision on a request and tell the student about it. The
     * decision itself is DecideEnrollment's, which the trainer workspace uses
     * too, so both routes answer a request the same way.
     */
    private function decide(DecideEnrollment $decisions, $studentId, $courseId, string $status)
    {
        $this->authorize('decideEnrollment', Student::class);

        if (! ctype_digit((string) $studentId) || ! ctype_digit((string) $courseId)) {
            return back();
        }

        $result = $decisions->handle((int) $courseId, (int) $studentId, $status);

        // A course that is already full keeps the request waiting instead of
        // putting a student on a roster that has no room for them.
        if ($result === DecideEnrollment::FULL) {
            $course = Course::find((int) $courseId);

            return back()->with('status', __('messages.enrollments.course_full', [
                'course' => $course === null ? __('messages.front.this_course') : $course->name,
            ]));
        }

        if ($result === DecideEnrollment::DELIVERY_FAILED) {
            return back()->with('error', 'The decision was saved, but the confirmation email could not be sent.');
        }

        if ($result === DecideEnrollment::UNCHANGED) {
            return back()->with('status', $status === 'approve'
                ? 'That request was already approved, so nothing changed.'
                : 'That request was already rejected, so nothing changed.');
        }

        return back()->with('status', $status === 'approve'
            ? 'Request approved and the student has been emailed.'
            : 'Request rejected and the student has been emailed.');
    }
}
