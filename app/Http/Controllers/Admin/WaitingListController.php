<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Student;
use App\Models\WaitingListEntry;
use App\Services\WaitingList\WaitingList;
use App\Support\ListFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The queues in front of the full courses, in the order they will be worked.
 *
 * The page answers the three questions an academy asks about a queue: who is
 * waiting for this course and in what order, how each of them joined, and what
 * happened to the people who were offered a place. It is a read of one table
 * plus the two things an admin can do by hand: offer the next place now, and
 * take somebody off a queue.
 *
 * Offering by hand is not the normal way a place is offered - the pages that
 * free a place do it themselves, and a scheduled sweep catches anything they
 * missed - but a queue is a working list, and an admin who can see a free place
 * should not have to wait for the next sweep to hand it over.
 */
class WaitingListController extends Controller
{
    /**
     * The states the page can be narrowed to. "queue" is the default because it
     * is the working list: the people a place will be offered to.
     */
    private const STATES = ['queue', 'lapsed', 'left', 'claimed', 'all'];

    public function index(Request $request)
    {
        $this->authorize('viewWaitingList', Student::class);

        $state = ListFilters::value($request, 'state', self::STATES);

        if ($state === '') {
            $state = 'queue';
        }

        // The courses a queue can form in front of, not only the ones that
        // already have somebody in line. Building the list from the entries
        // meant the filter offered nothing at all while the queue was empty,
        // which is exactly when somebody goes looking for a course in it.
        //
        // Two kinds of course are left out because a queue cannot form in front
        // of them: one that is archived, which is off the site and takes no
        // enrolments, and one with no capacity, which is never full and so has
        // no line. A course that already has a queue keeps its place even if it
        // has since been archived, so the people in it stay reachable.
        $queuedCourseIds = DB::table('course_waiting_list')->distinct()->pluck('course_id');

        $courses = Course::query()
            ->where(function ($eligible) use ($queuedCourseIds) {
                $eligible->where(function ($open) {
                    $open->whereNull('archived_at')->whereNotNull('capacity');
                })->orWhereIn('id', $queuedCourseIds);
            })
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $course = ListFilters::value($request, 'course', array_keys($courses));

        $query = WaitingListEntry::query()
            // The row prints the student and the course, so both come with the
            // list instead of one query per row.
            ->with(['student:id,name,email,archived_at', 'course:id,name,capacity,archived_at'])
            ->when($course !== '', function ($narrow) use ($course) {
                $narrow->where('course_id', (int) $course);
            })
            ->when($state !== 'all', function ($narrow) use ($state) {
                if ($state === 'lapsed') {
                    return $narrow->where('status', WaitingListEntry::LAPSED);
                }

                if ($state === 'left') {
                    return $narrow->where('status', WaitingListEntry::LEFT);
                }

                if ($state === 'claimed') {
                    return $narrow->where('status', WaitingListEntry::CLAIMED);
                }

                return $narrow->whereIn('status', WaitingListEntry::IN_QUEUE);
            })
            // The order the queue is worked in: each course, then the person
            // who has waited longest.
            ->orderBy('course_id')
            ->orderBy('joined_at')
            ->orderBy('id')
            ->get();

        // Where each row stands in its own queue, counted over the people still
        // in it rather than over the rows this filter happens to show: a lapsed
        // offer is not a place in the queue.
        $positions = [];

        foreach ($query->pluck('course_id')->unique() as $courseId) {
            $inQueue = WaitingListEntry::where('course_id', $courseId)
                ->whereIn('status', WaitingListEntry::IN_QUEUE)
                ->orderBy('joined_at')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            foreach ($inQueue as $index => $id) {
                $positions[$id] = $index + 1;
            }
        }

        $data['queues'] = $query->groupBy('course_id');
        $data['positions'] = $positions;
        $data['state'] = $state;
        $data['course'] = $course;
        $data['counts'] = $this->counts();
        $data['states'] = [
            'queue' => __('admin.waiting.tab_queue'),
            'lapsed' => __('admin.waiting.tab_lapsed'),
            'left' => __('admin.waiting.tab_left'),
            'claimed' => __('admin.waiting.tab_claimed'),
            'all' => __('admin.waiting.tab_all'),
        ];
        $data['filters'] = [
            [
                'name' => 'course',
                'search' => route('admin.search.courses'),
                'label' => __('admin.waiting.th_course'),
                'all' => __('common.filter.all_courses'),
                'value' => $course,
                'options' => $courses,
            ],
        ];

        return view('admin.waiting-list.index')->with($data);
    }

    /**
     * Offer every free place on one course to the front of its queue.
     */
    public function offer(Request $request, $course_id, WaitingList $list)
    {
        $this->authorize('viewWaitingList', Student::class);

        $course = Course::findOrFail($course_id);

        $offered = $list->offerNextPlaces($course);

        if ($offered === 0) {
            return back()->with('error', __('admin.waiting.flash.nothing_to_offer'));
        }

        return back()->with('status', trans_choice('admin.waiting.flash.offered', $offered, ['count' => $offered]));
    }

    /**
     * Take one student off a queue. The place they were holding, if any, goes
     * to the next person, and they are told they were taken off.
     */
    public function remove(Request $request, $entry_id, WaitingList $list)
    {
        $this->authorize('viewWaitingList', Student::class);

        $entry = WaitingListEntry::findOrFail($entry_id);

        if (! $list->remove($entry)) {
            return back()->with('error', __('admin.waiting.flash.not_in_queue'));
        }

        return back()->with('status', __('admin.waiting.flash.removed', [
            'student' => optional($entry->student)->name,
            'course' => optional($entry->course)->name,
        ]));
    }

    /**
     * How many rows are in each state, for the tabs.
     *
     * @return array<string, int>
     */
    private function counts(): array
    {
        $counts = DB::table('course_waiting_list')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $queue = (int) ($counts[WaitingListEntry::WAITING] ?? 0) + (int) ($counts[WaitingListEntry::OFFERED] ?? 0);

        return [
            'queue' => $queue,
            'lapsed' => (int) ($counts[WaitingListEntry::LAPSED] ?? 0),
            'left' => (int) ($counts[WaitingListEntry::LEFT] ?? 0),
            'claimed' => (int) ($counts[WaitingListEntry::CLAIMED] ?? 0),
            'all' => $queue
                + (int) ($counts[WaitingListEntry::LAPSED] ?? 0)
                + (int) ($counts[WaitingListEntry::LEFT] ?? 0)
                + (int) ($counts[WaitingListEntry::CLAIMED] ?? 0),
        ];
    }
}
