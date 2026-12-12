<?php

namespace Tests\Feature\Trainer;

use App\Mail\EnrollmentDecision;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The tools a trainer needs once the queue is longer than one screen: a search
 * by student, answering a page of requests at once, one request on its own
 * page, and a marker on what arrived since they last looked.
 */
class TrainerQueueToolsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_the_queue_can_be_searched_by_student_name_and_by_email(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->enroll($course, 'Amina Salah', 'amina@example.test', now()->subDay());
        $this->enroll($course, 'Bassem Adel', 'bassem@example.test', now()->subDays(2));
        $this->enroll($course, 'Karim Fouad', 'karim@example.test', now()->subDays(3));
        $this->signIn($trainer);

        $this->get('/trainer?student=Amina')
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertDontSee('Bassem Adel')
            ->assertDontSee('Karim Fouad');

        $this->get('/trainer?student=bassem@')
            ->assertOk()
            ->assertSee('Bassem Adel')
            ->assertDontSee('Amina Salah');
    }

    public function test_the_student_search_and_the_course_filter_work_together_and_are_kept_when_paging(): void
    {
        $trainer = $this->trainer();
        $laravel = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $php = Course::factory()->for($trainer)->create(['name' => 'Advanced PHP']);
        $this->enroll($laravel, 'Amina Salah', 'amina@example.test', now()->subDay());
        $this->enroll($php, 'Amina Salah', 'amina@example.test', now()->subDay());
        $this->enroll($php, 'Bassem Adel', 'bassem@example.test', now()->subDay());
        $this->signIn($trainer);

        $page = $this->get('/trainer?student=Amina&course='.$laravel->id)->assertOk();

        $page->assertViewHas('requests', fn ($requests) => $requests->total() === 1)
            ->assertViewHas('requests', fn ($requests) => $requests->first()->course_name === 'Laravel Basics');

        // A search that matches nothing on the page still shows the way back.
        $this->get('/trainer?student=Nobody&course='.$laravel->id)->assertOk()->assertSee('Nothing matches these filters.');
    }

    public function test_the_page_number_and_the_search_survive_the_pager_links(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        for ($i = 1; $i <= 25; $i++) {
            $this->enroll($course, 'Waiting '.$i, 'w'.$i.'@example.test', now()->subMinutes($i));
        }
        $this->signIn($trainer);

        $html = $this->get('/trainer?student=Waiting&request_page=1')->assertOk()->getContent();

        $this->assertStringContainsString('student=Waiting', $html);
        $this->assertStringContainsString('request_page=2', $html);
    }

    public function test_bulk_approve_answers_every_selected_request_and_says_how_many(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $ids = [];
        foreach (['Amina', 'Bassem', 'Karim'] as $at => $name) {
            $ids[] = $this->enroll($course, $name, strtolower($name).'@example.test', now()->subMinutes($at))->enrollmentId;
        }
        $this->signIn($trainer);

        $this->post('/trainer/requests/decide', [
            'decision' => 'approve',
            'selected' => $ids,
            'request_page' => 1,
        ])->assertRedirect('/trainer#requests')
            ->assertSessionHas('status', '3 approved and emailed.');

        $this->assertSame(3, DB::table('course_student')->where('status', 'approve')->count());
        Mail::assertSent(EnrollmentDecision::class, 3);
    }

    public function test_bulk_reject_works_and_counts_the_requests_that_were_already_answered(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $waiting = $this->enroll($course, 'Still waiting', 'waiting@example.test', now());
        $answered = $this->enroll($course, 'Answered', 'answered@example.test', now());
        DB::table('course_student')->where('id', $answered->enrollmentId)->update(['status' => 'approve']);
        $this->signIn($trainer);

        $this->post('/trainer/requests/decide', [
            'decision' => 'reject',
            'selected' => [$waiting->enrollmentId, $answered->enrollmentId],
        ])->assertSessionHas('status', '1 rejected and emailed. 1 already answered.');

        $this->assertDatabaseHas('course_student', ['id' => $waiting->enrollmentId, 'status' => 'reject']);
        $this->assertDatabaseHas('course_student', ['id' => $answered->enrollmentId, 'status' => 'approve']);
        Mail::assertSent(EnrollmentDecision::class, 1);
    }

    public function test_a_bulk_action_cannot_reach_another_trainers_request(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $mine = Course::factory()->for($trainer)->create();
        $theirs = Course::factory()->create();
        $own = $this->enroll($mine, 'Mine', 'mine@example.test', now());
        $foreign = $this->enroll($theirs, 'Theirs', 'theirs@example.test', now());
        $this->signIn($trainer);

        $this->post('/trainer/requests/decide', [
            'decision' => 'approve',
            'selected' => [$own->enrollmentId, $foreign->enrollmentId],
        ])->assertSessionHas('status', '1 approved and emailed. 1 no longer in your queue.');

        $this->assertDatabaseHas('course_student', ['id' => $own->enrollmentId, 'status' => 'approve']);
        $this->assertDatabaseHas('course_student', ['id' => $foreign->enrollmentId, 'status' => 'pending']);
    }

    public function test_select_all_answers_the_page_the_trainer_is_looking_at(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        for ($i = 1; $i <= 15; $i++) {
            $this->enroll($course, 'Waiting '.$i, 'w'.$i.'@example.test', now()->subMinutes($i));
        }
        $this->signIn($trainer);

        // Fifteen waiting requests, ten on the first page and five on the second.
        $this->post('/trainer/requests/decide', [
            'decision' => 'approve',
            'select_all' => '1',
            'request_page' => 2,
        ])->assertSessionHas('status', '5 approved and emailed.');

        $this->assertSame(5, DB::table('course_student')->where('status', 'approve')->count());
        $this->assertSame(10, DB::table('course_student')->where('status', 'pending')->count());
    }

    public function test_select_all_respects_the_course_filter(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $laravel = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $php = Course::factory()->for($trainer)->create(['name' => 'Advanced PHP']);
        for ($i = 1; $i <= 3; $i++) {
            $this->enroll($laravel, 'Laravel '.$i, 'l'.$i.'@example.test', now()->subMinutes($i));
            $this->enroll($php, 'PHP '.$i, 'p'.$i.'@example.test', now()->subMinutes($i));
        }
        $this->signIn($trainer);

        $this->post('/trainer/requests/decide', [
            'decision' => 'reject',
            'select_all' => '1',
            'course' => (string) $laravel->id,
        ])->assertSessionHas('status', '3 rejected and emailed.');

        $this->assertSame(3, DB::table('course_student')->where('status', 'reject')->count());
        $this->assertSame(3, DB::table('course_student')->where('course_id', $php->id)->where('status', 'pending')->count());
    }

    public function test_a_bulk_action_with_nothing_selected_says_so(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $this->signIn($trainer);

        $this->post('/trainer/requests/decide', ['decision' => 'approve'])
            ->assertRedirect('/trainer#requests')
            ->assertSessionHasErrors(['selected' => 'Select at least one request first.']);
        Mail::assertNothingSent();
    }

    public function test_one_request_has_its_own_page_with_the_student_email_and_the_time(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $row = $this->enroll($course, 'Amina Salah', 'amina@example.test', now()->subDays(2));
        $this->signIn($trainer);

        $this->get('/trainer/requests/'.$row->enrollmentId.'?request_page=3&student=Amina')
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertSee('amina@example.test')
            ->assertSee('Laravel Basics')
            ->assertSee('Waiting for review')
            ->assertViewHas('back', ['request_page' => 3, 'student' => 'Amina']);
    }

    public function test_a_request_belonging_to_another_trainer_has_no_page(): void
    {
        $trainer = $this->trainer();
        $foreign = Course::factory()->create();
        $row = $this->enroll($foreign, 'Their student', 'theirs@example.test', now());
        $this->signIn($trainer);

        $this->get('/trainer/requests/'.$row->enrollmentId)->assertNotFound();
        $this->get('/trainer/requests/999999')->assertNotFound();
    }

    public function test_answering_from_the_request_page_returns_to_the_queue_page_it_came_from(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $row = $this->enroll($course, 'Amina Salah', 'amina@example.test', now());
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/requests/'.$row->student_id, [
            'decision' => 'approve',
            'request_page' => 3,
            'student' => 'Amina',
        ])->assertRedirect('/trainer?request_page=3&student=Amina#requests');
    }

    public function test_requests_that_arrived_since_the_last_visit_are_marked_new(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enroll($course, 'Arrived today', 'today@example.test', now());
        $this->enroll($course, 'Seen already', 'seen@example.test', now()->subDays(3));
        $trainer->forceFill(['requests_seen_at' => now()->subDay()])->save();
        $this->signIn($trainer);

        $this->get('/trainer')
            ->assertOk()
            ->assertSee('1 new since your last visit')
            ->assertViewHas('newSince', 1);

        // Opening the queue moves the mark, so the next visit has nothing new.
        $this->assertTrue($trainer->fresh()->requests_seen_at->greaterThan(now()->subMinute()));
        $this->get('/trainer')->assertOk()->assertViewHas('newSince', 0)->assertDontSee('1 new since your last visit');
    }

    public function test_a_first_visit_marks_the_baseline_and_marks_nothing(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enroll($course, 'Waiting', 'waiting@example.test', now());
        $this->assertNull($trainer->requests_seen_at);
        $this->signIn($trainer);

        $this->get('/trainer')->assertOk()->assertViewHas('newSince', 0)->assertDontSee('>New<', false);
        $this->assertNotNull($trainer->fresh()->requests_seen_at);
    }

    public function test_the_row_shows_the_student_email_and_the_time_of_the_request(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enroll($course, 'Amina Salah', 'amina@example.test', Carbon::parse('2026-12-08 14:20:00'));
        $this->signIn($trainer);

        $this->get('/trainer')
            ->assertOk()
            ->assertSee('amina@example.test')
            ->assertSee('8 Dec 2026, 14:20');
    }

    /**
     * @return object{enrollmentId: int, student_id: int}
     */
    private function enroll(Course $course, string $name, string $email, Carbon $at)
    {
        $student = Student::factory()->create(['name' => $name, 'email' => $email]);
        $id = DB::table('course_student')->insertGetId([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'pending',
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        return (object) ['enrollmentId' => $id, 'student_id' => $student->id];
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
