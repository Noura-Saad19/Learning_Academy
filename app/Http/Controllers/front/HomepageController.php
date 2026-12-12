<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use App\Models\SiteContent;
use App\Models\Student;
use App\Models\Testmonial;
use App\Models\Trainer;
use Illuminate\Http\Request;

class HomepageController extends Controller
{
    public function index()
    {
        $data['banner']=SiteContent::select('content')->where('name','banner')->first();
        // An archived course is off the public site: it is not offered here and
        // it is not counted as part of the catalogue.
        $data['courses'] = Course::active()
            ->select('id', 'name', 'small_desc', 'category_id', 'trainer_id', 'img', 'price')
            ->orderBy('id', 'desc')
            ->take(3)
            ->get();
        $data['courses_count']=Course::active()->count();
        $data['trainers_count']=Trainer::count();
        // Archived students are out of the working lists and leads that never
        // confirmed their address have no account to sign in to, so neither is
        // counted here.
        $data['students_count']=Student::active()->whereNotNull('email_verified_at')->count();

        $data['testmonials']=Testmonial::select('name','spec','desc','img')->get();

        $data['Category'] = Category::select('id', 'name')
            ->get();

        $data['setting'] = Setting::select('logo', 'favicon')
            ->first();

        $data['set'] = Setting::first();
        return view('front.index')->with($data);
    }
}
