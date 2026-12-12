<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\PhotoUpload;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Course::class);

        $search = ListSearch::term($request);

        // Category, language and whether the course is on the site. The
        // category answers are the ones the table holds, so an empty category
        // is not offered as a filter that would return nothing.
        $categories = Category::select('id', 'name')->orderBy('name')->pluck('name', 'id')->all();
        $category = ListFilters::value($request, 'category', array_keys($categories));
        $languages = Course::LANGUAGES;
        $language = ListFilters::value($request, 'language', array_keys($languages));
        $status = ListFilters::value($request, 'status', ['active', 'archived']);

        $query = Course::select('id', 'name', 'price', 'img', 'category_id', 'language', 'archived_at')->orderByDesc('id');
        $query = ListFilters::equals($query, 'category_id', $category);
        $query = ListFilters::equals($query, 'language', $language);
        $query = ListFilters::archived($query, 'archived_at', $status);

        $courses = ListSearch::apply($query, $search, ['name'])->paginate(ListPage::SIZE)->withQueryString();

        $filters = [
            [
                'name' => 'category',
                'label' => __('admin.courses.category'),
                'all' => __('common.filter.all_categories'),
                'value' => $category,
                'options' => $categories,
            ],
            [
                'name' => 'language',
                'label' => __('common.language'),
                'all' => __('common.filter.all_languages'),
                'value' => $language,
                'options' => $languages,
            ],
            [
                'name' => 'status',
                'label' => __('common.status_label'),
                'all' => __('common.filter.all_statuses'),
                'value' => $status,
                'options' => ['active' => __('common.active'), 'archived' => __('common.archived')],
            ],
        ];

        return view('admin.courses.index', compact('courses', 'search', 'filters'));
    }

    public function create()
    {
        $this->authorize('create', Course::class);

        $data['cats']=Category::select('id','name')->get();
        $data['trainers']=Trainer::select('id','name')->get();
        $data['price_max']=Course::PRICE_MAX;
        $data['languages']=Course::LANGUAGES;
        return view('admin.courses.create')->with($data);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Course::class);

        $data = $this->validated($request);

        $photo = null;

        if ($request->hasFile('img')) {
            $photo = PhotoUpload::store($request->file('img'), 'Courses');
            $data['img'] = $photo;
        }

        try {
            Course::create($data);
        } catch (\Throwable $exception) {
            // Nothing was saved, so the photo that came with the request is
            // the only thing left to clean up.
            PhotoUpload::delete($photo, 'Courses');

            throw $exception;
        }

        return redirect(route('admin.courses.index'))->with('status', 'Course created.');
    }

    public function edit($id)
    {
        $data['cats']=Category::select('id','name')->get();
        $data['trainers']=Trainer::select('id','name')->get();
        $data['languages']=Course::LANGUAGES;
        $data['courses'] = Course::findOrFail($id);
        $this->authorize('update', $data['courses']);
        $data['price_max'] = Course::PRICE_MAX;
        return view('admin.courses.edit')->with($data);

    }

    public function update(Request $request)
    {
        $data = $this->validated($request, true);

        $course = Course::findOrFail($request->id);
        $this->authorize('update', $course);

        $oldPhoto = $course->img;
        $newPhoto = null;

        if ($request->hasFile('img')) {
            $newPhoto = PhotoUpload::store($request->file('img'), 'Courses');
            $data['img'] = $newPhoto;
        } else {
            $data['img'] = $oldPhoto;
        }

        try {
            $course->update($data);
        } catch (\Throwable $exception) {
            // The record still points at the old photo, so the new one is the
            // only file that can go.
            PhotoUpload::delete($newPhoto, 'Courses');

            throw $exception;
        }

        // The old photo goes once the record has stopped pointing at it, so a
        // failed save never leaves a course with no picture at all.
        if ($newPhoto !== null) {
            PhotoUpload::delete($oldPhoto, 'Courses');
        }

        return redirect(route('admin.courses.index'))->with('status', 'Course updated.');
    }

    public function delete($id)
    {
        $course = Course::findOrFail($id);
        $this->authorize('delete', $course);

        // The enrolment rows are the history of who asked for this course and
        // what they were told, so the foreign key refuses the delete and the
        // page says why instead of showing the database error.
        $students = DB::table('course_student')->where('course_id', $course->id)->count();

        if ($students > 0) {
            return back()->with('error', sprintf(
                '%s has %d %s enrolled or waiting for an answer, so the course cannot be deleted. '
                .'Archive it instead: it leaves the public site and keeps its enrolment history.',
                $course->name,
                $students,
                Str::plural('student', $students)
            ));
        }

        $course->delete();
        PhotoUpload::delete($course->img, 'Courses');

        return back()->with('status', 'Course deleted.');
    }

    /**
     * The rules and messages both the create and the edit form use, so the two
     * can never drift apart.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $editing = false): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'price' => ['required', 'integer', 'min:0', 'max:'.Course::PRICE_MAX],
            'small_desc' => 'required|string|max:191',
            'desc' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'trainer_id' => 'required|exists:trainers,id',
            'language' => ['required', Rule::in(array_keys(Course::LANGUAGES))],
            'img' => ($editing ? 'nullable' : 'required').'|image|mimes:jpg,jpeg,png',
        ], [
            'price.integer' => 'The price has to be a whole number of dollars, with no cents.',
            'price.min' => 'The price cannot be negative.',
            'price.max' => 'The price cannot be more than '.number_format(Course::PRICE_MAX).'.',
        ], [
            'small_desc' => 'small description',
            'desc' => 'description',
            'category_id' => 'category',
            'trainer_id' => 'trainer',
            'img' => 'image',
        ]);

        // Stored as the number the column holds, not as the string that came
        // off the form.
        $data['price'] = (int) $data['price'];

        return $data;
    }

    /**
     * Take a course off the public site. Everything about it stays on record,
     * and unarchive puts it back, so this is the answer for a course that
     * cannot be deleted because it has enrolments.
     */
    public function archive($id)
    {
        $course = Course::findOrFail($id);
        $this->authorize('archive', $course);

        $course->archive();

        return back()->with('status', $course->name.' is archived. It is off the public site and no longer takes new requests; its history is still here.');
    }

    public function unarchive($id)
    {
        $course = Course::findOrFail($id);
        $this->authorize('unarchive', $course);

        $course->unarchive();

        return back()->with('status', $course->name.' is back on the public site.');
    }
}
