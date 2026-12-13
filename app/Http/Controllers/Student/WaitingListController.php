<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\WaitingListEntry;
use App\Services\WaitingList\WaitingList;
use Illuminate\Http\Request;

/**
 * The student's side of a full course's queue: joining it, leaving it, and
 * taking a place that was offered.
 *
 * Every action is a POST from the page the student is reading, so a link in an
 * email or another site cannot put somebody in a queue or take a place on their
 * behalf. Nothing here decides the queue's rules: App\Services\WaitingList\
 * WaitingList does, and this class only turns its answer into a sentence and a
 * redirect.
 */
class WaitingListController extends Controller
{
    /**
     * Join the queue in front of a full course.
     */
    public function store(Request $request, $course_id, WaitingList $list)
    {
        $student = auth()->guard('student')->user();
        $course = $this->course($course_id);

        // Where the student joined from is kept with the row, so the academy
        // can tell a queue built from the course page from one built from the
        // student's own list.
        $source = $request->input('from') === WaitingListEntry::SOURCE_ENROLLMENTS
            ? WaitingListEntry::SOURCE_ENROLLMENTS
            : WaitingListEntry::SOURCE_COURSE_PAGE;

        $outcome = $list->join($course, $student, $source);

        if ($outcome === WaitingList::JOINED) {
            return back()->with('status', __('waiting_list.flash.joined', ['course' => $course->name]));
        }

        return back()->withErrors(['waiting_list' => __('waiting_list.errors.'.$outcome)]);
    }

    /**
     * Leave the queue, or give back a place that was being held.
     */
    public function destroy(Request $request, $course_id, WaitingList $list)
    {
        $student = auth()->guard('student')->user();
        $course = $this->course($course_id);

        if (! $list->leave($course, $student)) {
            return back()->withErrors(['waiting_list' => __('waiting_list.errors.not_waiting')]);
        }

        return back()->with('status', __('waiting_list.flash.left', ['course' => $course->name]));
    }

    /**
     * Take the place that is being held for this student.
     *
     * Taking it is asking for it: the request goes through the same class every
     * other request goes through, so the payment, the student's own copy and
     * the academy's notices are the ones any request produces. The student is
     * sent straight to the payment page when there is one, because the place is
     * only kept while the payment window lasts.
     */
    public function claim(Request $request, $course_id, WaitingList $list)
    {
        $student = auth()->guard('student')->user();
        $course = $this->course($course_id);

        $result = $list->claim($course, $student);

        if ($result['outcome'] === WaitingList::CLAIMED) {
            $payment = $result['payment'];

            if ($payment !== null && $payment->canBePaid()) {
                return redirect($payment->payUrl());
            }

            return redirect()->route('student.enrollments')
                ->with('status', __('waiting_list.flash.claimed', ['course' => $course->name]));
        }

        $reason = $result['outcome'] === WaitingList::OFFER_ENDED
            ? 'offer_ended'
            : 'no_offer';

        return back()->withErrors(['waiting_list' => __('waiting_list.errors.'.$reason)]);
    }

    /**
     * The course named in the address, or a 404. An archived course is still
     * found: a student already in its queue has to be able to leave it.
     */
    private function course($course_id): Course
    {
        if (! ctype_digit((string) $course_id)) {
            abort(404);
        }

        return Course::findOrFail((int) $course_id);
    }
}
