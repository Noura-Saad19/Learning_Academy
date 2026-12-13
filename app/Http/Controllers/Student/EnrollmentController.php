<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Setting;
use App\Support\ListFilters;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $student = auth()->guard('student')->user();

        // The filter bar on the student's own list: the state of each request
        // and a search over the course names. Both narrow only this student's
        // enrolments, which the query is already scoped to.
        $status = ListFilters::value($request, 'status', ['pending', 'approve', 'reject']);
        $search = ListSearch::term($request);

        $data['student'] = $student;
        $courses = $student->courses()
            // The row prints the category and the trainer, so both come with the
            // list instead of one query per request.
            ->with(['Category:id,name', 'Trainer:id,name'])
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

        // Whether there is anything to show without the filters, so an empty
        // list can tell "you have no requests" from "nothing matches this".
        $data['hasAny'] = $courses->isNotEmpty();

        if ($status !== '') {
            $courses = $courses->where('pivot.status', $status);
        }

        if ($search !== '') {
            $courses = $courses->filter(fn ($course) => mb_stripos((string) $course->name, $search) !== false);
        }

        $data['courses'] = $courses->values();
        $data['search'] = $search;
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
            $message = __('messages.enrollments.answered');

            // the button asks for json, so the refusal is shown beside it
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->withErrors(['enrollment' => $message]);
        }

        DB::table('course_student')->where('id', $enrollment->id)->delete();

        $course = Course::find($course_id);

        $message = $course === null
            ? __('messages.enrollments.cancelled')
            : __('messages.enrollments.cancelled_course', ['course' => $course->name]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
