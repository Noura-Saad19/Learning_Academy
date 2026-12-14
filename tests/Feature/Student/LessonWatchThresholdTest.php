<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * How much of a lesson's video has to be watched before it counts as finished.
 *
 * The button used to be the student's own word and nothing else. Now a lesson
 * with an uploaded video refuses it until the student has watched the share the
 * course asks for, and the refusal is on the server, so hiding the button is not
 * the rule. A lesson with nothing to measure keeps the button as it was, and so
 * does a player that has not reported a length yet: a rule that cannot be checked
 * must not lock a student out.
 */
class LessonWatchThresholdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    private function lessonOfKind(Student $student, string $kind, int $threshold = 80): Lesson
    {
        $course = Course::factory()->create([
            'name' => 'Laravel From Scratch',
            'completion_threshold' => $threshold,
        ]);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $lesson = Lesson::factory()->for($course)->create([
            'title' => 'A lesson',
            'position' => 1,
            'kind' => $kind,
            'body' => $kind === Lesson::KIND_TEXT ? 'Some words to read.' : null,
            'content_path' => $kind === Lesson::KIND_TEXT ? null : 'courses/'.$course->id.'/video.mp4',
            'content_name' => $kind === Lesson::KIND_TEXT ? null : 'lesson.mp4',
            'content_mime' => $kind === Lesson::KIND_TEXT ? null : 'video/mp4',
            'content_size' => $kind === Lesson::KIND_TEXT ? null : 2048,
        ]);

        if ($kind === Lesson::KIND_VIDEO) {
            Storage::fake('lessons');
        }

        return $lesson;
    }

    private function watch(Lesson $lesson, Student $student, int $watched, int $of): LessonProgress
    {
        return LessonProgress::updateOrCreate(
            ['student_id' => $student->id, 'lesson_id' => $lesson->id],
            [
                'first_opened_at' => now(),
                'last_opened_at' => now(),
                'furthest_seconds' => $watched,
                'duration_seconds' => $of,
            ]
        );
    }

    public function test_a_video_that_was_not_watched_far_enough_is_refused(): void
    {
        $student = $this->student();
        $lesson = $this->lessonOfKind($student, Lesson::KIND_VIDEO, 80);
        $this->watch($lesson, $student, 400, 1000);   // 40%

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.complete', $lesson->id))
            ->assertSessionHas('error', __('student.lessons.flash.watch_first', ['percent' => 80]));

        $this->assertFalse($this->isComplete($lesson, $student));
    }

    public function test_watching_exactly_the_threshold_is_enough(): void
    {
        $student = $this->student();
        $lesson = $this->lessonOfKind($student, Lesson::KIND_VIDEO, 80);
        $this->watch($lesson, $student, 800, 1000);   // exactly 80%

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.complete', $lesson->id))
            ->assertSessionHas('status');

        $this->assertTrue($this->isComplete($lesson, $student));
    }

    public function test_one_second_short_of_the_threshold_is_refused(): void
    {
        $student = $this->student();
        $lesson = $this->lessonOfKind($student, Lesson::KIND_VIDEO, 80);
        $this->watch($lesson, $student, 799, 1000);

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.complete', $lesson->id))
            ->assertSessionHas('error');

        $this->assertFalse($this->isComplete($lesson, $student));
    }

    public function test_a_threshold_of_zero_asks_for_no_watching(): void
    {
        $student = $this->student();
        $lesson = $this->lessonOfKind($student, Lesson::KIND_VIDEO, 0);
        $this->watch($lesson, $student, 1, 1000);

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.complete', $lesson->id))
            ->assertSessionHas('status');

        $this->assertTrue($this->isComplete($lesson, $student));
    }

    public function test_a_lesson_that_is_not_a_video_keeps_the_button_as_it_was(): void
    {
        $student = $this->student();
        $lesson = $this->lessonOfKind($student, Lesson::KIND_TEXT, 100);

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.complete', $lesson->id))
            ->assertSessionHas('status');

        $this->assertTrue($this->isComplete($lesson, $student));
    }

    public function test_a_player_that_reported_no_length_does_not_lock_the_student_out(): void
    {
        $student = $this->student();
        $lesson = $this->lessonOfKind($student, Lesson::KIND_VIDEO, 80);
        // opened, but the player never said how long the file is
        $this->watch($lesson, $student, 0, 0);

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.complete', $lesson->id))
            ->assertSessionHas('status');

        $this->assertTrue($this->isComplete($lesson, $student));
    }

    public function test_undo_still_works_after_a_refusal(): void
    {
        $student = $this->student();
        $lesson = $this->lessonOfKind($student, Lesson::KIND_VIDEO, 80);
        $this->watch($lesson, $student, 900, 1000);

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.complete', $lesson->id))
            ->assertSessionHas('status');
        $this->assertTrue($this->isComplete($lesson, $student));

        $this->actingAs($student, 'student')
            ->post(route('student.lessons.incomplete', $lesson->id))
            ->assertSessionHas('status');
        $this->assertFalse($this->isComplete($lesson, $student));
    }

    public function test_the_threshold_is_validated_on_the_course_form(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.courses.store'), $this->courseForm(101))
            ->assertSessionHasErrors('completion_threshold');

        $this->post(route('admin.courses.store'), $this->courseForm(-1))
            ->assertSessionHasErrors('completion_threshold');
    }

    public function test_the_course_form_stores_the_threshold(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.courses.store'), $this->courseForm(65))
            ->assertSessionHasNoErrors();

        $this->assertSame(65, (int) Course::where('name', 'A Course')->firstOrFail()->completion_threshold);
    }

    private function isComplete(Lesson $lesson, Student $student): bool
    {
        return LessonProgress::where('student_id', $student->id)
            ->where('lesson_id', $lesson->id)
            ->whereNotNull('completed_at')
            ->exists();
    }

    private function courseForm(int $threshold): array
    {
        return [
            'name' => 'A Course',
            'price' => 1500,
            'capacity' => 10,
            'completion_threshold' => $threshold,
            'small_desc' => 'A short description.',
            'desc' => 'A longer description of the course.',
            'category_id' => \App\Models\Category::create(['name' => 'Development'])->id,
            'trainer_id' => \App\Models\Trainer::factory()->create()->id,
            'language' => array_key_first(Course::LANGUAGES),
            'img' => \Illuminate\Http\UploadedFile::fake()->image('course.png', 640, 480),
        ];
    }
}
