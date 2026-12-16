<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * What a student has done with a lesson, and who is allowed to say so.
 *
 * The one fact a certificate will rest on is `completed_at`, and the point of
 * these tests is that nothing but the student's own action writes it: not the
 * page they opened, not the position their player reported, not the trainer.
 */
class LessonProgressTest extends TestCase
{
    use RefreshDatabase;

    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        Storage::fake('lessons');
    }

    public function test_opening_a_lesson_does_not_finish_it(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'approve');
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->actingAs($student, 'student')->get('/student/lessons/'.$lesson->id)->assertOk();

        $row = LessonProgress::query()->where('lesson_id', $lesson->id)->firstOrFail();
        $this->assertNotNull($row->first_opened_at);
        $this->assertNull($row->completed_at, 'Reading a page is not evidence of having read the lesson.');

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee(__('student.lessons.progress_done', ['done' => 0]));
    }

    public function test_the_student_finishes_a_lesson_and_can_take_it_back(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'approve');
        $first = Lesson::factory()->for($course)->create(['position' => 1]);
        Lesson::factory()->for($course)->create(['position' => 2]);

        $this->actingAs($student, 'student')
            ->post('/student/lessons/'.$first->id.'/complete')
            ->assertRedirect('/student/lessons/'.$first->id)
            ->assertSessionHas('status', __('student.lessons.flash.completed'));

        $row = LessonProgress::query()->where('lesson_id', $first->id)->firstOrFail();
        $this->assertNotNull($row->completed_at);
        // The student who marked a lesson from a bookmark still has an open
        // recorded, so the course page can say when they were last here.
        $this->assertNotNull($row->first_opened_at);

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee(__('student.lessons.completed'))
            ->assertSee(__('student.lessons.progress_done', ['done' => 1]));

        // Pressing it twice says the same thing twice, and changes nothing.
        $firstCompleted = $row->completed_at;
        $this->actingAs($student, 'student')->post('/student/lessons/'.$first->id.'/complete')->assertRedirect();
        $this->assertEquals($firstCompleted, LessonProgress::query()->where('lesson_id', $first->id)->firstOrFail()->completed_at);

        $this->actingAs($student, 'student')
            ->post('/student/lessons/'.$first->id.'/incomplete')
            ->assertRedirect('/student/lessons/'.$first->id)
            ->assertSessionHas('status', __('student.lessons.flash.reopened'));

        $this->assertNull(LessonProgress::query()->where('lesson_id', $first->id)->firstOrFail()->completed_at);
        $this->assertSame(1, LessonProgress::query()->where('lesson_id', $first->id)->count());
    }

    public function test_the_course_is_finished_only_when_every_lesson_a_student_was_given_is_finished(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'approve');
        $first = Lesson::factory()->for($course)->create(['position' => 1]);
        $second = Lesson::factory()->for($course)->create(['position' => 2]);
        // A draft is the trainer's own desk: it is not part of what this student
        // was asked to read, so it cannot hold their certificate back.
        $draft = Lesson::factory()->for($course)->draft()->create(['position' => 3]);

        $this->actingAs($student, 'student')->post('/student/lessons/'.$first->id.'/complete');
        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertDontSee(__('student.lessons.finished_course'));

        $this->actingAs($student, 'student')->post('/student/lessons/'.$second->id.'/complete');

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee(__('student.lessons.finished_course'));

        $this->assertNull(LessonProgress::query()->where('lesson_id', $draft->id)->value('completed_at'));
    }

    public function test_the_course_page_points_at_the_next_lesson_that_is_not_finished(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'approve');
        $first = Lesson::factory()->for($course)->create(['title' => 'The first one', 'position' => 1]);
        Lesson::factory()->for($course)->create(['title' => 'The second one', 'position' => 2]);

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSeeInOrder([__('student.lessons.continue_label'), 'The first one']);

        $this->actingAs($student, 'student')->post('/student/lessons/'.$first->id.'/complete');

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSeeInOrder([__('student.lessons.continue_label'), 'The second one']);
    }

    public function test_the_player_position_keeps_the_deepest_point_and_ignores_a_length_of_zero(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'approve');

        $this->actingAs($student, 'student')
            ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => 120, 'duration' => 600])
            ->assertNoContent();

        $row = LessonProgress::query()->where('lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame(120, $row->furthest_seconds);
        $this->assertSame(600, $row->duration_seconds);
        $this->assertNull($row->completed_at, 'Watching a video is not the student saying they finished.');

        // Going back to re-watch the opening minute does not un-watch the rest.
        $this->actingAs($student, 'student')
            ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => 30, 'duration' => 600])
            ->assertNoContent();
        $this->assertSame(120, LessonProgress::query()->where('lesson_id', $lesson->id)->value('furthest_seconds'));

        // A player that has not read the file yet reports a length of zero.
        $this->actingAs($student, 'student')
            ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => 200, 'duration' => 0])
            ->assertNoContent();
        $row = LessonProgress::query()->where('lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame(200, $row->furthest_seconds);
        $this->assertSame(600, $row->duration_seconds, 'A length of zero is not a length.');

        // A position past the end of the file is the end of the file.
        $this->actingAs($student, 'student')
            ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => 900, 'duration' => 600])
            ->assertNoContent();
        $this->assertSame(600, LessonProgress::query()->where('lesson_id', $lesson->id)->value('furthest_seconds'));
    }

    public function test_the_player_position_is_only_reported_for_a_video(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'approve');
        $lesson = Lesson::factory()->for($course)->create(['kind' => Lesson::KIND_TEXT, 'position' => 1]);

        $this->actingAs($student, 'student')
            ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => 10, 'duration' => 60])
            ->assertStatus(422);
    }

    public function test_a_position_that_is_not_a_position_is_refused(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'approve');

        $this->actingAs($student, 'student')
            ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => -5, 'duration' => 60])
            ->assertStatus(422)
            ->assertJsonValidationErrors('seconds');

        $this->actingAs($student, 'student')
            ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => 'later'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['seconds', 'duration']);

        $this->assertSame(0, LessonProgress::query()->where('lesson_id', $lesson->id)->count());
    }

    public function test_only_a_student_who_may_open_the_lesson_may_finish_it_or_report_a_position(): void
    {
        $lesson = $this->videoLesson();

        // Waiting and refused are 403 with the sentence that says which; a
        // student who never asked is a 404, like the lesson pages.
        foreach ([['pending', 403], ['reject', 403], [null, 404]] as [$status, $expected]) {
            $student = $this->studentOn($lesson->course, $status);

            $this->actingAs($student, 'student')
                ->post('/student/lessons/'.$lesson->id.'/complete')
                ->assertStatus($expected);
            $this->actingAs($student, 'student')
                ->post('/student/lessons/'.$lesson->id.'/incomplete')
                ->assertStatus($expected);
            $this->actingAs($student, 'student')
                ->postJson('/student/lessons/'.$lesson->id.'/position', ['seconds' => 5, 'duration' => 60])
                ->assertStatus($expected);
        }

        $this->assertSame(0, LessonProgress::query()->where('lesson_id', $lesson->id)->count());
    }

    public function test_a_draft_lesson_cannot_be_finished_by_a_student_on_the_course(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'approve');
        $lesson = Lesson::factory()->for($course)->draft()->create(['position' => 1]);

        $this->actingAs($student, 'student')
            ->post('/student/lessons/'.$lesson->id.'/complete')
            ->assertStatus(403);

        $this->assertSame(0, LessonProgress::query()->where('lesson_id', $lesson->id)->count());
    }

    public function test_a_visitor_who_is_not_signed_in_cannot_finish_a_lesson(): void
    {
        $lesson = $this->videoLesson();

        $this->post('/student/lessons/'.$lesson->id.'/complete')->assertRedirect('/student/login');
        $this->assertSame(0, LessonProgress::query()->where('lesson_id', $lesson->id)->count());
    }

    public function test_a_lesson_that_is_deleted_takes_the_progress_with_it(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'approve');
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->actingAs($student, 'student')->post('/student/lessons/'.$lesson->id.'/complete');
        $this->assertSame(1, DB::table('lesson_progress')->where('lesson_id', $lesson->id)->count());

        $lesson->delete();

        $this->assertSame(0, DB::table('lesson_progress')->where('lesson_id', $lesson->id)->count());
    }

    private function videoLesson(): Lesson
    {
        $course = Course::factory()->create();
        $lesson = Lesson::factory()->for($course)->create([
            'title' => 'The first hour',
            'position' => 1,
            'kind' => Lesson::KIND_VIDEO,
            'body' => null,
            'content_path' => 'courses/'.$course->id.'/'.$course->id.'-video.mp4',
            'content_name' => 'lesson.mp4',
            'content_mime' => 'video/mp4',
            'content_size' => strlen(self::MP4.str_repeat('x', 32)),
        ]);

        Storage::disk('lessons')->put($lesson->content_path, self::MP4.str_repeat('x', 32));

        return $lesson;
    }

    /**
     * A student on a course in one enrolment state, or one who never asked when
     * the status is null.
     */
    private function studentOn(Course $course, ?string $status): Student
    {
        $student = Student::factory()->create([
            'email' => 'reader-'.$course->id.'-'.($status ?? 'none').'@example.test',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        if ($status !== null) {
            DB::table('course_student')->insert([
                'course_id' => $course->id,
                'student_id' => $student->id,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $student;
    }
}
