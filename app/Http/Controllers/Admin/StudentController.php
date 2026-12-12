<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\EnrollmentDecision;
use App\Models\Course;
use App\Models\Student;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::select('id', 'name', 'email', 'speciality')
            ->orderBy('id', 'DESC');

        // The dashboard links here with ?pending=1 to show only the students
        // who are still waiting for an answer on one of their requests.
        if ($request->boolean('pending')) {
            $query->whereHas('courses', function ($courses) {
                $courses->where('course_student.status', 'pending');
            });
        }

        $scope = clone $query;
        $data['search'] = ListSearch::term($request);
        $data['students'] = ListSearch::apply($query, $data['search'], ['name', 'email', 'speciality'])->get();
        $data['scopeCount'] = $data['search'] === '' ? $data['students']->count() : $scope->count();
        $data['pending_only'] = $request->boolean('pending');

        return view('admin.students.index')->with($data);
    }

    public function create()
    {

        return view('admin.students.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:50',
            'email' => 'required|string|email|max:50|unique:students',
            'speciality' => 'nullable|string|max:20',
        ]);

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

        return view('admin.students.edit')->with($data);

    }

    public function update(Request $request)
    {

        $data = $request->validate([
            'name' => 'nullable|string|max:50',
            'email' => [
                'required', 'string', 'email', 'max:50',
                Rule::unique('students')->ignore($request->id),
            ],
            'speciality' => 'nullable|string|max:20',

        ]);

        $student = Student::findOrFail($request->id);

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

        // A request is the record of what the student asked for and what they
        // were told. The foreign key keeps it, so say how many are in the way
        // rather than letting the database error reach the page.
        $requests = DB::table('course_student')->where('student_id', $student->id)->count();

        if ($requests > 0) {
            return back()->with('error', sprintf(
                '%s has %d course %s on record, so the student cannot be deleted.',
                $student->name,
                $requests,
                Str::plural('request', $requests)
            ));
        }

        $student->delete();

        return back()->with('status', 'Student deleted.');
    }

    public function showCourses($id)
    {
        $data['courses'] = Student::findOrFail($id)->courses;
        $data['student_id'] = $id;

        return view('admin.students.showCourses')->with($data);
    }

    public function approveCourses($id, $c_id)
    {
        $changed = $this->recordDecision($id, $c_id, 'approve');

        return back()->with('status', $changed
            ? 'Request approved and the student has been emailed.'
            : 'That request was already approved, so nothing changed.');
    }

    public function rejectCourses($id, $c_id)
    {
        $changed = $this->recordDecision($id, $c_id, 'reject');

        return back()->with('status', $changed
            ? 'Request rejected and the student has been emailed.'
            : 'That request was already rejected, so nothing changed.');
    }

    public function addCourse($id)
    {
        $data['student_id'] = $id;
        $data['courses'] = Course::select('id', 'name')->get();
        return view('admin.students.addCourse')->with($data);
    }

    public function storeCourse($id, Request $request)
    {
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id'
        ], [], [
            'course_id' => 'course',
        ]);

        $course_id = $data['course_id'];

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
            $changed = $this->recordDecision($id, $course_id, 'approve');

            $status = $changed
                ? 'Course approved and the student has been emailed.'
                : 'The student already has this course, so nothing changed.';
        } else {
            DB::table('course_student')->insert([
                'student_id' => $id,
                'course_id' => $course_id,
                'status' => 'approve',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $status = 'Course assigned. The student now has it.';
        }

        return redirect(route('admin.students.showCourses', $id))->with('status', $status);
    }

    /**
     * Record the decision on a request and tell the student about it. A
     * request that already has this status is left alone, so clicking approve
     * twice does not send the student a second email.
     *
     * Returns whether anything changed.
     */
    private function recordDecision($student_id, $course_id, $status): bool
    {
        $current = DB::table('course_student')->where('student_id', $student_id)
            ->where('course_id', $course_id)->value('status');

        if ($current === null || $current === $status) {
            return false;
        }

        DB::table('course_student')->where('student_id', $student_id)
            ->where('course_id', $course_id)->update([
                'status' => $status,
                // the date the decision was taken, so the row shows when it
                // changed and not only when it was first asked for
                'updated_at' => now(),
            ]);

        $student = Student::find($student_id);
        $course = Course::find($course_id);

        if ($student !== null && $course !== null) {
            Mail::to($student->email)->send(new EnrollmentDecision($student, $course, $status));
        }

        return true;
    }
}
