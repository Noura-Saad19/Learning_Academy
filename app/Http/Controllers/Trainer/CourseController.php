<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Rules\UniqueDisplayName;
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

        $rules = BilingualName::rules(50);

        // One trainer cannot write the same course twice: the workspace and the
        // catalogue would show two rows a reader reads as one, and the requests,
        // the money and the reviews would be split between them. Across trainers
        // the name is free to repeat, so the check is scoped to this trainer.
        $rules[trim((string) $request->input('name')) === '' ? 'name_ar' : 'name'][] = new UniqueDisplayName(
            'courses',
            $request->input('name_ar'),
            null,
            ['trainer_id' => $trainer->getKey()],
            true,
            'admin.courses.name_taken'
        );

        $data = $request->validate($rules + [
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
            // The two sentences that read as the label on the page rather than
            // as the column behind it: the form says "One line about the
            // course" and "What the course covers", and an error about a "small
            // description" names a field nobody can see.
            'small_desc.required' => __('trainer.courses.errors.small_desc_required'),
            'desc.required' => __('trainer.courses.errors.desc_required'),
        ], [
            // The labels the page prints, in lower case: the framework puts the
            // name in the middle of its sentence ("The :attribute must not be
            // greater than ..."), so a capital would read as a mistake. The two
            // sentences that need the label's own capital are written out above.
            'name' => 'course name',
            'name_ar' => 'Arabic name',
            'small_desc' => 'one line about the course',
            'desc' => 'what the course covers',
            'category_id' => 'category',
            'language' => 'language',
            'img' => 'course image',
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
