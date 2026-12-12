<?php

namespace Tests\Feature\Trainer;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The roster a trainer reaches from a course in "My courses".
 *
 * It used to be a list of names: no email, no date, and no sign that the same
 * course had requests waiting. These pin what the page has to carry now.
 */
class TrainerCourseRosterTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_each_approved_student_carries_their_email_and_the_date_they_were_approved(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve', Carbon::parse('2026-12-11 09:30:00'));
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertSee('amina@example.test')
            ->assertSee('Approved 11 Dec 2026');
    }

    public function test_the_page_says_how_many_requests_are_waiting_and_links_to_them_filtered(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $other = Course::factory()->for($trainer)->create(['name' => 'Advanced PHP']);
        $this->enrol($course, 'Approved One', 'approved@example.test', 'approve', now());
        $this->enrol($course, 'Waiting One', 'w1@example.test', 'pending', now());
        $this->enrol($course, 'Waiting Two', 'w2@example.test', 'pending', now());
        // Waiting on another course must not be counted here.
        $this->enrol($other, 'Elsewhere', 'w3@example.test', 'pending', now());
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('2 waiting for review')
            ->assertSee(route('trainer.dashboard', ['course' => $course->id]).'#requests', false)
            ->assertDontSee('Elsewhere');
    }

    public function test_a_course_with_nothing_waiting_says_so_instead_of_showing_a_link(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Approved One', 'approved@example.test', 'approve', now());
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('Nothing waiting for review')
            ->assertDontSee('Review them');
    }

    public function test_the_heading_is_not_said_twice(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Approved One', 'approved@example.test', 'approve', now());
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertDontSee('APPROVED ENROLLMENTS')
            ->assertSee('Students');
    }

    public function test_the_roster_lists_approved_students_only_and_keeps_the_search(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve', now());
        $this->enrol($course, 'Bassem Adel', 'bassem@example.test', 'approve', now());
        $this->enrol($course, 'Waiting Person', 'waiting@example.test', 'pending', now());
        $this->enrol($course, 'Rejected Person', 'rejected@example.test', 'reject', now());
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertSee('Bassem Adel')
            ->assertDontSee('Waiting Person')
            ->assertDontSee('Rejected Person');

        $this->get('/trainer/courses/'.$course->id.'?q=Amina')
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertDontSee('Bassem Adel');
    }

    private function enrol(Course $course, string $name, string $email, string $status, Carbon $at): Student
    {
        $student = Student::factory()->create(['name' => $name, 'email' => $email]);
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => $at->copy()->subDays(3),
            'updated_at' => $at,
        ]);

        return $student;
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
