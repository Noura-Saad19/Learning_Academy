<?php

namespace Tests\Feature\Trainer;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Who may write a course's lessons, and what writing one does.
 *
 * The ownership rule is proved route by route rather than asserted: every
 * address that names a course or a lesson is asked with another trainer's ids,
 * and each one has to answer "not found" and change nothing.
 */
class LessonManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_a_trainer_writes_a_lesson_and_sees_it_on_their_own_list(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/lessons')
            ->assertOk()
            ->assertSee('No lessons yet');

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'Your first route',
            'description' => 'A request comes in, a controller answers.',
            'kind' => Lesson::KIND_TEXT,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'body' => 'A route is a promise the application makes to a browser.',
        ])->assertRedirect('/trainer/courses/'.$course->id.'/lessons');

        $lesson = Lesson::sole();
        $this->assertSame($course->id, $lesson->course_id);
        $this->assertSame(1, $lesson->position);
        $this->assertSame(Lesson::VISIBILITY_DRAFT, $lesson->visibility);

        $this->get('/trainer/courses/'.$course->id.'/lessons')
            ->assertOk()
            ->assertSee('Your first route')
            ->assertSee('Notes')
            ->assertSee('Draft');

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id, [
            'title' => 'Your first route, revised',
            'kind' => Lesson::KIND_TEXT,
            'visibility' => Lesson::VISIBILITY_PUBLISHED,
            'body' => 'Edited.',
        ])->assertRedirect('/trainer/courses/'.$course->id.'/lessons');

        $lesson->refresh();
        $this->assertSame('Your first route, revised', $lesson->title);
        $this->assertSame(Lesson::VISIBILITY_PUBLISHED, $lesson->visibility);
        $this->assertNull($lesson->description);
    }

    /**
     * Every route that names this course or one of its lessons, asked by the
     * trainer who does not own it. A page that hides a link is not the answer
     * to a typed address; these are the answers.
     */
    public function test_another_trainers_course_and_lessons_answer_not_found_on_every_route(): void
    {
        $owner = $this->trainer();
        $stranger = $this->trainer();
        $course = Course::factory()->for($owner)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);
        $before = $lesson->title;
        $this->signIn($stranger);

        $this->get('/trainer/courses/'.$course->id.'/lessons')->assertNotFound();
        $this->get('/trainer/courses/'.$course->id.'/lessons/create')->assertNotFound();
        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'Not mine',
            'kind' => Lesson::KIND_TEXT,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'body' => 'Nothing should be written.',
        ])->assertNotFound();
        $this->get('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/edit')->assertNotFound();
        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id, [
            'title' => 'Hijacked',
            'kind' => Lesson::KIND_TEXT,
            'visibility' => Lesson::VISIBILITY_PUBLISHED,
            'body' => 'Nothing should be written.',
        ])->assertNotFound();
        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/move', ['direction' => 'up'])->assertNotFound();
        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/publish')->assertNotFound();
        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/unpublish')->assertNotFound();
        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/delete')->assertNotFound();
        $this->get('/trainer/lessons/'.$lesson->id.'/content')->assertNotFound();

        $this->assertDatabaseCount('lessons', 1);
        $lesson->refresh();
        $this->assertSame($before, $lesson->title);
        $this->assertSame(Lesson::VISIBILITY_PUBLISHED, $lesson->visibility);
        $this->assertSame(1, $lesson->position);
    }

    /**
     * A lesson that belongs to one of the trainer's own courses, named under
     * another of their own courses: the address has to be refused too, or the
     * course in the URL would mean nothing.
     */
    public function test_a_lesson_named_under_the_wrong_course_is_not_found(): void
    {
        $trainer = $this->trainer();
        $first = Course::factory()->for($trainer)->create();
        $second = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($first)->create(['position' => 1]);
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$second->id.'/lessons/'.$lesson->id.'/edit')->assertNotFound();
        $this->post('/trainer/courses/'.$second->id.'/lessons/'.$lesson->id.'/delete')->assertNotFound();
        $this->assertDatabaseCount('lessons', 1);
    }

    public function test_the_admin_writes_lessons_on_any_course(): void
    {
        $this->seedSiteWideContent();
        $course = Course::factory()->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1, 'title' => 'Already here']);
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get('/dashboard/courses/'.$course->id.'/lessons')
            ->assertOk()
            ->assertSee('Already here');

        $this->post('/dashboard/courses/'.$course->id.'/lessons', [
            'title' => 'Added by the academy',
            'kind' => Lesson::KIND_TEXT,
            'visibility' => Lesson::VISIBILITY_PUBLISHED,
            'body' => 'The academy can write on any course.',
        ])->assertRedirect('/dashboard/courses/'.$course->id.'/lessons');

        $this->assertDatabaseHas('lessons', ['course_id' => $course->id, 'title' => 'Added by the academy', 'position' => 2]);

        $this->post('/dashboard/courses/'.$course->id.'/lessons/'.$lesson->id.'/delete')
            ->assertRedirect('/dashboard/courses/'.$course->id.'/lessons');
        $this->assertDatabaseMissing('lessons', ['id' => $lesson->id]);
    }

    public function test_a_trainer_and_a_guest_are_kept_out_of_the_dashboard_lesson_pages(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();

        $this->get('/dashboard/courses/'.$course->id.'/lessons')->assertRedirect('/dashboard/login');

        $this->signIn($trainer);
        $this->get('/dashboard/courses/'.$course->id.'/lessons')->assertRedirect('/dashboard/login');
    }

    public function test_lessons_are_ordered_and_move_one_place_at_a_time(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $first = Lesson::factory()->for($course)->create(['title' => 'One', 'position' => 1]);
        $second = Lesson::factory()->for($course)->create(['title' => 'Two', 'position' => 2]);
        $third = Lesson::factory()->for($course)->create(['title' => 'Three', 'position' => 3]);
        $this->signIn($trainer);

        // Down moves one place, and the neighbour takes the place it left.
        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$first->id.'/move', ['direction' => 'down'])
            ->assertRedirect('/trainer/courses/'.$course->id.'/lessons');
        $this->assertSame(2, $first->fresh()->position);
        $this->assertSame(1, $second->fresh()->position);

        // Up at the top of the list changes nothing and says so.
        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$second->id.'/move', ['direction' => 'up'])
            ->assertRedirect('/trainer/courses/'.$course->id.'/lessons')
            ->assertSessionHas('status', __('trainer.lessons.flash.cannot_move'));
        $this->assertSame(1, $second->fresh()->position);

        // The list reads in the order the trainer arranged.
        $this->get('/trainer/courses/'.$course->id.'/lessons')
            ->assertOk()
            ->assertSeeInOrder(['Two', 'One', 'Three']);

        $this->assertSame([1, 2, 3], Lesson::orderBy('position')->pluck('position')->all());
        $this->assertSame($third->id, Lesson::orderByDesc('position')->first()->id);
    }

    public function test_deleting_a_lesson_closes_the_hole_it_leaves_in_the_order(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $first = Lesson::factory()->for($course)->create(['title' => 'One', 'position' => 1]);
        $second = Lesson::factory()->for($course)->create(['title' => 'Two', 'position' => 2]);
        $third = Lesson::factory()->for($course)->create(['title' => 'Three', 'position' => 3]);
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$second->id.'/delete')
            ->assertRedirect('/trainer/courses/'.$course->id.'/lessons')
            ->assertSessionHas('status', __('trainer.lessons.flash.deleted', ['title' => 'Two']));

        $this->assertSame(1, $first->fresh()->position);
        $this->assertSame(2, $third->fresh()->position);
    }

    public function test_publishing_puts_a_lesson_on_the_course_and_taking_it_back_hides_it(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1, 'visibility' => Lesson::VISIBILITY_DRAFT]);
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/publish')->assertRedirect();
        $this->assertSame(Lesson::VISIBILITY_PUBLISHED, $lesson->fresh()->visibility);

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/unpublish')->assertRedirect();
        $this->assertSame(Lesson::VISIBILITY_DRAFT, $lesson->fresh()->visibility);
    }

    public function test_a_new_lesson_goes_after_the_ones_already_on_the_course(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        Lesson::factory()->for($course)->create(['position' => 1]);
        Lesson::factory()->for($course)->create(['position' => 2]);
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'The third one',
            'kind' => Lesson::KIND_TEXT,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'body' => 'Written last, read last.',
        ])->assertRedirect();

        $this->assertSame(3, Lesson::where('title', 'The third one')->value('position'));
    }

    public function test_a_trainer_reads_their_own_lesson_file_and_a_stranger_does_not(): void
    {
        $owner = $this->trainer();
        $stranger = $this->trainer();
        $course = Course::factory()->for($owner)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);

        \Illuminate\Support\Facades\Storage::fake('lessons');
        $lesson->forceFill([
            'kind' => Lesson::KIND_VIDEO,
            'body' => null,
            'content_path' => 'courses/'.$course->id.'/'.$lesson->id.'-clip.mp4',
            'content_name' => 'clip.mp4',
            'content_mime' => 'video/mp4',
            'content_size' => 4,
        ])->save();
        \Illuminate\Support\Facades\Storage::disk('lessons')->put($lesson->content_path, 'abcd');

        $this->signIn($owner);
        $this->get('/trainer/lessons/'.$lesson->id.'/content')
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4');

        $this->post('/trainer/logout');
        $this->signIn($stranger);
        $this->get('/trainer/lessons/'.$lesson->id.'/content')->assertNotFound();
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
}
