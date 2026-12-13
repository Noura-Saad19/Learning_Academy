<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * One session serves all three guards, so one browser can hold a student, a
 * trainer and an admin at once. Ending one of them has to end the session the
 * others are riding on: the id changes and the other identities go with it.
 */
class SessionHygieneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_student_logout_closes_the_whole_session(): void
    {
        $student = $this->verifiedStudent();
        $trainer = $this->trainer();

        $this->logInAsStudent($student);
        $this->logInAsTrainer($trainer);

        Auth::forgetGuards();
        $this->assertAuthenticatedAs($student, 'student');
        $this->assertAuthenticatedAs($trainer, 'trainer');

        $before = session()->getId();

        $this->post(route('student.logout'))->assertRedirect(route('student.login'));

        $this->assertNotSame($before, session()->getId(), 'the session id changed');

        Auth::forgetGuards();
        $this->assertGuest('student');
        $this->assertGuest('trainer');

        $this->get(route('student.profile.edit'))->assertRedirect(route('student.login'));
        $this->get('/trainer')->assertRedirect('/trainer/login');
    }

    public function test_a_trainer_logout_closes_the_whole_session(): void
    {
        $trainer = $this->trainer();
        $admin = $this->admin();

        $this->logInAsTrainer($trainer);
        $this->logInAsAdmin($admin);

        Auth::forgetGuards();
        $this->assertAuthenticatedAs($trainer, 'trainer');
        $this->assertAuthenticatedAs($admin, 'admin');

        $before = session()->getId();

        $this->post('/trainer/logout')->assertRedirect('/trainer/login');

        $this->assertNotSame($before, session()->getId(), 'the session id changed');

        Auth::forgetGuards();
        $this->assertGuest('trainer');
        $this->assertGuest('admin');

        $this->get('/trainer')->assertRedirect('/trainer/login');
        $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
    }

    public function test_an_admin_logout_closes_the_whole_session(): void
    {
        $admin = $this->admin();
        $student = $this->verifiedStudent();

        $this->logInAsAdmin($admin);
        $this->logInAsStudent($student);

        Auth::forgetGuards();
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticatedAs($student, 'student');

        $before = session()->getId();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertNotSame($before, session()->getId(), 'the session id changed');

        Auth::forgetGuards();
        $this->assertGuest('admin');
        $this->assertGuest('student');

        $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
        $this->get(route('student.profile.edit'))->assertRedirect(route('student.login'));
    }

    private function verifiedStudent(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer@example.test';
        $trainer->password = Hash::make('trainer-password');
        $trainer->save();

        return $trainer;
    }

    private function admin(): Admin
    {
        return Admin::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('admin-password'),
        ]);
    }

    private function logInAsStudent(Student $student): void
    {
        $this->post(route('student.doLogin'), [
            'email' => $student->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('student.enrollments'));
    }

    private function logInAsTrainer(Trainer $trainer): void
    {
        $this->post('/trainer/login', [
            'email' => $trainer->email,
            'password' => 'trainer-password',
        ])->assertRedirect('/trainer');
    }

    private function logInAsAdmin(Admin $admin): void
    {
        $this->post(route('admin.doLogin'), [
            'email' => $admin->email,
            'password' => 'admin-password',
        ])->assertRedirect(route('admin.home'));
    }
}
