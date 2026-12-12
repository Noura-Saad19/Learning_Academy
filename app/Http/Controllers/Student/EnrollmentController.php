<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;

class EnrollmentController extends Controller
{
    public function index()
    {
        $student = auth()->guard('student')->user();

        $data['student'] = $student;
        $data['courses'] = $student->courses()
            ->orderBy('course_student.created_at', 'desc')
            ->orderBy('course_student.id', 'desc')
            ->get();
        $data['Category'] = Category::select('id', 'name')->get();
        $data['setting'] = Setting::select('logo', 'favicon')->first();
        $data['set'] = Setting::first();

        return view('student.enrollments.index')->with($data);
    }
}
