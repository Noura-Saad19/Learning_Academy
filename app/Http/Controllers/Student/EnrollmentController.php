<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Mail\EnrollmentSubmitted;
use App\Mail\NewEnrollmentRequest;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Setting;
use App\Services\DecideEnrollment;
use App\Services\RemoveEnrollment;
use App\Support\ListFilters;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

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

        // What is owed on each of these requests, read in one query for the
        // whole list rather than one per row.
        $data['payments'] = Payment::whereIn('course_student_id', $courses->pluck('pivot.id')->filter())
            ->get()
            ->keyBy('course_student_id');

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
     * Ask for a place on a course from inside the account.
     *
     * A visitor cannot create a request: they register, prove the address and
     * come back to the course, so the row is tied to a student id and never to
     * a name and an address typed into a public form. The row is written by
     * DecideEnrollment, the class the admin's queue and the trainer's roster
     * write through, so a request made here and one made by the academy are the
     * same row in the same place.
     */
    public function request(Request $request, $course_id, DecideEnrollment $decisions)
    {
        $student = auth()->guard('student')->user();

        // An account the academy has closed can still sign in and read its own
        // history, but it cannot ask for anything new.
        if ($student->isArchived()) {
            return back()->withErrors(['enrollment' => __('messages.enrollments.account_closed')]);
        }

        if (! ctype_digit((string) $course_id)) {
            abort(404);
        }

        $result = $decisions->request((int) $course_id, (int) $student->id);

        if ($result['outcome'] === DecideEnrollment::CLOSED) {
            return back()->withErrors(['enrollment' => __('messages.front.course_closed')]);
        }

        if ($result['outcome'] === DecideEnrollment::ALREADY) {
            return back()->withErrors([
                'enrollment' => $this->alreadyAsked($result['status'], $result['course']),
            ]);
        }

        // The row is saved, so the request stands. The mail goes out afterwards
        // and a mail server that is down must not turn a saved request into an
        // error page: the student would think it failed and ask again.
        $copy_sent = $this->announce($student, $result['course'], $result['payment'] ?? null);

        return back()->with('status', $copy_sent
            ? __('messages.front.enroll_thanks')
            : __('messages.front.enroll_thanks_no_copy'));
    }

    /**
     * The student's copy and every admin's copy of a request that was just
     * saved. Each admin gets their own, so nobody sees the other addresses, and
     * one address failing does not stop the rest.
     */
    private function announce($student, Course $course, ?Payment $payment = null): bool
    {
        $copy_sent = true;

        try {
            Mail::to($student->email)
                ->locale($student->locale ?: config('app.locale'))
                ->send(new EnrollmentSubmitted($student, $course, $payment));
        } catch (Throwable $exception) {
            $copy_sent = false;
            Log::error('Enrolment request saved, but the student copy did not go out', [
                'student_id' => $student->id,
                'course_id' => $course->id,
                'error' => $exception->getMessage(),
            ]);
        }

        foreach (Admin::query()->get(['email', 'locale']) as $admin) {
            try {
                Mail::to($admin->email)
                    ->locale($admin->locale ?: config('app.locale'))
                    ->send(new NewEnrollmentRequest($student, $course, $payment));
            } catch (Throwable $exception) {
                Log::error('Enrolment request saved, but an admin copy did not go out', [
                    'course_id' => $course->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $copy_sent;
    }

    /**
     * What to tell a student who already holds a row for this course.
     */
    private function alreadyAsked(?string $status, ?Course $course): string
    {
        $name = $course === null ? __('messages.front.this_course') : $course->name;

        if ($status === 'approve') {
            return __('messages.front.already_enrolled', ['course' => $name]);
        }

        if ($status === 'reject') {
            return __('messages.front.already_rejected', ['course' => $name]);
        }

        return __('messages.front.already_pending', ['course' => $name]);
    }

    /**
     * Withdraw a request the student made themselves. Only a request that is
     * still waiting for an answer can go: once the academy has decided, the
     * student has to ask them to change it.
     */
    public function cancel(Request $request, $course_id, RemoveEnrollment $removals)
    {
        $student = auth()->guard('student')->user();
        $course = Course::find($course_id);

        $outcome = $course === null
            ? RemoveEnrollment::MISSING
            : $removals->cancelByStudent($course, $student);

        if ($outcome === RemoveEnrollment::MISSING) {
            abort(404);
        }

        // The academy has answered, so the request is theirs to change now.
        if ($outcome === RemoveEnrollment::ANSWERED) {
            $message = __('messages.enrollments.answered');

            // the button asks for json, so the refusal is shown beside it
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->withErrors(['enrollment' => $message]);
        }

        $message = __('messages.enrollments.cancelled_course', ['course' => $course->name]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
