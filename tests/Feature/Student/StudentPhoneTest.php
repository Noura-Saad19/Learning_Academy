<?php

namespace Tests\Feature\Student;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The number the academy can reach a student on.
 *
 * The registration form asks for it, because it is what the payment hands
 * Paymob and what the academy rings when a place needs chasing. Accounts that
 * existed before the column keep working without one, and an admin can fill it
 * in from the student's page.
 */
class StudentPhoneTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Another-Secret1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        $this->fakeBreachService();
        Mail::fake();
    }

    public function test_registration_asks_for_a_mobile_number(): void
    {
        $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertSessionHasErrors(['phone' => 'The phone field is required.']);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_a_number_that_is_not_an_egyptian_mobile_is_refused(): void
    {
        foreach (['0123456789', '0501234567', '010123456789', 'not a number'] as $bad) {
            $this->post(route('student.doRegister'), [
                'name' => 'Nada Hassan',
                'email' => 'nada@example.com',
                'phone' => $bad,
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])->assertSessionHasErrors(['phone' => 'Enter an Egyptian mobile number, like 01012345678.']);
        }

        $this->assertDatabaseCount('students', 0);
    }

    public function test_the_number_is_stored_in_its_local_form(): void
    {
        $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '+20 101 234 5678',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect(route('student.verification.notice'));

        // one number, one shape in the table, whichever way it was written
        $this->assertSame('01012345678', Student::where('email', 'nada@example.com')->firstOrFail()->phone);
    }

    public function test_the_registration_form_shows_the_field(): void
    {
        $this->get(route('student.register'))
            ->assertOk()
            ->assertSee('name="phone"', false)
            ->assertSee('Mobile number');
    }

    public function test_the_field_and_its_message_read_in_arabic(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->get(route('student.register'))
            ->assertOk()
            ->assertSee('رقم المحمول')
            ->assertSee('رقم محمول مصري، مثل 01012345678')
            ->assertDontSee('Mobile number');

        $this->withSession(['locale' => 'ar'])
            ->post(route('student.doRegister'), [
                'name' => 'ندى حسن',
                'email' => 'nada@example.com',
                'phone' => '12345',
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])
            ->assertSessionHasErrors(['phone' => 'أدخل رقم محمول مصريًا، مثل 01012345678.']);
    }

    public function test_an_admin_can_fill_the_number_in_later(): void
    {
        $student = Student::factory()->create(['phone' => null, 'email' => 'mona@example.com']);

        $this->signInAsAdmin();

        $this->get(route('admin.students.edit', $student->id))
            ->assertOk()
            ->assertSee('name="phone"', false)
            ->assertSee('Mobile number');

        // and the admin page speaks the reader's language too
        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.students.edit', $student->id))
            ->assertOk()
            ->assertSee('رقم المحمول')
            ->assertDontSee('Mobile number');

        $this->post(route('admin.students.update'), [
            'id' => $student->id,
            'email' => 'mona@example.com',
            'phone' => '015 1234 5678',
        ])->assertSessionHasNoErrors();

        $this->assertSame('01512345678', $student->fresh()->phone);
    }

    public function test_the_admin_form_refuses_a_number_that_is_not_egyptian(): void
    {
        $student = Student::factory()->create(['email' => 'mona@example.com', 'phone' => '01012345678']);
        $this->signInAsAdmin();

        $this->post(route('admin.students.update'), [
            'id' => $student->id,
            'email' => 'mona@example.com',
            'phone' => '555 0100',
        ])->assertSessionHasErrors('phone');

        $this->assertSame('01012345678', $student->fresh()->phone);
    }

    public function test_an_account_without_a_number_keeps_working(): void
    {
        // every account that existed before the column: no number, and the
        // student area still opens
        $student = Student::factory()->create(['phone' => null, 'email_verified_at' => now()]);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk();
    }
}
