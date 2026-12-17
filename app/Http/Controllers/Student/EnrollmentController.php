<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Setting;
use App\Models\WaitingListEntry;
use App\Services\DecideEnrollment;
use App\Services\RemoveEnrollment;
use App\Support\ListFilters;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
                // A decision moves the row's updated_at, so it is the day the
                // answer was given. A rejected row shows it beside the reason.
                $course->decided_at = $course->pivot->updated_at
                    ? Carbon::parse($course->pivot->updated_at)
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
            $courses = $courses->filter(fn ($course) => mb_stripos((string) $course->name, $search) !== false
                || mb_stripos((string) $course->name_ar, $search) !== false);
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
        // The courses this student is queued for. A place in a queue is not an
        // enrolment, so it is read on its own and shown above the list: this is
        // the page that answers "where do I stand".
        $data['waitingList'] = WaitingListEntry::with('course:id,name,category_id,archived_at')
            ->where('student_id', $student->id)
            ->orderByDesc('joined_at')
            ->orderByDesc('id')
            ->get();

        // Where each of those rows stands, and how long its queue is. Read once
        // for the page rather than once per row.
        $data['queuePositions'] = [];
        $data['queueSizes'] = [];

        foreach ($data['waitingList'] as $entry) {
            if (! $entry->isInQueue()) {
                continue;
            }

            $data['queuePositions'][$entry->id] = WaitingListEntry::positionOf($entry);
            $data['queueSizes'][$entry->course_id] = WaitingListEntry::where('course_id', $entry->course_id)
                ->whereIn('status', WaitingListEntry::IN_QUEUE)
                ->count();
        }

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

        // The row is already there, so the course page says where it stands.
        // Answering with a second sentence here would print the same fact twice
        // on one page, which is what a resubmitted form used to do.
        if ($result['outcome'] === DecideEnrollment::ALREADY) {
            return back();
        }

        // A student in the course's waiting list is already in line for the
        // place it promises, so the page says so instead of writing a request
        // beside it.
        // Every link the site allows for this course has been used up: the
        // decision is the academy's from here, and the page says so rather than
        // offering a button that would only fail.
        if ($result['outcome'] === DecideEnrollment::CAPPED) {
            return back()->withErrors(['enrollment' => __('messages.enrollments.links_used_up', [
                'count' => \App\Support\PaymentRules::expiryCap(),
            ])]);
        }

        if ($result['outcome'] === DecideEnrollment::WAITING) {
            return back()->withErrors(['enrollment' => __('waiting_list.errors.in_queue')]);
        }

        // The row is saved and the request stands. Who is told about it, and
        // how, belongs to DecideEnrollment: the student's copy, the trainer's
        // notice and the admins' notices all follow the saved request from
        // there, so this page does not have to know about any of them.
        //
        // The course page has one notice for this course, and the page load
        // that follows this redirect is the one that says the request has just
        // been sent. It needs the outcome rather than a finished sentence, so
        // the confirmation and the standing line can never be printed together.
        // What the page is allowed to say about the email. Three states,
        // because the page must not claim something it cannot know: 'sent'
        // when the copy left, 'failed' when the send was refused, and
        // 'deferred' when the announce waits for a larger transaction to
        // commit. The deferred page promises the copy in the future tense
        // instead of claiming one that may not have left yet.
        $copySent = $result['copy_sent'] ?? null;

        return back()->with(
            'enrollment_submitted',
            $copySent === null ? 'deferred' : ($copySent ? 'sent' : 'failed')
        );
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
