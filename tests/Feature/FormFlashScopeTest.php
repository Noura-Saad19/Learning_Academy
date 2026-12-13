<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * One session carries every area's form flashes. These are the leaks that came
 * from that: a trainer's failed sign-in printed its message on the student
 * login page and filled that page's address field, and a student's saved
 * details were announced on the admin's profile page.
 */
class FormFlashScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_failed_trainer_sign_in_prints_nothing_on_the_student_login_page(): void
    {
        $this->trainer('trainer@learningacademy.test');

        $trainerAnswer = $this->from('/trainer/login')
            ->post('/trainer/login', ['email' => 'trainer@learningacademy.test', 'password' => 'wrong-password'])
            ->getSession()->get('errors')->getBag('trainer')->first('email');

        $this->assertNotEmpty($trainerAnswer, 'the trainer form was answered');

        $this->get(route('student.login'))
            ->assertOk()
            ->assertDontSee($trainerAnswer)
            ->assertDontSee('trainer@learningacademy.test');
    }

    public function test_a_students_saved_details_message_does_not_reach_the_admin_profile_page(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->post(route('student.profile.update'), [
                'name' => 'Mona Ibrahim',
                'email' => 'mona@example.com',
                'speciality' => 'Backend',
            ])->assertSessionHas('student_profile_status', 'Your details have been saved.');

        $this->signInAsAdmin();

        $this->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertDontSee('Your details have been saved.');
    }

    public function test_a_trainers_typed_address_does_not_appear_in_a_student_form(): void
    {
        $this->trainer('trainer@learningacademy.test');

        $this->from('/trainer/login')
            ->post('/trainer/login', ['email' => 'trainer@learningacademy.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('trainer', 'email');

        foreach ([route('student.login'), route('student.register'), route('student.verification.notice')] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertDontSee('trainer@learningacademy.test');
        }
    }

    public function test_a_form_still_gets_its_own_typed_values_and_its_own_message_back(): void
    {
        $this->student();

        // The student form's own failure: the address typed comes back and the
        // sentence explaining why is on the page.
        $this->from(route('student.login'))
            ->post(route('student.doLogin'), ['email' => 'mona@example.com', 'password' => 'not-the-password'])
            ->assertSessionHasErrorsIn('student', 'email');

        $studentAnswer = session('errors')->getBag('student')->first('email');

        $this->get(route('student.login'))
            ->assertOk()
            ->assertSee('value="mona@example.com"', false)
            ->assertSee($studentAnswer);

        // And the same for the trainer form, in its own area.
        $this->trainer('trainer@learningacademy.test');

        $this->from('/trainer/login')
            ->post('/trainer/login', ['email' => 'trainer@learningacademy.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('trainer', 'email');

        $trainerAnswer = session('errors')->getBag('trainer')->first('email');

        $this->get('/trainer/login')
            ->assertOk()
            ->assertSee('value="trainer@learningacademy.test"', false)
            ->assertSee($trainerAnswer);
    }

    public function test_the_admin_login_shows_its_own_answer_and_no_one_elses(): void
    {
        $this->trainer('trainer@learningacademy.test');

        $this->from('/trainer/login')
            ->post('/trainer/login', ['email' => 'trainer@learningacademy.test', 'password' => 'wrong-password']);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertDontSee('trainer@learningacademy.test')
            ->assertDontSee('These credentials do not match our records.');
    }

    public function test_the_admin_form_keeps_its_own_typed_address_and_message(): void
    {
        \App\Models\Admin::factory()->create([
            'email' => 'boss@example.test',
            'password' => Hash::make('admin-password'),
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.doLogin'), ['email' => 'boss@example.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('admin', 'email');

        $answer = session('errors')->getBag('admin')->first('email');

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('value="boss@example.test"', false)
            ->assertSee($answer);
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

    private function trainer(string $email): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = $email;
        $trainer->password = Hash::make('trainer-password');
        $trainer->save();

        return $trainer;
    }
}
