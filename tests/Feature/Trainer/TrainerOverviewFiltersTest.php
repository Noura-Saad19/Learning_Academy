<?php

namespace Tests\Feature\Trainer;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The two lists on the trainer's overview, and the filters in front of them.
 *
 * Both are marked up so the page's own script can update them in place, and
 * both post to the same page, which is the only place the answer comes from.
 * The trainer's scope is the page's own scope: a course id that is not theirs
 * is not a filter the page will honour.
 */
class TrainerOverviewFiltersTest extends TestCase
{
    use RefreshDatabase;

    private function trainer(string $email = 'trainer@example.test'): Trainer
    {
        $trainer = Trainer::factory()->create(['name' => 'Demo Trainer', 'email' => $email]);
        $trainer->password = Hash::make('midnight-academy-472');
        $trainer->save();

        return $trainer;
    }

    /**
     * The workspace guard wants a real sign-in, not just a session: it checks
     * the password hash the session was opened with.
     */
    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => 'midnight-academy-472'])
            ->assertRedirect('/trainer');
    }

    public function test_both_lists_are_marked_for_in_place_filtering(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->create(['name' => 'Mine To Teach', 'trainer_id' => $trainer->id]);
        $student = Student::factory()->create(['name' => 'Waiting Student']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->signIn($trainer);
        $response = $this->get('/trainer');

        $response->assertOk();
        // one root per list, each with its own form, its own notice and its own
        // region to replace
        $this->assertSame(2, substr_count($response->getContent(), 'data-ajax-list'));
        $this->assertSame(2, substr_count($response->getContent(), 'data-list-form'));
        $this->assertSame(2, substr_count($response->getContent(), 'data-list-notice'));
        $this->assertSame(2, substr_count($response->getContent(), 'data-list-part="results"'));
    }

    public function test_the_course_filter_never_reaches_another_trainers_courses(): void
    {
        $mine = $this->trainer('mine@example.test');
        $theirs = $this->trainer('theirs@example.test');

        $myCourse = Course::factory()->create(['name' => 'My Own Course', 'trainer_id' => $mine->id]);
        $theirCourse = Course::factory()->create(['name' => 'Somebody Elses Course', 'trainer_id' => $theirs->id]);

        $theirStudent = Student::factory()->create(['name' => 'Their Student']);
        $theirStudent->courses()->attach($theirCourse->id, ['status' => 'pending']);

        $this->signIn($mine);
        $response = $this->get('/trainer?course=' . $theirCourse->id);

        $response->assertOk();
        // the id is not one of this trainer's courses, so it is not a filter the
        // page honours: the list stays whole and their course is not in it
        $response->assertDontSee('Somebody Elses Course');
        $response->assertDontSee('Their Student');
        $response->assertSee('My Own Course');
    }

    public function test_the_filter_still_works_without_any_script(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->create(['name' => 'Filtered Course', 'trainer_id' => $trainer->id]);
        $other = Course::factory()->create(['name' => 'Other Course', 'trainer_id' => $trainer->id]);

        $waiting = Student::factory()->create(['name' => 'Student On The Filtered Course']);
        $waiting->courses()->attach($course->id, ['status' => 'pending']);
        $elsewhere = Student::factory()->create(['name' => 'Student On The Other Course']);
        $elsewhere->courses()->attach($other->id, ['status' => 'pending']);

        $this->signIn($trainer);
        $response = $this->get('/trainer?course=' . $course->id);

        $response->assertOk();
        // the course filter narrows the requests queue, which is what it sits
        // in front of; both courses stay in the course list, which the search
        // box narrows instead
        $response->assertSee('Student On The Filtered Course');
        $response->assertDontSee('Student On The Other Course');
        $response->assertSee('Filtered Course');
        $response->assertSee('Other Course');
    }
}
