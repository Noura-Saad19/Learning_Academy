<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        $status = (string) $request->query('status', 'pending');

        if (! in_array($status, ['pending', 'approve', 'reject', 'all'], true)) {
            $status = 'pending';
        }

        $search = trim((string) $request->query('q', ''));

        $query = DB::table('course_student')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->select(
                'course_student.id',
                'course_student.status',
                'course_student.created_at',
                'course_student.student_id',
                'course_student.course_id',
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

        $data['requests'] = $query->paginate(15)->withQueryString();
        $data['status'] = $status;
        $data['search'] = $search;

        $data['counts'] = [
            'pending' => DB::table('course_student')->where('status', 'pending')->count(),
            'approve' => DB::table('course_student')->where('status', 'approve')->count(),
            'reject' => DB::table('course_student')->where('status', 'reject')->count(),
        ];
        $data['counts']['all'] = $data['counts']['pending'] + $data['counts']['approve'] + $data['counts']['reject'];

        return view('admin.requests.index')->with($data);
    }
}
