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
    public function index(Request $request)
    {
        $this->validatePages($request, ['course_page', 'request_page']);
        $trainer = $this->trainer($request);

        // A search over the course names, and a course filter on the requests,
        // so a trainer with a long list can narrow it to one course.
        $search = ListSearch::term($request);
        $courseOptions = $trainer->courses()->orderBy('name')->pluck('name', 'id')->all();
        $course = ListFilters::value($request, 'course', array_keys($courseOptions));

        $courses = ListSearch::apply($trainer->courses()->select(['id', 'name', 'small_desc', 'trainer_id'])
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
            ->orderBy('course_student.created_at')->orderBy('course_student.id')
            ->paginate(10, ['*'], 'request_page')->withQueryString()->fragment('requests');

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

    public function course(Request $request, int $course)
    {
        $this->validatePages($request, ['page']);
        // Keep the roster query scoped even if ownership changes between reads.
        $trainer = $this->trainer($request);
        $ownCourse = $trainer->courses()->select(['id', 'name', 'small_desc', 'trainer_id'])->findOrFail($course);
        $students = ListSearch::apply($this->enrollments($trainer, 'approve')->where('courses.id', $ownCourse->id)
            ->select(['students.id', 'students.name', 'course_student.created_at']), ListSearch::term($request), ['students.name'])
            ->orderBy('students.name')->orderBy('students.id')->paginate(20)->withQueryString();

        return view('trainer.course', [
            'trainer' => $trainer,
            'course' => $ownCourse,
            'students' => $students,
            'search' => ListSearch::term($request),
        ]);
    }

    public function decide(Request $request, int $course, int $student, DecideEnrollment $decisions)
    {
        $data = $request->validate(['decision' => ['required', 'string', Rule::in(['approve', 'reject'])]]);
        $result = $decisions->handle($course, $student, $data['decision'], $this->trainer($request));

        $message = [
            DecideEnrollment::UNCHANGED => 'That request has already been answered.',
            DecideEnrollment::SENT => $data['decision'] === 'approve' ? 'Request approved. The student was emailed.' : 'Request rejected. The student was emailed.',
            DecideEnrollment::DELIVERY_FAILED => 'The decision was saved, but the confirmation email could not be sent. Contact the academy to follow up.',
        ][$result];

        return redirect()->to(route('trainer.dashboard').'#requests')->with('status', $message);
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
