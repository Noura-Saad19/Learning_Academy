<?php

namespace Tests\Feature\Student;

use App\Http\Middleware\StudentAuth;
use App\Mail\StudentVerifyEmail;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        // The password rules ask the breach service; tests answer for it.
        $this->fakeBreachService();
    }

    private function student(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ], $attributes));
    }

    public function test_a_guest_is_sent_to_the_student_login_page(): void
    {
        $this->get(route('student.profile.edit'))->assertRedirect(route('student.login'));

        $this->post(route('student.profile.update'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
        ])->assertRedirect(route('student.login'));

        $this->post(route('student.profile.password'), [
            'current_password' => 'secret-password',
            'password' => 'Str0ng!Pass1',
            'password_confirmation' => 'Str0ng!Pass1',
        ])->assertRedirect(route('student.login'));
    }

    public function test_a_student_who_has_not_confirmed_their_address_cannot_open_it(): void
    {
        $student = $this->student(['email_verified_at' => null]);

        $this->actingAs($student, 'student')
            ->get(route('student.profile.edit'))
            ->assertRedirect(route('student.verification.notice'));
    }

    public function test_the_page_shows_the_account(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student, 'student')->get(route('student.profile.edit'));

        $response->assertOk();
        $response->assertSee('Mona Ibrahim');
        $response->assertSee('mona@example.com');
        $response->assertSee('Backend');
        $response->assertSee('Email confirmed');
        $response->assertSee('Joined '.$student->created_at->format('d M Y'));
    }

    public function test_the_page_never_prints_the_password_hash(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertDontSee($student->password, false);
    }

    public function test_the_student_area_links_to_the_profile(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(route('student.profile.edit'), false)
            ->assertSee('My Profile');
    }

    public function test_the_student_changes_their_name_and_speciality(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student, 'student')->post(route('student.profile.update'), [
            'name' => 'Mona I. Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend and databases',
        ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHas('student_profile_status');

        $fresh = $student->fresh();
        $this->assertSame('Mona I. Ibrahim', $fresh->name);
        $this->assertSame('Backend and databases', $fresh->speciality);
        $this->assertSame('mona@example.com', $fresh->email);
    }

    public function test_a_new_address_has_to_be_confirmed_before_the_account_is_usable_again(): void
    {
        Mail::fake();

        $student = $this->student();

        $response = $this->actingAs($student, 'student')->post(route('student.profile.update'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona.new@example.com',
        ]);

        $response->assertRedirect(route('student.verification.notice'));

        $fresh = $student->fresh();
        $this->assertSame('mona.new@example.com', $fresh->email);
        $this->assertNull($fresh->email_verified_at);

        // the link goes to the new address, not the old one
        Mail::assertSent(StudentVerifyEmail::class, function ($mail) {
            return $mail->hasTo('mona.new@example.com') && ! $mail->hasTo('mona@example.com');
        });

        // and the enrollments stay closed until the link is opened
        $this->actingAs($fresh, 'student')
            ->get(route('student.enrollments'))
            ->assertRedirect(route('student.verification.notice'));
    }

    public function test_the_address_cannot_take_another_students_email(): void
    {
        $this->student(['email' => 'taken@example.com']);
        $student = $this->student(['email' => 'mine@example.com']);

        $this->actingAs($student, 'student')->post(route('student.profile.update'), [
            'name' => 'Mona Ibrahim',
            'email' => 'taken@example.com',
        ])->assertSessionHasErrorsIn('student', 'email');

        $this->assertSame('mine@example.com', $student->fresh()->email);
    }

    public function test_the_profile_can_keep_its_own_address(): void
    {
        $student = $this->student(['email' => 'mine@example.com']);

        $this->actingAs($student, 'student')->post(route('student.profile.update'), [
            'name' => 'Renamed Student',
            'email' => 'mine@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Renamed Student', $student->fresh()->name);
    }

    public function test_the_name_and_the_address_are_required(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')->post(route('student.profile.update'), [
            'name' => '',
            'email' => 'not-an-email',
        ])->assertSessionHasErrorsIn('student', ['name', 'email']);

        $this->assertSame('Mona Ibrahim', $student->fresh()->name);
    }

    public function test_the_details_form_keeps_what_was_typed_when_a_field_fails(): void
    {
        $this->student(['email' => 'taken@example.com']);
        $student = $this->student();

        $response = $this->actingAs($student, 'student')
            ->from(route('student.profile.edit'))
            ->post(route('student.profile.update'), [
                'name' => 'Typed Name',
                'email' => 'taken@example.com',
            ]);

        $response->assertSessionHasErrorsIn('student', 'email');

        $this->actingAs($student, 'student')
            ->get(route('student.profile.edit'))
            ->assertSee('value="Typed Name"', false)
            ->assertSee('taken@example.com');
    }

    public function test_the_password_changes_with_the_current_password(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student, 'student')
            ->withSession([StudentAuth::SESSION_PASSWORD => $student->getAuthPassword()])
            ->post(route('student.profile.password'), [
                'current_password' => 'secret-password',
                'password' => 'Str0ng!Pass1',
                'password_confirmation' => 'Str0ng!Pass1',
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHas('student_password_status');
        $response->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Str0ng!Pass1', $student->fresh()->password));
    }

    public function test_the_session_keeps_working_after_the_password_changes(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->withSession([StudentAuth::SESSION_PASSWORD => $student->getAuthPassword()])
            ->post(route('student.profile.password'), [
                'current_password' => 'secret-password',
                'password' => 'Str0ng!Pass1',
                'password_confirmation' => 'Str0ng!Pass1',
            ]);

        // StudentAuth signs out a session whose stored hash no longer matches,
        // so this page would redirect to the login page if the session had not
        // been given the new hash.
        $this->actingAs($student->fresh(), 'student')
            ->get(route('student.profile.edit'))
            ->assertOk();
    }

    public function test_the_password_does_not_change_without_the_current_one(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student, 'student')->post(route('student.profile.password'), [
            'current_password' => 'not-my-password',
            'password' => 'Str0ng!Pass1',
            'password_confirmation' => 'Str0ng!Pass1',
        ]);

        $response->assertSessionHasErrorsIn('student', 'current_password');
        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_a_weak_password_is_refused(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')->post(route('student.profile.password'), [
            'current_password' => 'secret-password',
            'password' => 'alllowercase',
            'password_confirmation' => 'alllowercase',
        ])->assertSessionHasErrorsIn('student', 'password');

        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_the_new_password_has_to_be_confirmed(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')->post(route('student.profile.password'), [
            'current_password' => 'secret-password',
            'password' => 'Str0ng!Pass1',
            'password_confirmation' => 'Str0ng!Pass2',
        ])->assertSessionHasErrorsIn('student', 'password');

        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_the_typed_passwords_never_come_back_in_old_input(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')->post(route('student.profile.password'), [
            'current_password' => 'secret-password',
            'password' => 'alllowercase',
            'password_confirmation' => 'alllowercase',
        ])->assertSessionHasErrorsIn('student', 'password');

        $this->actingAs($student->fresh(), 'student')
            ->get(route('student.profile.edit'))
            ->assertDontSee('alllowercase');
    }

    public function test_the_page_speaks_arabic(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->withSession(['locale' => 'ar'])
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee('ملفي الشخصي')
            ->assertSee('بياناتك');
    }
}
