<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Http\Request;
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
        // The review this student wrote for each course, so the list can offer
        // to write one or to edit the one they have. Only their own: another
        // student's review is not theirs to read before the academy publishes it.
        $data['reviews'] = Review::where('student_id', $student->id)->get()->keyBy('course_id');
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
    public function cancel(Request $request, $course_id)
    {
        $student = auth()->guard('student')->user();

        $enrollment = DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course_id)
            ->first();

        if ($enrollment === null) {
            abort(404);
        }

        if ($enrollment->status !== 'pending') {
            $message = 'That request has already been answered, so it cannot be cancelled here.';

            // the button asks for json, so the refusal is shown beside it
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->withErrors(['enrollment' => $message]);
        }

        DB::table('course_student')->where('id', $enrollment->id)->delete();

        $course = Course::find($course_id);

        $message = $course === null
            ? 'Your request was cancelled.'
            : 'Your request for '.$course->name.' was cancelled.';

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
