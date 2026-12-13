<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Support\EnrollmentRequests;
use App\Support\ListFilters;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnrollmentRequestController extends Controller
{
    /**
     * Every enrolment request in one list, so an admin can answer one without
     * opening the student's own page first.
     *
     * Approving and rejecting still go through the student routes that already
     * exist (admin.students.approveCourses / rejectCourses): they record the
     * decision and email the student. This page only reads.
     */
    public function index(Request $request)
    {
        $this->authorize('viewEnrollmentQueue', Student::class);

        $status = (string) $request->query('status', 'pending');

        if (! in_array($status, ['pending', 'approve', 'reject', 'all'], true)) {
            $status = 'pending';
        }

        $search = trim((string) $request->query('q', ''));

        // The course filter, on top of the status tabs. Only the courses that
        // have a request are offered, so the filter cannot lead nowhere.
        $courses = DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->distinct()
            ->orderBy('courses.name')
            ->pluck('courses.name', 'course_student.course_id')
            ->all();
        $course = ListFilters::value($request, 'course', array_keys($courses));

        $query = DB::table('course_student')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->select(
                'course_student.id',
                'course_student.status',
                'course_student.created_at',
                'course_student.student_id',
                'course_student.course_id',
                'course_student.reported_at',
                'course_student.reported_by_trainer_name',
                'course_student.report_reason_en',
                'course_student.report_reason_ar',
                'course_student.report_reason_text',
                'course_student.report_note',
                'students.name as student_name',
                'students.email as student_email',
                // A request for an archived course, or from an archived
                // student, is still a real request waiting for an answer, so
                // it stays in the queue and the queue says why it looks odd.
                'students.archived_at as student_archived_at',
                'courses.name as course_name',
                'courses.archived_at as course_archived_at'
            );

        if ($status !== 'all') {
            $query->where('course_student.status', $status);
        }

        // The queue is worked from the top, so the pending list starts with the
        // request that has been waiting longest. A decided list shows the
        // newest decision first.
        if ($status === 'pending') {
            $query->orderBy('course_student.created_at')->orderBy('course_student.id');
        } else {
            $query->orderByDesc('course_student.created_at')->orderByDesc('course_student.id');
        }

        if ($search !== '') {
            $like = '%'.$search.'%';

            $query->where(function ($matches) use ($like) {
                $matches->where('students.name', 'like', $like)
                    ->orWhere('students.email', 'like', $like)
                    ->orWhere('courses.name', 'like', $like);
            });
        }

        $query = ListFilters::equals($query, 'course_student.course_id', $course);

        $data['requests'] = $query->paginate(ListPage::SIZE)->withQueryString();
        $data['status'] = $status;
        $data['search'] = $search;

        $data['filters'] = [
            [
                'name' => 'course',
                'label' => __('admin.requests.th_course'),
                'all' => __('common.filter.all_courses'),
                'value' => $course,
                'options' => $courses,
            ],
        ];

        // The tabs and the Clear button carry the search and the filter, so a
        // tab switch narrows the same list instead of starting over.
        $data['carried'] = array_filter(['q' => $search, 'course' => $course], fn ($value) => $value !== '');

        // The same counts the sidebar badge and the dashboard banner show.
        $data['counts'] = EnrollmentRequests::counts();

        return view('admin.requests.index')->with($data);
    }
}
