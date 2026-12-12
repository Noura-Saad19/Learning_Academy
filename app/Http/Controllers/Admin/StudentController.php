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


        Student::create($data);

        return redirect(route('admin.students.index'));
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
        Student::findOrFail($request->id)->update($data);

        return back();
    }

    public function delete($id)
    {
        Student::findOrFail($id)->delete();

        return back();
    }

    public function showCourses($id)
    {
        $data['courses'] = Student::findOrFail($id)->courses;
        $data['student_id'] = $id;

        return view('admin.students.showCourses')->with($data);
    }

    public function approveCourses($id, $c_id)
    {
        return $this->decide($id, $c_id, 'approve');
    }

    public function rejectCourses($id, $c_id)
    {
        return $this->decide($id, $c_id, 'reject');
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
        ]);

        // Assigning a course is a decision the admin has already taken, not a
        // request waiting for an answer, so the row goes in approved and never
        // reaches the pending queue. Re-assigning the same course keeps the
        // date the student first had it.
        $existing = DB::table('course_student')
            ->where('student_id', $id)
            ->where('course_id', $data['course_id']);

        if ($existing->exists()) {
            $existing->update([
                'status' => 'approve',
                'updated_at' => now(),
            ]);
        } else {
            DB::table('course_student')->insert([
                'student_id' => $id,
                'course_id' => $data['course_id'],
                'status' => 'approve',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect(route('admin.students.showCourses', $id));
    }

    /**
     * Record the decision on a request and tell the student about it. A
     * request that already has this status is left alone, so clicking approve
     * twice does not send the student a second email.
     */
    private function decide($student_id, $course_id, $status)
    {
        $current = DB::table('course_student')->where('student_id', $student_id)
            ->where('course_id', $course_id)->value('status');

        if ($current === null || $current === $status) {
            return back();
        }

        DB::table('course_student')->where('student_id', $student_id)
            ->where('course_id', $course_id)->update([
                'status' => $status
            ]);

        $student = Student::find($student_id);
        $course = Course::find($course_id);

        if ($student !== null && $course !== null) {
            Mail::to($student->email)
                ->locale($student->locale ?: app()->getLocale())
                ->send(new EnrollmentDecision($student, $course, $status));
        }

        return back();
    }
}
