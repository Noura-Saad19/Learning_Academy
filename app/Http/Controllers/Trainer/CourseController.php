<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Support\BilingualName;
use App\Support\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * A trainer writes a course of their own.
 *
 * Three things are the academy's and never the trainer's: who teaches it, what
 * it costs, and whether it goes on the site. The owner is the trainer the
 * session belongs to, so a posted trainer_id is ignored; the price starts at
 * nothing and the academy sets it when it approves the course; and the course is
 * written with no approval, which is what keeps it off the catalogue and out of
 * the enrolment path until an admin has read it.
 */
class CourseController extends Controller
{
    public function create()
    {
        return view('trainer.courses.create')->with([
            'categories' => Category::orderBy('name')->get(['id', 'name', 'name_ar']),
        ]);
    }

    public function store(Request $request)
    {
        $trainer = Auth::guard('trainer')->user();

        $data = $request->validate(BilingualName::rules(50) + [
            'small_desc' => 'required|string|max:191',
            'desc' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'language' => ['required', Rule::in(array_keys(Course::LANGUAGES))],
            // The photo is the trainer's own choice: a course can be written
            // and sent for approval before there is a picture for it. The size
            // and the dimensions are the course photo's own limits
            // (Course::IMAGE_*), the same ones the dashboard's form uses.
            'img' => 'nullable|image|mimetypes:image/jpeg,image/png'
                .'|max:'.Course::IMAGE_MAX_KB
                .'|dimensions:max_width='.Course::IMAGE_MAX_EDGE.',max_height='.Course::IMAGE_MAX_EDGE,
        ], BilingualName::messages() + [
            'img.max' => __('courses.image_too_large', ['max' => number_format(Course::IMAGE_MAX_KB / 1024, 1)]),
            'img.dimensions' => __('courses.image_too_wide', ['max' => number_format(Course::IMAGE_MAX_EDGE)]),
            'img.image' => __('courses.image_not_a_photo'),
            'img.mimetypes' => __('courses.image_not_a_photo'),
        ]);

        if ($request->hasFile('img')) {
            $data['img'] = PhotoUpload::store($request->file('img'), 'Courses', Course::IMAGE_STORED_EDGE);
        } else {
            $data['img'] = '';
        }

        // The academy's three decisions, not the form's.
        $data['trainer_id'] = $trainer->getKey();
        $data['price'] = 0;
        $data['approved_at'] = null;

        $course = Course::create($data);

        return redirect(route('trainer.courses.show', $course->id))
            ->with('status', __('trainer.courses.submitted'));
    }
}
