<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The door on a lesson, and on its bytes.
 *
 * Four students are put in front of the same lesson: one whose place is
 * approved, one whose request is still waiting, one who was refused, and one who
 * never asked. Only the first one gets the page, and only the first one gets the
 * file; the other three are refused by both, which is the point of asking the
 * same question in one place.
 */
class LessonAccessTest extends TestCase
{
    use RefreshDatabase;

    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        Storage::fake('lessons');
    }

    public function test_an_approved_student_reads_the_lesson_and_streams_its_file(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'approve');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertOk()
            ->assertSee('The first hour')
            ->assertSee('/student/lessons/'.$lesson->id.'/content');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id.'/content')
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4')
            // The type is the one the server read, and nothing in front of the
            // response may keep a copy of paid content.
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_a_range_request_gets_the_bytes_it_asked_for(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'approve');

        $response = $this->actingAs($student, 'student')
            ->withHeaders(['Range' => 'bytes=0-3'])
            ->get('/student/lessons/'.$lesson->id.'/content');

        // Scrubbing a video is a range request, and a player that cannot make
        // one can only start from the beginning.
        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 0-3/'.strlen(self::MP4.str_repeat('x', 32)));
        $response->assertHeader('Content-Length', '4');
    }

    public function test_a_student_whose_request_is_waiting_is_told_so_and_given_nothing(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'pending');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertForbidden()
            ->assertSee(__('student.lessons.refused.pending'));

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id.'/content')
            ->assertForbidden();

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$lesson->course_id)
            ->assertForbidden();
    }

    public function test_a_student_who_was_refused_or_never_asked_is_given_nothing(): void
    {
        $lesson = $this->videoLesson();
        $refused = $this->studentOn($lesson->course, 'reject');
        $stranger = Student::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($refused, 'student')->get('/student/lessons/'.$lesson->id)->assertForbidden();
        $this->actingAs($refused, 'student')->get('/student/lessons/'.$lesson->id.'/content')->assertForbidden();

        // A student who never asked gets a 404: there is nothing of theirs here,
        // and the site does not confirm what exists for somebody it has no
        // relationship with. A refusal is a 403, because it is an answer.
        $this->actingAs($stranger, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertNotFound();
        $this->actingAs($stranger, 'student')->get('/student/lessons/'.$lesson->id.'/content')->assertNotFound();
    }

    public function test_a_student_taken_off_the_course_loses_the_lessons_again(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'approve');

        $this->actingAs($student, 'student')->get('/student/lessons/'.$lesson->id)->assertOk();

        DB::table('course_student')->where('course_id', $lesson->course_id)->where('student_id', $student->id)->delete();

        // Off the course means no row at all, which is the 404 a stranger gets.
        $this->actingAs($student, 'student')->get('/student/lessons/'.$lesson->id)->assertNotFound();
        $this->actingAs($student, 'student')->get('/student/lessons/'.$lesson->id.'/content')->assertNotFound();
    }

    public function test_a_draft_lesson_is_closed_even_to_an_approved_student(): void
    {
        $lesson = $this->videoLesson(['visibility' => Lesson::VISIBILITY_DRAFT]);
        $student = $this->studentOn($lesson->course, 'approve');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertForbidden()
            ->assertSee(__('student.lessons.refused.draft'));

        $this->actingAs($student, 'student')->get('/student/lessons/'.$lesson->id.'/content')->assertForbidden();
    }

    public function test_a_visitor_with_the_address_is_sent_to_sign_in(): void
    {
        $lesson = $this->videoLesson();

        $this->get('/student/lessons/'.$lesson->id)->assertRedirect('/student/login');
        $this->get('/student/lessons/'.$lesson->id.'/content')->assertRedirect('/student/login');
        $this->get('/student/courses/'.$lesson->course_id)->assertRedirect('/student/login');
    }

    public function test_a_lesson_whose_file_is_gone_answers_not_found_rather_than_failing(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'approve');

        Storage::disk('lessons')->delete($lesson->content_path);

        $this->actingAs($student, 'student')->get('/student/lessons/'.$lesson->id.'/content')->assertNotFound();
    }

    /**
     * A course with one video lesson on the private disk.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function videoLesson(array $attributes = []): Lesson
    {
        $course = Course::factory()->create();
        $lesson = Lesson::factory()->for($course)->create($attributes + [
            'position' => 1,
            'title' => 'The first hour',
            'kind' => Lesson::KIND_VIDEO,
            'body' => null,
            'visibility' => Lesson::VISIBILITY_PUBLISHED,
        ]);

        $path = 'courses/'.$course->id.'/'.$lesson->id.'-clip.mp4';
        Storage::disk('lessons')->put($path, self::MP4.str_repeat('x', 32));

        $lesson->forceFill([
            'content_path' => $path,
            'content_name' => 'clip.mp4',
            'content_mime' => 'video/mp4',
            'content_size' => strlen(self::MP4.str_repeat('x', 32)),
        ])->save();

        return $lesson->fresh();
    }

    private function studentOn(Course $course, string $status): Student
    {
        $student = Student::factory()->create([
            'email' => $status.'-'.$course->id.'@example.test',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $student;
    }
}
