<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EnrollmentController extends Controller
{
    public function index()
    {
        $student = auth()->guard('student')->user();

        $data['student'] = $student;
        $data['courses'] = $student->courses()
            ->orderBy('course_student.created_at', 'desc')
            ->orderBy('course_student.id', 'desc')
            ->get()
            ->each(function ($course) {
                // The pivot keeps the date the request was made. Requests the
                // admin added by hand have no date on them.
                $course->requested_at = $course->pivot->created_at
                    ? Carbon::parse($course->pivot->created_at)
                    : null;
            });
        $data['Category'] = Category::select('id', 'name')->get();
        $data['setting'] = Setting::select('logo', 'favicon')->first();
        $data['set'] = Setting::first();

        return view('student.enrollments.index')->with($data);
    }

    /**
     * Withdraw a request the student made themselves. Only a request that is
     * still waiting for an answer can go: once the academy has decided, the
     * student has to ask them to change it.
     */
    public function cancel($course_id)
    {
        $student = auth()->guard('student')->user();

        $request = DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course_id)
            ->first();

        if ($request === null) {
            abort(404);
        }

        if ($request->status !== 'pending') {
            return back()->withErrors([
                'enrollment' => 'That request has already been answered, so it cannot be cancelled here.',
            ]);
        }

        DB::table('course_student')->where('id', $request->id)->delete();

        $course = Course::find($course_id);

        return back()->with('status', $course === null
            ? 'Your request was cancelled.'
            : 'Your request for '.$course->name.' was cancelled.');
    }
}
