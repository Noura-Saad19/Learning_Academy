<?php

namespace Tests\Feature\Trainer;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The register: what a class has done with a course.
 *
 * There are no live sessions, so a trainer reads this page instead of taking
 * attendance. It has to say who opened a lesson, who finished it, how far into
 * the video each of them got, and who has stopped coming, and it has to say it
 * only to the trainer who teaches the course.
 */
class CourseProgressTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_the_course_page_points_at_the_progress_report(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee(route('trainer.courses.progress', $course), false);
    }

    public function test_a_trainer_sees_what_each_student_opened_and_finished(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $first = Lesson::factory()->for($course)->create(['title' => 'Getting started', 'position' => 1]);
        $second = Lesson::factory()->for($course)->create(['title' => 'Routing', 'position' => 2]);

        $busy = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $quiet = $this->enrol($course, 'Omar Adel', 'omar@example.test');

        $this->finished($busy, $first);
        $this->opened($busy, $second);

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/progress')
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertSee('Omar Adel')
            // The counts are per student and read against the whole course.
            ->assertSee(__('trainer.progress.opened_of', ['opened' => 2, 'total' => 2]))
            ->assertSee(__('trainer.progress.completed_of', ['completed' => 1]))
            ->assertSee(__('trainer.progress.opened_of', ['opened' => 0, 'total' => 2]))
            ->assertSee(__('trainer.progress.never_opened'))
            // And per lesson, so a lesson nobody opened is visible as such.
            ->assertSee(__('trainer.progress.lesson_opened', ['opened' => 1, 'total' => 2]))
            ->assertSee(__('trainer.progress.lesson_completed', ['completed' => 1]));
    }

    public function test_a_draft_lesson_is_not_part_of_what_the_class_is_counted_against(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        Lesson::factory()->for($course)->create(['position' => 1]);
        Lesson::factory()->for($course)->draft()->create(['position' => 2]);

        $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/progress')
            ->assertOk()
            ->assertSee(__('trainer.progress.opened_of', ['opened' => 0, 'total' => 1]))
            ->assertDontSee(__('trainer.progress.opened_of', ['opened' => 0, 'total' => 2]));
    }

    public function test_the_lesson_page_says_how_far_each_student_got(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create([
            'title' => 'The long one',
            'position' => 1,
            'kind' => Lesson::KIND_VIDEO,
            'body' => null,
        ]);

        $watcher = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->enrol($course, 'Omar Adel', 'omar@example.test');

        $this->opened($watcher, $lesson);
        DB::table('lesson_progress')
            ->where('student_id', $watcher->id)->where('lesson_id', $lesson->id)
            ->update(['furthest_seconds' => 120, 'duration_seconds' => 600]);

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/progress')
            ->assertOk()
            ->assertSee('The long one')
            ->assertSee('Amina Salah')
            ->assertSee(__('trainer.progress.watched_to', ['position' => '2:00', 'duration' => '10:00']))
            ->assertSee(__('trainer.progress.not_opened'))
            ->assertSee(__('trainer.progress.lesson_opened_pill', ['count' => 1]))
            ->assertSee(__('trainer.progress.lesson_completed_pill', ['count' => 0]));
    }

    public function test_a_student_who_watched_to_the_end_is_said_to_have_watched_to_the_end(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1, 'kind' => Lesson::KIND_VIDEO, 'body' => null]);

        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->opened($student, $lesson);
        DB::table('lesson_progress')
            ->where('student_id', $student->id)->where('lesson_id', $lesson->id)
            ->update(['furthest_seconds' => 594, 'duration_seconds' => 600]);

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/progress')
            ->assertOk()
            ->assertSee(__('trainer.progress.watched_end'));
    }

    public function test_a_student_who_started_and_stopped_is_marked_stalled(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $stopped = $this->enrol($course, 'Omar Adel', 'omar@example.test');
        $this->opened($stopped, $lesson);
        $this->lastSeen($stopped, $lesson, now()->subDays(10));

        $this->signIn($trainer);

        $response = $this->get('/trainer/courses/'.$course->id.'/progress');
        $response->assertOk()->assertSee(__('trainer.progress.stat_stalled'));
        // "Stalled" is also the name of the card above the list, so the row is
        // counted by the pill it carries rather than by the word.
        $this->assertSame(1, $this->stalledPills($response));

        // The lesson's own page says how long it has been.
        $this->get('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/progress')
            ->assertOk()
            ->assertSee(__('trainer.progress.stalled_note', [
                'days' => trans_choice('trainer.progress.days', 7, ['count' => 7]),
            ]));
    }

    public function test_a_student_who_came_back_recently_is_not_stalled(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->opened($student, $lesson);
        $this->lastSeen($student, $lesson, now()->subDays(2));

        $this->signIn($trainer);

        $response = $this->get('/trainer/courses/'.$course->id.'/progress');
        $response->assertOk()->assertSee(__('trainer.progress.state_started_pill'));
        $this->assertSame(0, $this->stalledPills($response));
    }

    public function test_a_student_who_never_opened_anything_is_not_called_stalled(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        Lesson::factory()->for($course)->create(['position' => 1]);

        $this->enrol($course, 'Omar Adel', 'omar@example.test');
        $this->signIn($trainer);

        // Somebody who never started needs a different word from somebody who
        // started and stopped, and the same follow-up is not right for both.
        $response = $this->get('/trainer/courses/'.$course->id.'/progress');
        $response->assertOk()->assertSee(__('trainer.progress.state_not_started_pill'));
        $this->assertSame(0, $this->stalledPills($response));
    }

    public function test_a_student_who_finished_the_course_is_not_stalled_however_long_ago_it_was(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->finished($student, $lesson);
        $this->lastSeen($student, $lesson, now()->subDays(30));

        $this->signIn($trainer);

        $response = $this->get('/trainer/courses/'.$course->id.'/progress');
        $response->assertOk()->assertSee(__('trainer.progress.state_done_pill'));
        $this->assertSame(0, $this->stalledPills($response));
    }

    public function test_the_stalled_filter_shows_only_the_students_who_stopped(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $stopped = $this->enrol($course, 'Omar Adel', 'omar@example.test');
        $this->opened($stopped, $lesson);
        $this->lastSeen($stopped, $lesson, now()->subDays(10));

        $this->enrol($course, 'Amina Salah', 'amina@example.test');

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/progress?state=stalled')
            ->assertOk()
            ->assertSee('Omar Adel')
            ->assertDontSee('Amina Salah');

        // A value the page does not offer is ignored rather than reaching the
        // query: everyone is shown again.
        $this->get('/trainer/courses/'.$course->id.'/progress?state=whatever')
            ->assertOk()
            ->assertSee('Omar Adel')
            ->assertSee('Amina Salah');
    }

    public function test_the_search_narrows_the_report_to_one_student(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        Lesson::factory()->for($course)->create(['position' => 1]);

        $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->enrol($course, 'Omar Adel', 'omar@example.test');

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/progress?q=Omar')
            ->assertOk()
            ->assertSee('Omar Adel')
            ->assertDontSee('Amina Salah');
    }

    public function test_a_student_taken_off_the_course_leaves_the_report(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->finished($student, $lesson);

        $this->signIn($trainer);
        $this->get('/trainer/courses/'.$course->id.'/progress')->assertOk()->assertSee('Amina Salah');

        DB::table('course_student')->where('course_id', $course->id)->where('student_id', $student->id)->delete();

        // The reading stays in the table — it is what happened — but the report
        // is about the class, and this student is not on the course any more.
        $this->get('/trainer/courses/'.$course->id.'/progress')
            ->assertOk()
            ->assertDontSee('Amina Salah');
        $this->assertSame(1, LessonProgress::query()->where('student_id', $student->id)->count());
    }

    public function test_another_trainers_course_is_not_found_on_either_page(): void
    {
        $trainer = $this->trainer();
        $someoneElse = Trainer::factory()->create();
        $course = Course::factory()->for($someoneElse)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/progress')->assertStatus(404);
        $this->get('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/progress')->assertStatus(404);
    }

    public function test_a_lesson_from_another_course_is_not_found_under_this_one(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $other = Course::factory()->for($trainer)->create();
        $elsewhere = Lesson::factory()->for($other)->create(['position' => 1]);

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/lessons/'.$elsewhere->id.'/progress')->assertStatus(404);
    }

    public function test_the_report_is_the_trainers_and_not_the_dashboards(): void
    {
        $course = Course::factory()->create();

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get('/dashboard/courses/'.$course->id.'/progress')
            ->assertStatus(404);
    }

    public function test_a_visitor_who_is_not_signed_in_is_sent_to_the_trainer_login(): void
    {
        $course = Course::factory()->create();

        $this->get('/trainer/courses/'.$course->id.'/progress')->assertRedirect('/trainer/login');
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }

    private function enrol(Course $course, string $name, string $email): Student
    {
        $student = Student::factory()->create([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
        ]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'approve',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $student;
    }

    /**
     * A student who opened a lesson, without saying they finished it.
     */
    private function opened(Student $student, Lesson $lesson): void
    {
        LessonProgress::create([
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'first_opened_at' => now(),
            'last_opened_at' => now(),
        ]);
    }

    private function finished(Student $student, Lesson $lesson): void
    {
        LessonProgress::create([
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'first_opened_at' => now(),
            'last_opened_at' => now(),
            'completed_at' => now(),
        ]);
    }

    /**
     * How many rows on the page carry the stalled pill.
     */
    private function stalledPills($response): int
    {
        return substr_count($response->getContent(), 'pill pill-pending');
    }

    private function lastSeen(Student $student, Lesson $lesson, Carbon $when): void
    {
        DB::table('lesson_progress')
            ->where('student_id', $student->id)
            ->where('lesson_id', $lesson->id)
            ->update(['last_opened_at' => $when]);
    }
}
