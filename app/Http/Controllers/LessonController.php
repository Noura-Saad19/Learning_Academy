<?php

namespace App\Http\Controllers;

use App\Http\Requests\LessonRequest;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\LessonWriter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Writing a course's lessons: the list, the form, the order, publishing and
 * deleting.
 *
 * The trainer workspace and the dashboard ask for the same eight things about
 * the same rows, so there is one controller and one answer to "may you write
 * this course's lessons" (App\Policies\LessonPolicy, which knows both roles).
 * What differs between the two areas is the frame around the page, and that is
 * the one thing this class asks the request: which area it arrived from.
 *
 * A trainer who names a course that is not theirs gets a 404 from here, not a
 * 403, and so does a trainer who names a lesson that belongs to another course:
 * the trainer workspace already answers that way, and confirming that a course
 * exists is itself something only its owner should learn.
 */
class LessonController extends Controller
{
    public function __construct(private LessonWriter $writer)
    {
    }

    public function index(Request $request, int $course)
    {
        $ownCourse = $this->course($course);
        $lessons = $ownCourse->lessons()->ordered()->get();

        return view($this->area($request).'.lessons.index', [
            'course' => $ownCourse,
            'lessons' => $lessons,
            // What a student on this course sees, which is the number the page
            // puts beside the course name: drafts are the trainer's own desk.
            'onCourseCount' => $lessons->filter->isVisibleToStudents()->count(),
        ]);
    }

    public function create(Request $request, int $course)
    {
        $ownCourse = $this->course($course);

        return view($this->area($request).'.lessons.form', [
            'course' => $ownCourse,
            'lesson' => null,
            'kinds' => Lesson::KINDS,
            'visibilities' => Lesson::VISIBILITIES,
        ]);
    }

    public function store(LessonRequest $request, int $course)
    {
        $ownCourse = $this->course($course);
        $lesson = $this->writer->create($ownCourse, $request->validated(), $this->upload($request));

        // The sentence names the visibility that was actually saved: a lesson
        // created published is not a draft, and telling the trainer it is would
        // send them looking for a publish button they already pressed.
        return redirect()->route($this->area($request).'.lessons.index', $ownCourse->id)
            ->with('status', __('trainer.lessons.flash.created_'.$lesson->visibility, [
                'title' => $lesson->title,
            ]));
    }

    public function edit(Request $request, int $course, int $lesson)
    {
        $ownCourse = $this->course($course);

        return view($this->area($request).'.lessons.form', [
            'course' => $ownCourse,
            'lesson' => $this->lesson($ownCourse, $lesson),
            'kinds' => Lesson::KINDS,
            'visibilities' => Lesson::VISIBILITIES,
        ]);
    }

    public function update(LessonRequest $request, int $course, int $lesson)
    {
        $ownCourse = $this->course($course);
        $model = $this->lesson($ownCourse, $lesson);
        $this->writer->update($model, $request->validated(), $this->upload($request));

        return redirect()->route($this->area($request).'.lessons.index', $ownCourse->id)
            ->with('status', __('trainer.lessons.flash.updated'));
    }

    public function delete(Request $request, int $course, int $lesson)
    {
        $ownCourse = $this->course($course);
        $model = $this->lesson($ownCourse, $lesson);
        $this->writer->delete($model);

        return redirect()->route($this->area($request).'.lessons.index', $ownCourse->id)
            ->with('status', __('trainer.lessons.flash.deleted', ['title' => $model->title]));
    }

    public function move(Request $request, int $course, int $lesson)
    {
        $ownCourse = $this->course($course);
        $model = $this->lesson($ownCourse, $lesson);

        $data = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $moved = $this->writer->move($model, $data['direction']);

        return redirect()->route($this->area($request).'.lessons.index', $ownCourse->id)
            ->with('status', $moved ? __('trainer.lessons.flash.moved') : __('trainer.lessons.flash.cannot_move'));
    }

    /**
     * Put a lesson on the course, or take it back off it.
     *
     * Publishing is its own action rather than a field on the form, because it
     * is the one thing a trainer does often and alone: a lesson is written over
     * an evening and published the moment it is ready, without reopening the
     * form and re-reading everything else.
     */
    public function publish(Request $request, int $course, int $lesson)
    {
        return $this->setVisibility($request, $course, $lesson, Lesson::VISIBILITY_PUBLISHED);
    }

    public function unpublish(Request $request, int $course, int $lesson)
    {
        return $this->setVisibility($request, $course, $lesson, Lesson::VISIBILITY_DRAFT);
    }

    private function setVisibility(Request $request, int $course, int $lesson, string $visibility)
    {
        $ownCourse = $this->course($course);
        $model = $this->lesson($ownCourse, $lesson);
        $this->writer->setVisibility($model, $visibility);

        return redirect()->route($this->area($request).'.lessons.index', $ownCourse->id)
            ->with('status', $visibility === Lesson::VISIBILITY_PUBLISHED
                ? __('trainer.lessons.flash.published', ['title' => $model->title])
                : __('trainer.lessons.flash.unpublished', ['title' => $model->title]));
    }

    /**
     * The course in the address, if this user may write its lessons.
     */
    private function course(int $course): Course
    {
        $ownCourse = Course::findOrFail($course);

        abort_unless(Gate::allows('view', $ownCourse), 404);

        return $ownCourse;
    }

    /**
     * The lesson in the address, if it belongs to this course and this user may
     * write it.
     */
    private function lesson(Course $course, int $lesson): Lesson
    {
        $model = Lesson::query()->where('course_id', $course->id)->findOrFail($lesson);

        abort_unless(Gate::allows('manage', $model), 404);

        return $model;
    }

    /**
     * The file that came with the request, for the kind that takes one.
     */
    private function upload(Request $request): ?UploadedFile
    {
        $file = $request->input('kind') === Lesson::KIND_VIDEO
            ? $request->file('video')
            : ($request->input('kind') === Lesson::KIND_FILE ? $request->file('file') : null);

        return $file instanceof UploadedFile ? $file : null;
    }

    /**
     * Which area asked. Both areas name their routes "lessons.*" under their own
     * prefix, and the redirect goes back to the list the request came from.
     */
    private function area(Request $request): string
    {
        return $request->routeIs('admin.*') ? 'admin' : 'trainer';
    }
}
