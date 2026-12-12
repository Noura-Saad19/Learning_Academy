<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Support\EnrollmentRequests;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        // The headline numbers are the records the academy is working with. An
        // archived course or student is not deleted, so it is counted
        // separately and shown on the page instead of quietly disappearing.
        $data['students_count'] = Student::active()->count();
        $data['courses_count'] = Course::active()->count();
        $data['archived_students_count'] = Student::archived()->count();
        $data['archived_courses_count'] = Course::archived()->count();
        $data['trainers_count'] = Trainer::count();
        $data['categories_count'] = Category::count();

        // The banner and the sidebar badge read the same counts as the requests
        // queue, so the three numbers cannot disagree.
        $request_counts = EnrollmentRequests::counts();

        $data['requests_count'] = $request_counts['all'];
        $data['pending_requests_count'] = $request_counts['pending'];

        // The newest enrollment requests, with the names the dashboard shows.
        $data['latest_requests'] = DB::table('course_student')
            ->join('students', 'students.id', '=', 'course_student.student_id')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->select(
                'course_student.id',
                'course_student.status',
                'course_student.created_at',
                'course_student.student_id',
                'students.name as student_name',
                'students.email as student_email',
                'students.archived_at as student_archived_at',
                'courses.name as course_name',
                'courses.archived_at as course_archived_at'
            )
            ->orderByDesc('course_student.created_at')
            ->orderByDesc('course_student.id')
            ->limit(6)
            ->get();

        $data['courses_by_category'] = Category::withCount(['courses' => function ($query) {
            // the same rule as the headline count: an archived course is off
            // the catalogue, so it does not sit in a category's total
            $query->whereNull('archived_at');
        }])
            ->orderByDesc('courses_count')
            ->orderBy('name')
            ->get();

        $data['latest_students'] = Student::orderByDesc('id')
            ->limit(5)
            ->get(['id', 'name', 'email', 'speciality', 'created_at', 'archived_at']);

        $data['admin_name'] = auth('admin')->user()->username ?? 'Admin';

        return view('admin.index')->with($data);
    }
}
