<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The one new-password policy, proved at every door that sets a password.
 *
 * Each flow is posted a password the old per-form rules would have taken and
 * the shared policy refuses, so a form that stops asking for
 * Password::defaults() fails here instead of quietly letting a weak password
 * through. The assertions are the sentences a visitor reads, not the rule
 * objects behind them.
 */
class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Eleven characters with an uppercase letter, a lowercase letter, a number
     * and a symbol: the eight-character rule the site used to have took it.
     */
    private const TOO_SHORT = 'Sh0rt!Pass1';

    /** Twelve characters with every class: the policy takes it. */
    private const ACCEPTED = 'Long!Pass123';

    /** Seventy-four bytes, every class: bcrypt would cut it, so the policy refuses it. */
    private const TOO_LONG = 'Aa1!xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx';

    private const SHAPE_SENTENCE = 'The password must be at least 12 characters and include an uppercase letter, a lowercase letter, a number and a symbol.';

    private const BYTES_SENTENCE = 'Use no more than 72 bytes and no null characters.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        // The policy's last step asks the breach service; tests answer for it.
        $this->fakeBreachService();
    }

    private function student(): Student
    {
        return Student::factory()->create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'coach@example.test';
        $trainer->password = Hash::make('midnight-academy-472');
        $trainer->save();

        return $trainer;
    }

    public function test_the_student_registration_form_asks_for_the_policy(): void
    {
        Mail::fake();

        $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => self::TOO_SHORT,
            'password_confirmation' => self::TOO_SHORT,
        ])->assertSessionHasErrors(['password' => self::SHAPE_SENTENCE]);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_the_student_profile_form_asks_for_the_policy(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')->post(route('student.profile.password'), [
            'current_password' => 'secret-password',
            'password' => self::TOO_SHORT,
            'password_confirmation' => self::TOO_SHORT,
        ])->assertSessionHasErrors(['password' => self::SHAPE_SENTENCE]);

        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_the_student_reset_form_asks_for_the_policy(): void
    {
        $student = $this->student();

        $url = URL::temporarySignedRoute('student.password.reset', now()->addMinutes(60), [
            'id' => $student->id,
            'hash' => $student->passwordResetHash(),
        ]);

        $this->post($url, [
            'password' => self::TOO_SHORT,
            'password_confirmation' => self::TOO_SHORT,
        ])->assertSessionHasErrors(['password' => self::SHAPE_SENTENCE]);

        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_the_admin_profile_form_asks_for_the_policy(): void
    {
        $admin = Admin::factory()->create(['password' => Hash::make('secret-password')]);

        $this->actingAs($admin, 'admin')->post(route('admin.profile.password'), [
            'current_password' => 'secret-password',
            'password' => self::TOO_SHORT,
            'password_confirmation' => self::TOO_SHORT,
        ])->assertSessionHasErrors(['password' => self::SHAPE_SENTENCE]);

        $this->assertTrue(Hash::check('secret-password', $admin->fresh()->password));
    }

    public function test_the_trainer_profile_form_asks_for_the_policy(): void
    {
        $trainer = $this->trainer();

        $this->post('/trainer/login', [
            'email' => $trainer->email, 'password' => 'midnight-academy-472',
        ])->assertRedirect('/trainer');

        $this->post('/trainer/profile/password', [
            'current_password' => 'midnight-academy-472',
            'password' => self::TOO_SHORT,
            'password_confirmation' => self::TOO_SHORT,
        ])->assertSessionHasErrors(['password' => self::SHAPE_SENTENCE]);

        $this->assertTrue(Hash::check('midnight-academy-472', $trainer->fresh()->password));
    }

    public function test_the_trainer_reset_form_asks_for_the_policy(): void
    {
        $trainer = $this->trainer();
        $token = Password::broker('trainers')->createToken($trainer);

        $this->get('/trainer/reset-password/'.$token.'?email='.$trainer->email)
            ->assertRedirect('/trainer/reset-password');

        $this->post('/trainer/reset-password', [
            'password' => self::TOO_SHORT,
            'password_confirmation' => self::TOO_SHORT,
        ])->assertSessionHasErrors(['password' => self::SHAPE_SENTENCE]);

        $this->assertTrue(Hash::check('midnight-academy-472', $trainer->fresh()->password));
    }

    public function test_a_twelve_character_password_is_taken(): void
    {
        Mail::fake();

        $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => self::ACCEPTED,
            'password_confirmation' => self::ACCEPTED,
        ])->assertRedirect(route('student.verification.notice'));

        $this->assertDatabaseHas('students', ['email' => 'nada@example.com']);
        $this->assertTrue(Hash::check(self::ACCEPTED, Student::where('email', 'nada@example.com')->first()->password));
    }

    public function test_a_password_over_72_bytes_is_refused_rather_than_silently_cut(): void
    {
        Mail::fake();

        $this->assertGreaterThan(72, strlen(self::TOO_LONG));

        $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => self::TOO_LONG,
            'password_confirmation' => self::TOO_LONG,
        ])->assertSessionHasErrors(['password' => self::BYTES_SENTENCE]);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_the_policy_answers_in_the_language_of_the_page(): void
    {
        Mail::fake();

        $this->withSession(['locale' => 'ar'])->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => self::TOO_SHORT,
            'password_confirmation' => self::TOO_SHORT,
        ])->assertSessionHasErrors([
            'password' => 'يجب أن تتكون كلمة المرور من ١٢ حرفًا على الأقل، وأن تتضمن حرفًا كبيرًا وحرفًا صغيرًا ورقمًا ورمزًا.',
        ]);
    }

    public function test_every_form_states_the_policy_it_checks(): void
    {
        $sentence = 'At least 12 characters, with an uppercase letter, a lowercase letter, a number and a symbol.';

        $this->get(route('student.register'))
            ->assertOk()
            ->assertSee($sentence)
            ->assertSee('At least 12 characters')
            ->assertDontSee('placeholders.pw_min8');

        $this->actingAs($this->student(), 'student')->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee($sentence)
            ->assertDontSee('placeholders.pw_min8');

        $this->actingAs(Admin::factory()->create(), 'admin')->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee($sentence)
            ->assertDontSee('placeholders.pw_min8');
    }

    public function test_the_trainer_form_states_the_policy_in_arabic(): void
    {
        $trainer = $this->trainer();
        $token = Password::broker('trainers')->createToken($trainer);

        $this->withSession(['locale' => 'ar'])
            ->get('/trainer/reset-password/'.$token.'?email='.$trainer->email)
            ->assertRedirect('/trainer/reset-password');

        $this->withSession(['locale' => 'ar'])->get('/trainer/reset-password')
            ->assertOk()
            ->assertSee('استخدم ١٢ حرفًا على الأقل، وبحدٍّ أقصى ٧٢ بايت.')
            ->assertDontSee('trainer.reset.password_hint');
    }
}
