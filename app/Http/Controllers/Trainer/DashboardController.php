<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trainer\CoursePageRequest;
use App\Http\Requests\Trainer\DashboardRequest;
use App\Http\Requests\Trainer\DecideRequest;
use App\Models\Course;
use App\Models\Trainer;
use App\Services\DecideEnrollment;
use App\Support\ListFilters;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index(DashboardRequest $request)
    {
        $trainer = $this->trainer($request);

        // A search over the course names, and a course filter on the requests,
        // so a trainer with a long list can narrow it to one course.
        $search = ListSearch::term($request);
        $courseOptions = $trainer->courses()->orderBy('name')->pluck('name', 'id')->all();
        $course = ListFilters::value($request, 'course', array_keys($courseOptions));

        $courses = ListSearch::apply($trainer->courses()->select(['id', 'name', 'small_desc', 'trainer_id', 'capacity'])
            ->withCount([
                'students as enrolled_count' => fn ($query) => $query->where('course_student.status', 'approve'),
                'students as pending_count' => fn ($query) => $query->where('course_student.status', 'pending'),
            ])
            ->orderBy('name')->orderBy('id'), $search, ['name'])
            ->paginate(8, ['*'], 'course_page')->withQueryString()->fragment('courses');

        $requests = ListFilters::equals($this->enrollments($trainer, 'pending'), 'course_student.course_id', $course)
            ->select([
                'course_student.id', 'course_student.student_id', 'course_student.course_id', 'course_student.created_at',
                'students.name as student_name', 'courses.name as course_name',
            ])
            // Newest first: a request that arrived this morning is the one the
            // trainer is here to answer, so it belongs on the first page.
            ->orderByDesc('course_student.created_at')->orderByDesc('course_student.id')
            ->paginate(10, ['*'], 'request_page')->withQueryString()->fragment('requests');

        if ($redirect = $this->beyondLastPage($request, [
            'request_page' => $requests,
            'course_page' => $courses,
        ])) {
            return $redirect;
        }

        return view('trainer.dashboard', [
            'trainer' => $trainer,
            'courses' => $courses,
            'requests' => $requests,
            'enrolledCount' => $this->enrollments($trainer, 'approve')->count(),
            // The waiting total counts every request, not the filtered page,
            // so the number on the card and the pill stay the real workload.
            'pendingTotal' => $this->enrollments($trainer, 'pending')->count(),
            'search' => $search,
            'filters' => [
                [
                    'name' => 'course',
                    'label' => __('trainer.dashboard.filter_course'),
                    'all' => __('common.filter.all_courses'),
                    'value' => $course,
                    'options' => $courseOptions,
                ],
            ],
        ]);
    }

    public function course(CoursePageRequest $request, int $course)
    {
        // Keep the roster query scoped even if ownership changes between reads.
        $trainer = $this->trainer($request);
        $ownCourse = Course::findOrFail($course);

        // Another trainer's course is not this trainer's to open, and the page
        // answers "not found" rather than confirming that it exists.
        abort_unless(Gate::allows('view', $ownCourse), 404);
        $students = ListSearch::apply($this->enrollments($trainer, 'approve')->where('courses.id', $ownCourse->id)
            // The approval date is when the decision was made, which is the
            // last write on the row; the request date is created_at.
            ->select(['students.id', 'students.name', 'students.email', 'course_student.created_at', 'course_student.updated_at']),
            ListSearch::term($request), ['students.name'])
            ->orderBy('students.name')->orderBy('students.id')->paginate(20)->withQueryString();

        if ($students->currentPage() > $students->lastPage()) {
            $query = array_filter(['q' => ListSearch::term($request)]);
            $page = max(1, $students->lastPage());
            if ($page > 1) {
                $query['page'] = $page;
            }

            return redirect()->to(route('trainer.courses.show', ['course' => $ownCourse->id] + $query));
        }

        return view('trainer.course', [
            'trainer' => $trainer,
            'course' => $ownCourse,
            'students' => $students,
            'search' => ListSearch::term($request),
            // The work this course still has waiting, so the page can point at
            // the queue instead of leaving the trainer to go and count.
            'waiting' => $this->enrollments($trainer, 'pending')->where('courses.id', $ownCourse->id)->count(),
        ]);
    }

    public function decide(DecideRequest $request, int $course, int $student, DecideEnrollment $decisions)
    {
        $data = $request->validated();
        // A course the trainer does not teach is not one they can answer for,
        // and saying "not found" keeps the rest of the catalog out of reach.
        $ownCourse = Course::findOrFail($course);
        abort_unless(Gate::allows('decide', $ownCourse), 404);

        $result = $decisions->handle($course, $student, $data['decision'], $this->trainer($request));

        $message = [
            DecideEnrollment::UNCHANGED => 'That request has already been answered.',
            DecideEnrollment::FULL => __('messages.enrollments.course_full', ['course' => $ownCourse->name]),
            DecideEnrollment::SENT => $data['decision'] === 'approve' ? 'Request approved. The student was emailed.' : 'Request rejected. The student was emailed.',
            DecideEnrollment::DELIVERY_FAILED => 'The decision was saved, but the confirmation email could not be sent. Contact the academy to follow up.',
        ][$result];

        return redirect()->to(route('trainer.dashboard', $this->returnTo($request)).'#requests')->with('status', $message);
    }

    /**
     * Where a decision sends the trainer back to: the page of the queue they
     * were working through, with the filter and the search they had applied.
     * Answering one request should not cost them their place in the list.
     */
    private function returnTo(Request $request): array
    {
        $query = [];

        $page = (int) $request->input('request_page', 1);
        if ($page > 1) {
            $query['request_page'] = $page;
        }

        $course = trim((string) $request->input('course', ''));
        if ($course !== '') {
            $query['course'] = $course;
        }

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query['q'] = $search;
        }

        return $query;
    }

    /**
     * A page number past the end of a list is not an error. It is a bookmark
     * that has gone stale, or the page a decision just emptied. Send the
     * trainer to the last page that still exists rather than a dead end whose
     * only way back is to walk the whole list again.
     */
    private function beyondLastPage(Request $request, array $paginators)
    {
        $clamped = [];
        foreach ($paginators as $param => $paginator) {
            if ($paginator->currentPage() > $paginator->lastPage()) {
                $clamped[$param] = max(1, $paginator->lastPage());
            }
        }

        if ($clamped === []) {
            return null;
        }

        $query = [];
        foreach (['q', 'course', 'request_page', 'course_page'] as $param) {
            $value = $request->query($param);
            if (is_string($value) && trim($value) !== '') {
                $query[$param] = trim($value);
            }
        }

        foreach ($clamped as $param => $page) {
            if ($page > 1) {
                $query[$param] = $page;
            } else {
                unset($query[$param]);
            }
        }

        return redirect()->to(route('trainer.dashboard', $query).'#'.(array_key_exists('request_page', $clamped) ? 'requests' : 'courses'));
    }

    private function trainer(Request $request): Trainer
    {
        return $request->user('trainer');
    }

    private function enrollments(Trainer $trainer, string $status)
    {
        return DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->where('courses.trainer_id', $trainer->id)->where('course_student.status', $status);
    }
}
