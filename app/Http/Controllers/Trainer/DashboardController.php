<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trainer\AnnounceCourseRequest;
use App\Http\Requests\Trainer\CoursePageRequest;
use App\Http\Requests\Trainer\DashboardRequest;
use App\Http\Requests\Trainer\ReportRequest;
use App\Http\Requests\Trainer\RemoveStudentRequest;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Services\AnnounceToRoster;
use App\Services\RemoveEnrollment;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Models\RejectionReason;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(DashboardRequest $request)
    {
        $trainer = $this->trainer($request);

        // A search over the course names, and a course filter on the requests,
        // so a trainer with a long list can narrow it to one course.
        $search = ListSearch::term($request);
        $courseOptions = $trainer->courses()->orderBy('name')->get(['id', 'name', 'name_ar'])
            ->mapWithKeys(fn ($own) => [$own->id => $own->displayName()])->all();
        $course = ListFilters::value($request, 'course', array_keys($courseOptions));

        $courses = ListSearch::apply($trainer->courses()->select(['id', 'name', 'name_ar', 'small_desc', 'trainer_id', 'capacity'])
            ->withCount([
                'students as enrolled_count' => fn ($query) => $query->where('course_student.status', 'approve'),
                'students as pending_count' => fn ($query) => $query->where('course_student.status', 'pending'),
            ])
            ->orderBy('name')->orderBy('id'), $search, ['name', 'name_ar'])
            ->paginate(8, ['*'], 'course_page')->withQueryString()->fragment('courses');

        // The same count the course page uses, so a course the trainer is told
        // is full is full on both pages.
        $places = Course::placeCounts($courses->pluck('id')->all());

        $requests = ListFilters::equals($this->enrollments($trainer, 'pending'), 'course_student.course_id', $course)
            ->select([
                'course_student.id', 'course_student.student_id', 'course_student.course_id', 'course_student.created_at', 'course_student.reported_at',
                'students.name as student_name', 'courses.name as course_name',
            ])
            // Newest first: a request that arrived this morning is the one the
            // trainer is here to review, so it belongs on the first page.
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
            'places' => $places,
            'requests' => $requests,
            'reportReasons' => $requests->isEmpty() ? [] : RejectionReason::options(),
            'enrolledCount' => $this->enrollments($trainer, 'approve')->count(),
            // The waiting total counts every request, not the filtered page,
            // so the number on the card and the pill stay the real workload.
            'pendingTotal' => $this->enrollments($trainer, 'pending')->count(),
            'search' => $search,
            'filters' => [
                [
                    'name' => 'course',
                    'label' => __('trainer.dashboard.filter_course'),
                    'search' => route('trainer.search.courses'),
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

        // Every question on this course, hidden ones included: the trainer is the
        // one who hid them, and the reason is what they read back.
        $questions = \App\Models\CourseQuestion::with(['student:id,name', 'lesson:id,title', 'answer.trainer:id,name', 'answer.admin:id,username'])
            ->where('course_id', $ownCourse->id)
            ->orderBy('id')
            ->get();

        return view('trainer.course', [
            'trainer' => $trainer,
            'course' => $ownCourse,
            'questions' => $questions,
            'students' => $students,
            'search' => ListSearch::term($request),
            // The work this course still has waiting, so the page can point at
            // the queue instead of leaving the trainer to go and count.
            'waiting' => $this->enrollments($trainer, 'pending')->where('courses.id', $ownCourse->id)->count(),
            // Everyone whose place is confirmed, whatever the search above
            // narrows the list to: the email form writes to all of them, and
            // the page says how many that is before anything is sent.
            'rosterCount' => $ownCourse->approvedStudentCount(),
        ]);
    }

    /**
     * Take one student off this course. Their place is freed, which is the
     * reason a trainer needs it: a course that is full has no room for the next
     * student until a place comes back.
     */
    public function remove(RemoveStudentRequest $request, int $course, int $student, RemoveEnrollment $removals)
    {
        $ownCourse = Course::findOrFail($course);
        // Another trainer's course is not this trainer's to open, and the page
        // answers "not found" rather than confirming that it exists.
        abort_unless(Gate::allows('view', $ownCourse), 404);

        // Teaching the course is not enough to take a student off it. The
        // admin grants that ability, and a request that skips the button the
        // page would have hidden is refused here, the way the rest of the app
        // refuses what it will not do, instead of quietly doing nothing.
        abort_unless(Gate::allows('removeStudent', $ownCourse), 403, __('trainer.course.remove_forbidden'));

        $studentModel = Student::findOrFail($student);

        // Only a confirmed place is on this roster. A request that is still
        // waiting, or one that was rejected, is answered from the queue, not
        // deleted from here.
        $onRoster = DB::table('course_student')
            ->where('course_id', $ownCourse->id)
            ->where('student_id', $studentModel->id)
            ->where('status', 'approve')
            ->exists();

        $removed = $onRoster
            ? $removals->handle($ownCourse, $studentModel, $this->trainer($request))
            : null;

        // A roster opened in another tab can name a student who has already
        // been taken off the course: say so instead of claiming a removal.
        if ($removed === null) {
            return redirect()->to($this->rosterUrl($ownCourse, $request))
                ->with('status', __('trainer.course.remove_missing'));
        }

        return redirect()->to($this->rosterUrl($ownCourse, $request))
            ->with('status', __('trainer.course.removed', [
                'student' => $studentModel->name,
                'course' => $ownCourse->name,
            ]));
    }

    /**
     * Write one message to everyone whose place on this course is confirmed.
     * The waiting and rejected requests are not written to: they hold no place,
     * and their answer is still the queue's to give.
     */
    public function announce(AnnounceCourseRequest $request, int $course, AnnounceToRoster $announcements)
    {
        $ownCourse = Course::findOrFail($course);
        abort_unless(Gate::allows('announce', $ownCourse), 404);

        $data = $request->validated();
        $result = $announcements->handle($ownCourse, $data['subject'], $data['message']);

        if ($result['sent'] === 0 && $result['failed'] === 0) {
            $status = __('trainer.course.email_none');
        } elseif ($result['failed'] === 0) {
            $status = trans_choice('trainer.course.email_sent', $result['sent'], ['count' => $result['sent']]);
        } else {
            $status = trans_choice('trainer.course.email_partial', $result['sent'], ['count' => $result['sent'], 'failed' => $result['failed']]);
        }

        return redirect()->to(route('trainer.courses.show', $ownCourse->id))->with('status', $status);
    }

    /**
     * The roster as a spreadsheet: everyone whose place is confirmed, with the
     * date they were approved. The file opens as UTF-8, so the Arabic names
     * arrive as they were written rather than as mojibake.
     */
    public function exportRoster(int $course)
    {
        $ownCourse = Course::findOrFail($course);
        abort_unless(Gate::allows('view', $ownCourse), 404);

        $rows = DB::table('course_student')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->where('course_student.course_id', $ownCourse->id)
            ->where('course_student.status', 'approve')
            ->select(['students.name', 'students.email', 'course_student.updated_at'])
            ->orderBy('students.name')->orderBy('students.id')
            ->get();

        // A course named in Arabic has no Latin slug, so the id names the file
        // instead of leaving the name out of it.
        $name = Str::slug($ownCourse->name) ?: 'course-'.$ownCourse->id;
        $filename = 'roster-'.$name.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            // The byte order mark is what tells a spreadsheet the file is
            // UTF-8. Without it Excel reads the Arabic names as mojibake.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                __('trainer.course.csv.name'),
                __('trainer.course.csv.email'),
                __('trainer.course.csv.approved_on'),
            ], ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->name,
                    $row->email,
                    Carbon::parse($row->updated_at)->format('Y-m-d'),
                ], ',', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The roster, on the page and the search the trainer was working through.
     */
    private function rosterUrl(Course $course, Request $request): string
    {
        $query = [];

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query['q'] = $search;
        }

        $page = (int) $request->input('page', 1);
        if ($page > 1) {
            $query['page'] = $page;
        }

        return route('trainer.courses.show', ['course' => $course->id] + $query);
    }

    public function report(ReportRequest $request, int $course, int $student)
    {
        $trainer = $this->trainer($request);
        $data = $request->validated();
        $result = DB::transaction(function () use ($trainer, $course, $student, $data) {
            // Use the same course-first lock order as the admin decision service.
            $trainer->courses()->lockForUpdate()->findOrFail($course);
            $query = DB::table('course_student')->where('course_id', $course)->where('student_id', $student);
            $enrollment = $query->lockForUpdate()->first();
            abort_if($enrollment === null, 404);

            if ($enrollment->status !== 'pending') {
                return 'answered';
            }

            if ($enrollment->reported_at !== null) {
                return 'already_sent';
            }

            $reason = RejectionReason::resolve($data['rejection_reason'], $data['rejection_reason_other'] ?? null);
            if ($reason === null) {
                return 'missing';
            }

            // Report is internal and does not alter status or the decision timestamp.
            $query->update([
                'reported_by_trainer_id' => $trainer->id,
                'reported_by_trainer_name' => $trainer->name,
                'reported_at' => now(),
                'report_reason_id' => $reason['id'],
                'report_reason_en' => $reason['en'],
                'report_reason_ar' => $reason['ar'],
                'report_reason_text' => $reason['text'],
                'report_note' => $data['report_note'],
            ]);

            return 'sent';
        }, 3);

        $redirect = redirect()->to(route('trainer.dashboard', $this->returnTo($request)).'#requests');
        return match ($result) {
            'missing' => $redirect->withErrors(['rejection_reason' => __('rejection.report_invalid')])->withInput(),
            'answered' => $redirect->with('status', __('rejection.report_answered')),
            'already_sent' => $redirect->with('status', __('rejection.report_already_sent')),
            'sent' => $redirect->with('status', __('rejection.report_sent')),
        };
    }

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
