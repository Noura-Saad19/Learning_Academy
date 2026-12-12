<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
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
        // The rating each of these three cards shows, from the published
        // reviews only, in one query.
        $data['courseRatings'] = Review::summaryByCourse($data['courses']->pluck('id')->all());
        $data['courses_count']=Course::active()->count();
        $data['trainers_count']=Trainer::count();
        // Only students who confirmed their email address have an account they
        // can sign in to. The row itself can also be an enrolment lead that was
        // never verified, so the table count would overstate the number. An
        // archived student has left the working lists, so they are not counted
        // as one of the academy's students either.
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
