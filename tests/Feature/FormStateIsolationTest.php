<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * One area's form state does not follow a visitor into another area.
 *
 * A session holds the errors and the typed values of the last form that failed.
 * That is what makes a failed sign-in readable, and it is also how a trainer's
 * failure used to be printed on the student sign-in page, with the trainer's
 * address already in its field. The rule these tests pin down: the page being
 * opened decides, so entering another area opens clean, while the area that
 * failed keeps its own message.
 */
class FormStateIsolationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_trainers_failed_sign_in_does_not_print_on_the_student_page(): void
    {
        $trainer = Trainer::factory()->create([
            'email' => 'trainer@learningacademy.test',
            'password' => Hash::make(self::PASSWORD),
        ]);

        $this->from(route('trainer.login'))->post(route('trainer.login.store'), [
            'email' => $trainer->email,
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        // The same session, a different area: the page opens clean.
        $page = $this->get(route('student.login'))->assertOk();

        $page->assertDontSee(__('auth.failed'));
        $page->assertDontSee('trainer@learningacademy.test');
        $this->assertSame(1, preg_match('/name="email"[^>]*value="([^"]*)"/', $page->getContent(), $match));
        $this->assertSame('', $match[1]);
    }

    public function test_a_students_failed_sign_in_does_not_print_on_the_trainer_page(): void
    {
        $student = Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
        ]);

        $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => $student->email,
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        $page = $this->get(route('trainer.login'))->assertOk();

        $page->assertDontSee(__('auth.failed'));
        $page->assertDontSee('mona@example.com');
    }

    public function test_a_failed_sign_in_still_shows_its_own_error_in_its_own_area(): void
    {
        $student = Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
        ]);

        $this->from(route('student.login'))
            ->post(route('student.doLogin'), [
                'email' => $student->email,
                'password' => 'not-the-password',
            ])
            ->assertRedirect(route('student.login'));

        // Staying in the area keeps what the form left, which is the point of
        // carrying it at all.
        $page = $this->get(route('student.login'))->assertOk();

        $page->assertSee(__('auth.failed'));
        $page->assertSee('mona@example.com');
    }

    public function test_an_admins_success_flash_does_not_reach_a_front_page(): void
    {
        $admin = $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        $student = Student::factory()->create();

        \Illuminate\Support\Facades\DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]))
            ->assertSessionHas('status');

        // The dashboard keeps its own message...
        $this->get(route('admin.home'))->assertOk()->assertSee('Request approved');

        // ...and a front page opens without it.
        $this->get(route('front.homepage'))
            ->assertOk()
            ->assertDontSee('Request approved');
    }
}
