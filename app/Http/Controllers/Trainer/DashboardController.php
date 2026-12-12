<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Trainer;
use App\Services\DecideEnrollment;
use App\Support\ListFilters;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    /**
     * How many requests one page of the queue holds. The bulk actions act on
     * a page, so the two have to agree on what a page is.
     */
    private const REQUESTS_PER_PAGE = 10;

    public function index(Request $request)
    {
        $this->validatePages($request, ['course_page', 'request_page']);
        $trainer = $this->trainer($request);

        // A search over the course names, and a course filter and a student
        // search on the requests, so a trainer with a long list can narrow it.
        $search = ListSearch::term($request);
        $studentSearch = ListSearch::term($request, 'student');
        $courseOptions = $trainer->courses()->orderBy('name')->pluck('name', 'id')->all();
        $course = ListFilters::value($request, 'course', array_keys($courseOptions));

        $courses = ListSearch::apply($trainer->courses()->select(['id', 'name', 'small_desc', 'trainer_id'])
            ->withCount([
                'students as enrolled_count' => fn ($query) => $query->where('course_student.status', 'approve'),
                'students as pending_count' => fn ($query) => $query->where('course_student.status', 'pending'),
            ])
            ->orderBy('name')->orderBy('id'), $search, ['name'])
            ->paginate(8, ['*'], 'course_page')->withQueryString()->fragment('courses');

        $requests = $this->requests($trainer, $course, $studentSearch)
            ->paginate(self::REQUESTS_PER_PAGE, ['*'], 'request_page')->withQueryString()->fragment('requests');

        if ($redirect = $this->beyondLastPage($request, [
            'request_page' => $requests,
            'course_page' => $courses,
        ])) {
            return $redirect;
        }

        // What arrived since the trainer last opened the queue. A trainer who
        // has never opened it gets no markers: there is no earlier visit to
        // measure against, so this visit becomes the mark.
        $lastSeen = $trainer->requests_seen_at;
        $newSince = $lastSeen === null ? 0 : $this->requests($trainer, $course, $studentSearch)
            ->where('course_student.created_at', '>', $lastSeen)->count();

        $trainer->forceFill(['requests_seen_at' => now()])->save();

        return view('trainer.dashboard', [
            'trainer' => $trainer,
            'courses' => $courses,
            'requests' => $requests,
            'enrolledCount' => $this->enrollments($trainer, 'approve')->count(),
            // The waiting total counts every request, not the filtered page,
            // so the number on the card and the pill stay the real workload.
            'pendingTotal' => $this->enrollments($trainer, 'pending')->count(),
            'search' => $search,
            'studentSearch' => $studentSearch,
            'back' => $this->returnTo($request),
            'lastSeen' => $lastSeen,
            'newSince' => $newSince,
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

    public function course(Request $request, int $course)
    {
        $this->validatePages($request, ['page']);
        // Keep the roster query scoped even if ownership changes between reads.
        $trainer = $this->trainer($request);
        $ownCourse = $trainer->courses()->select(['id', 'name', 'small_desc', 'trainer_id'])->findOrFail($course);
        $students = ListSearch::apply($this->enrollments($trainer, 'approve')->where('courses.id', $ownCourse->id)
            ->select(['students.id', 'students.name', 'course_student.created_at']), ListSearch::term($request), ['students.name'])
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
        ]);
    }

    /**
     * One request on its own page, so the trainer can read it in full and
     * answer it without losing the page of the queue they came from.
     */
    public function show(Request $request, int $enrollment)
    {
        $trainer = $this->trainer($request);

        $row = DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->where('courses.trainer_id', $trainer->id)
            ->where('course_student.id', $enrollment)
            ->select([
                'course_student.id', 'course_student.course_id', 'course_student.student_id',
                'course_student.status', 'course_student.created_at',
                'students.name as student_name', 'students.email as student_email',
                'courses.name as course_name', 'courses.small_desc as course_desc',
            ])
            ->first();

        abort_if($row === null, 404);

        return view('trainer.request', [
            'trainer' => $trainer,
            'request' => $row,
            'back' => $this->returnTo($request),
        ]);
    }

    public function decide(Request $request, int $course, int $student, DecideEnrollment $decisions)
    {
        $data = $request->validate([
            'decision' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'request_page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'course' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'student' => ['sometimes', 'nullable', 'string', 'max:100'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $result = $decisions->handle($course, $student, $data['decision'], $this->trainer($request));

        $message = [
            DecideEnrollment::UNCHANGED => 'That request has already been answered.',
            DecideEnrollment::SENT => $data['decision'] === 'approve' ? 'Request approved. The student was emailed.' : 'Request rejected. The student was emailed.',
            DecideEnrollment::DELIVERY_FAILED => 'The decision was saved, but the confirmation email could not be sent. Contact the academy to follow up.',
        ][$result];

        return redirect()->to(route('trainer.dashboard', $this->returnTo($request)).'#requests')->with('status', $message);
    }

    /**
     * Approve or reject a page of requests in one go.
     *
     * Every row is decided on its own, through the same service a single
     * decision uses, so a request another tab already answered is counted
     * rather than overwritten, and no student is mailed twice. The answer
     * says what happened to all of them.
     */
    public function decideMany(Request $request, DecideEnrollment $decisions)
    {
        $trainer = $this->trainer($request);
        $courseOptions = $trainer->courses()->pluck('id')->all();
        $course = ListFilters::from($request->input('course'), $courseOptions);
        $studentSearch = ListSearch::term($request, 'student');

        $data = $request->validate([
            'decision' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'selected' => ['sometimes', 'array', 'max:100'],
            'selected.*' => ['integer', 'min:1'],
            'select_all' => ['sometimes', 'in:1'],
            'request_page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'course' => ['sometimes', 'nullable', 'string', 'max:20'],
            'student' => ['sometimes', 'nullable', 'string', 'max:100'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['selected'] ?? [])));

        // "Select all on this page" without scripting: the server works out
        // the same page the trainer is looking at and takes every row on it.
        if ($ids === [] && ($data['select_all'] ?? null) === '1') {
            $ids = $this->requests($trainer, $course, $studentSearch)
                ->forPage(max(1, (int) $request->input('request_page', 1)), self::REQUESTS_PER_PAGE)
                ->pluck('course_student.id')->map(fn ($id) => (int) $id)->all();
        }

        if ($ids === []) {
            return redirect()->to(route('trainer.dashboard', $this->returnTo($request)).'#requests')
                ->withErrors(['selected' => __('trainer.bulk.nothing_selected')]);
        }

        // Only this trainer's own rows, whatever ids the request carried.
        $rows = DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->where('courses.trainer_id', $trainer->id)
            ->whereIn('course_student.id', $ids)
            ->select('course_student.id', 'course_student.course_id', 'course_student.student_id', 'course_student.status')
            ->get();

        // Ids that are not this trainer's own pending rows: another trainer's
        // request, a deleted one, or a row that moved out of the queue.
        $ignored = count($ids) - $rows->count();

        $answered = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($rows as $row) {
            if ($row->status !== 'pending') {
                $skipped++;

                continue;
            }

            $result = $decisions->handle((int) $row->course_id, (int) $row->student_id, $data['decision'], $trainer);
            if ($result === DecideEnrollment::SENT) {
                $answered++;
            } elseif ($result === DecideEnrollment::UNCHANGED) {
                $skipped++;
            } else {
                $failed++;
            }
        }

        $parts = [];
        if ($answered > 0) {
            $parts[] = __('trainer.bulk.done_'.$data['decision'], ['count' => $answered]);
        }
        if ($skipped > 0) {
            $parts[] = __('trainer.bulk.skipped', ['count' => $skipped]);
        }
        if ($failed > 0) {
            $parts[] = __('trainer.bulk.failed', ['count' => $failed]);
        }
        if ($ignored > 0) {
            $parts[] = __('trainer.bulk.ignored', ['count' => $ignored]);
        }

        return redirect()->to(route('trainer.dashboard', $this->returnTo($request)).'#requests')
            ->with('status', implode(' ', $parts));
    }

    /**
     * The queue of waiting requests, filtered and searched. One definition, so
     * the page the trainer sees and the page a bulk action acts on are the
     * same rows.
     */
    private function requests(Trainer $trainer, string $course, string $studentSearch)
    {
        return ListSearch::apply(
            ListFilters::equals($this->enrollments($trainer, 'pending'), 'course_student.course_id', $course)
                ->select([
                    'course_student.id', 'course_student.student_id', 'course_student.course_id', 'course_student.created_at',
                    'students.name as student_name', 'students.email as student_email', 'courses.name as course_name',
                ]),
            $studentSearch,
            ['students.name', 'students.email']
        )
            // Newest first: a request that arrived this morning is the one the
            // trainer is here to answer, so it belongs on the first page.
            ->orderByDesc('course_student.created_at')->orderByDesc('course_student.id');
    }

    /**
     * Where a decision sends the trainer back to: the page of the queue they
     * were working through, with the filter and the searches they had applied.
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

        $student = trim((string) $request->input('student', ''));
        if ($student !== '') {
            $query['student'] = $student;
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
        foreach (['q', 'student', 'course', 'request_page', 'course_page'] as $param) {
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

    private function validatePages(Request $request, array $fields): void
    {
        $request->validate(array_fill_keys($fields, 'sometimes|integer|min:1|max:1000000'));
    }
}
