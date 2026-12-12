<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $data['students_count'] = Student::count();
        $data['courses_count'] = Course::count();
        $data['trainers_count'] = Trainer::count();
        $data['categories_count'] = Category::count();
        $data['pending_requests_count'] = DB::table('course_student')
            ->where('status', 'pending')
            ->count();

        return view('admin.index')->with($data);
    }
}
