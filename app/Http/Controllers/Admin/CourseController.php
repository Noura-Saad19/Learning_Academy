<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use App\Support\LessonFiles;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\ListSort;
use App\Support\PhotoUpload;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Course::class);

        $search = ListSearch::term($request);

        // Category, language and whether the course is on the site. The
        // category answers are the ones the table holds, so an empty category
        // is not offered as a filter that would return nothing.
        $categories = Category::select('id', 'name', 'name_ar')->orderBy('name')->get()
            ->mapWithKeys(fn ($category) => [$category->id => $category->displayName()])->all();
        $category = ListFilters::value($request, 'category', array_keys($categories));
        $languages = Course::LANGUAGES;
        $language = ListFilters::value($request, 'language', array_keys($languages));
        // Three states, not two: a trainer's course that no admin has read yet
        // is neither on the site nor archived, and the list said "Active" for
        // it with a View button that opened a 404.
        $status = ListFilters::value($request, 'status', ['active', 'waiting', 'archived']);

        // Seats are the capacity the course stores; the places left on the row
        // are worked out from it, so capacity is the column with the order.
        $sortColumns = [
            'name' => ['courses.name_ar', 'courses.name'],
            'price' => 'courses.price',
            'language' => 'courses.language',
            'seats' => 'courses.capacity',
            'status' => 'courses.archived_at',
        ];

        $sort = ListSort::key($request, $sortColumns);
        $dir = ListSort::direction($request, $sort);

        $query = Course::select('id', 'name', 'name_ar', 'price', 'img', 'category_id', 'language', 'archived_at', 'approved_at', 'capacity')
            ->withCount(['students as approved_count' => fn ($students) => $students->where('course_student.status', 'approve')]);

        if ($sort !== '') {
            $query = ListSort::apply($query, $sortColumns, $sort, $dir);
            $query->orderBy('courses.id');
        } else {
            $query->orderByDesc('id');
        }
        $query = ListFilters::equals($query, 'category_id', $category);
        $query = ListFilters::equals($query, 'language', $language);

        if ($status === 'waiting') {
            $query->whereNull('archived_at')->whereNull('approved_at');
        } elseif ($status === 'active') {
            // On the site means approved as well as not archived: the badge in
            // the table says which of the three a course is in.
            $query->whereNull('archived_at')->whereNotNull('approved_at');
        } else {
            $query = ListFilters::archived($query, 'archived_at', $status);
        }

        $courses = ListSearch::apply($query, $search, ['name', 'name_ar'])->paginate(ListPage::SIZE)->withQueryString();

        // How full each course is, counted the same way the course page counts
        // it: one query per kind of holder for the whole page, not per row.
        $places = Course::placeCounts($courses->pluck('id')->all());

        $filters = [
            [
                'name' => 'category',
                'search' => route('admin.search.categories'),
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
                'options' => [
                    'active' => __('common.active'),
                    'waiting' => __('common.waiting_for_approval'),
                    'archived' => __('common.archived'),
                ],
            ],
        ];

        $sortColumnsForView = [
            'name' => __('admin.courses.name'),
            'price' => __('admin.courses.price'),
            'language' => __('common.language'),
            'seats' => __('admin.courses.places_left'),
            'status' => __('common.status_label'),
        ];

        return view('admin.courses.index', compact('courses', 'search', 'filters', 'places', 'sort', 'dir'))
            ->with('sortColumns', $sortColumnsForView);
    }

    public function create()
    {
        $this->authorize('create', Course::class);

        $data['cats']=Category::select('id','name')->get();
        $data['trainers']=Trainer::select('id','name')->get();
        $data['price_max']=Course::PRICE_MAX;
        $data['capacity_max']=Course::CAPACITY_MAX;
        $data['languages']=Course::LANGUAGES;
        return view('admin.courses.create')->with($data);
    }

    public function store(CourseRequest $request)
    {
        $this->authorize('create', Course::class);

        $data = $request->validated();

        // Stored as the number the column holds, not as the string that came
        // off the form. An empty capacity box means no limit.
        $data['price'] = (int) $data['price'];

        // A form that does not carry the field at all leaves the limit alone;
        // an empty box is a course with no limit.
        // The watch threshold is a percentage the form always posts.
        if (array_key_exists('completion_threshold', $data)) {
            $data['completion_threshold'] = (int) $data['completion_threshold'];
        }

        if (array_key_exists('capacity', $data)) {
            $data['capacity'] = $data['capacity'] === null ? null : (int) $data['capacity'];
        }

        // The academy is the one that approves a course, so a course it writes
        // itself is approved by the writing: without this the admin's own form
        // left the course waiting in the admin's own queue, off the site.
        $data['approved_at'] = now();

        $photo = null;

        if ($request->hasFile('img')) {
            $photo = PhotoUpload::store($request->file('img'), 'Courses', Course::IMAGE_STORED_EDGE);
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

        return redirect(route('admin.courses.index'))->with('status', __('admin.flash.courses.created'));
    }

    public function edit($id)
    {
        $data['cats']=Category::select('id','name')->get();
        $data['trainers']=Trainer::select('id','name')->get();
        $data['languages']=Course::LANGUAGES;
        $data['courses'] = Course::findOrFail($id);
        $this->authorize('update', $data['courses']);
        $data['price_max'] = Course::PRICE_MAX;
        $data['capacity_max'] = Course::CAPACITY_MAX;
        $data['enrolledCount'] = $data['courses']->approvedStudentCount();
        return view('admin.courses.edit')->with($data);

    }

    public function update(CourseRequest $request)
    {
        $data = $request->validated();

        // Stored as the number the column holds, not as the string that came
        // off the form. An empty capacity box means no limit.
        $data['price'] = (int) $data['price'];

        if (array_key_exists('completion_threshold', $data)) {
            $data['completion_threshold'] = (int) $data['completion_threshold'];
        }

        // A form that does not carry the field at all leaves the limit alone;
        // an empty box is a course with no limit.
        if (array_key_exists('capacity', $data)) {
            $data['capacity'] = $data['capacity'] === null ? null : (int) $data['capacity'];
        }

        $course = Course::findOrFail($request->id);
        $this->authorize('update', $course);

        $oldPhoto = $course->img;
        $newPhoto = null;
        $cleared = false;

        if ($request->hasFile('img')) {
            // A new photo wins over the remove box, for the same reason it does
            // on the trainer form.
            $newPhoto = PhotoUpload::store($request->file('img'), 'Courses', Course::IMAGE_STORED_EDGE);
            $data['img'] = $newPhoto;
        } elseif ($request->boolean('remove_img')) {
            $data['img'] = '';
            $cleared = true;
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
        if ($newPhoto !== null || $cleared) {
            PhotoUpload::delete($oldPhoto, 'Courses');
        }

        // Raising the capacity opens places, and each one is offered to the
        // front of the waiting list before the public can see it free. Lowering
        // it, or a save that did not touch it, leaves no free place and does
        // nothing.
        if ($course->wasChanged('capacity')) {
            app(\App\Services\WaitingList\WaitingList::class)->offerNextPlaces($course);
        }

        return redirect(route('admin.courses.index'))->with('status', __('admin.flash.courses.updated'));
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
            return back()->with('error', trans_choice('admin.flash.courses.delete_blocked', $students, [
                'name' => $course->name,
                'count' => $students,
            ]));
        }

        $course->delete();
        PhotoUpload::delete($course->img, 'Courses');

        // The lessons went with the course (the foreign key cascades), and their
        // files go with them: a directory nobody can reach is a course the
        // academy deleted still taking up the disk.
        LessonFiles::deleteCourse($course->id);

        return back()->with('status', __('admin.flash.courses.deleted'));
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

        // A course cannot be archived while somebody on it has not finished.
        // Archiving takes it off the catalogue, and a student still working
        // through it must not have it closed over their head: the certificate
        // waits for every lesson, so the course waits for every student. There
        // is no override; the way forward is to let them finish, or to remove
        // them from the course, which is the existing action and, for a student
        // who has paid, the refund rule applies.
        $unfinished = $this->unfinishedStudents($course);

        if ($unfinished->isNotEmpty()) {
            return back()
                ->with('error', __('admin.courses.archive_refused', [
                    'names' => $unfinished->pluck('name')->implode('، '),
                    'count' => $unfinished->count(),
                ]))
                ->with('unfinished_students', $unfinished->all());
        }

        $course->archive();

        return back()->with('status', __('admin.flash.courses.archived', ['name' => $course->name]));
    }

    /**
     * The students on this course who have not finished it, with a link to each
     * one's own page.
     *
     * Finished means what the certificate means: every visible lesson completed.
     * A course with no lessons has nobody who can be finished, and archiving it
     * is allowed - there is nothing to close.
     *
     * @return \Illuminate\Support\Collection<int, array{name: string, url: string}>
     */
    private function unfinishedStudents(Course $course): \Illuminate\Support\Collection
    {
        $lessons = $course->visibleLessons()->get();

        if ($lessons->isEmpty()) {
            return collect();
        }

        $students = $course->students()
            ->wherePivot('status', 'approve')
            ->get(['students.id', 'students.name']);

        if ($students->isEmpty()) {
            return collect();
        }

        return \App\Support\CourseProgress::forStudents($course, $students, $lessons)
            ->reject(fn ($row) => $row['complete'])
            ->map(fn ($row) => [
                'name' => $row['student']->name,
                'url' => route('admin.students.showCourses', $row['student']->id),
            ])
            ->values();
    }

    public function unarchive($id)
    {
        $course = Course::findOrFail($id);
        $this->authorize('unarchive', $course);

        $course->unarchive();

        return back()->with('status', __('admin.flash.courses.unarchived', ['name' => $course->name]));
    }
}
