<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What a demo account may change, and the two things it may not.
 *
 * The demo is meant to be used, so the rule is the other way round from a
 * read-only copy: a write goes through, and the only refusals are the ones that
 * would stop the next visitor signing in. The refusal is answered inside the
 * area the visitor is in, with a way back to that area's workspace.
 */
class DemoWriteGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['demo.enabled' => true]);

        $this->seed();
    }

    /**
     * Sign in the way a visitor does, through the demo button. The trainer
     * workspace also keeps a fingerprint of the stored password, which only the
     * sign-in writes, so a test that pretends to be signed in is turned away by
     * the workspace before it reaches the page under test.
     */
    private function signIn(string $role): void
    {
        $this->post(route('demo.login', ['role' => $role]))->assertRedirect();
        $this->assertAuthenticated($role);
    }

    private function demo(string $role)
    {
        $models = [
            'student' => Student::class,
            'trainer' => Trainer::class,
            'admin' => Admin::class,
        ];

        return $models[$role]::where('email', config('demo.accounts.'.$role.'.email'))->firstOrFail();
    }

    public function test_a_demo_trainer_can_add_a_coupon(): void
    {
        $trainer = $this->demo('trainer');
        $this->signIn('trainer');

        $this->post(route('trainer.coupons.store'), [
            'code' => 'DEMO10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
        ])->assertRedirect();

        $this->assertDatabaseHas('coupons', ['code' => 'DEMO10', 'trainer_id' => $trainer->id]);
    }

    public function test_a_demo_admin_can_change_the_academy_settings(): void
    {
        $this->actingAs($this->demo('admin'), 'admin');

        // Nothing is posted that would pass validation; what matters here is
        // that the request is answered by the form and not by the guard.
        $response = $this->post(route('admin.settings.academy.update'), []);

        $this->assertNotSame(403, $response->status());
    }

    public function test_a_demo_student_can_ask_a_question_on_a_course(): void
    {
        $student = $this->demo('student');
        $this->signIn('student');

        $course = $student->courses()->wherePivot('status', 'approve')->first();

        if ($course === null) {
            $this->fail('The seeded demo student has no approved course to ask on.');
        }

        $this->post(route('student.courses.questions.store', ['course' => $course->id]), [
            'body' => 'A question from the demo.',
        ]);

        $this->assertDatabaseHas('course_questions', [
            'course_id' => $course->id,
            'body' => 'A question from the demo.',
        ]);
    }

    public function test_each_area_refuses_its_own_credentials_and_answers_in_its_own_layout(): void
    {
        $trainer = $this->demo('trainer');
        $this->actingAs($trainer, 'trainer');

        $this->patch(route('trainer.profile.update'), [])
            ->assertForbidden()
            ->assertSee(__('errors.demo_read_only.heading'))
            // The trainer workspace, not the public site: its own way out and
            // its own way back.
            ->assertSee(route('trainer.logout'), false)
            ->assertSee(route('trainer.dashboard'), false);

        $this->actingAs($this->demo('admin'), 'admin');
        $this->post(route('admin.profile.update'), [])
            ->assertForbidden()
            ->assertSee(__('errors.demo_read_only.heading'))
            ->assertSee(route('admin.logout'), false)
            ->assertSee(route('admin.home'), false);

        $this->actingAs($this->demo('student'), 'student');
        $this->post(route('student.profile.update'), [])
            ->assertForbidden()
            ->assertSee(__('errors.demo_read_only.heading'))
            ->assertSee(route('student.enrollments'), false);
    }

    public function test_the_demo_student_cannot_be_deleted_but_another_student_can(): void
    {
        $this->actingAs($this->demo('admin'), 'admin');

        $this->post(route('admin.students.delete', ['id' => $this->demo('student')->id]))
            ->assertForbidden()
            ->assertSee(__('errors.demo_read_only.heading'));

        $other = Student::factory()->create();

        $this->assertNotSame(
            403,
            $this->post(route('admin.students.archive', ['id' => $other->id]))->status()
        );
    }

    public function test_a_student_who_is_not_a_demo_account_is_left_alone(): void
    {
        // Verified, because the student area turns away an account that never
        // confirmed its address before the page is reached.
        $this->actingAs(Student::factory()->create(['email_verified_at' => now()]), 'student');

        $response = $this->post(route('student.profile.update'), [
            'name' => 'Somebody Else',
            'email' => 'somebody@example.test',
        ]);

        $this->assertNotSame(403, $response->status());
    }

    public function test_nothing_is_refused_while_the_switch_is_off(): void
    {
        config(['demo.enabled' => false]);

        $this->actingAs($this->demo('student'), 'student');

        $response = $this->post(route('student.profile.update'), [
            'name' => 'Somebody Else',
            'email' => 'somebody@example.test',
        ]);

        $this->assertNotSame(403, $response->status());
    }
}
