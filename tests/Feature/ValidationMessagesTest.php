<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The wording contract of every form that validates in the controller.
 *
 * Each case lists the field names and the exact sentences a failing submission
 * puts in the error bag, so moving the rules somewhere else (a Form Request, for
 * instance) cannot quietly reword a message, rename a field or drop a rule.
 */
class ValidationMessagesTest extends TestCase
{
    use RefreshDatabase;

    private const TRAINER_PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        // The new-password rules ask the breach service; tests answer for it.
        $this->fakeBreachService();
    }

    /**
     * Assert the error bag holds exactly these fields with exactly these
     * sentences, in this order.
     *
     * @param  array<string, array<int, string>>  $expected
     */
    private function assertErrors(array $expected, TestResponse $response): void
    {
        $actual = session('errors') ? session('errors')->getBag('default')->getMessages() : [];

        $this->assertSame($expected, $actual, 'The validation answer changed: '.json_encode($actual));
    }

    private function admin(): Admin
    {
        return Admin::factory()->create(['username' => 'boss', 'email' => 'boss@example.test']);
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'coach@example.test';
        $trainer->password = Hash::make(self::TRAINER_PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function course(Trainer $trainer, Category $category): Course
    {
        return Course::create([
            'name' => 'Laravel',
            'price' => 10,
            'small_desc' => 'short',
            'desc' => 'long',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'en',
            'img' => 'x.png',
        ]);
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

    public function test_admin_category_forms_keep_their_messages(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $category = Category::create(['name' => 'Design']);

        // one name is enough, so the sentence is about both fields, not about
        // the plain one
        $this->assertErrors(
            ['name' => ['Write the name in Arabic or in English. One of the two is enough.']],
            $this->post(route('admin.cats.store'), ['name' => ''])
        );

        $this->assertErrors(
            [],
            $this->post(route('admin.cats.store'), ['name_ar' => 'تصميم'])
        );

        $this->assertErrors(
            ['name' => ['The name must not be greater than 20 characters.']],
            $this->post(route('admin.cats.update'), ['id' => $category->id, 'name' => str_repeat('x', 21)])
        );
    }

    public function test_admin_trainer_forms_keep_their_messages(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $trainer = $this->trainer();

        $this->assertErrors([
            'name' => ['The name field is required.'],
            'phone' => ['The phone must not be greater than 20 characters.'],
            'speciality' => ['The speciality field is required.'],
            'img' => ['The image field is required.'],
        ], $this->post(route('admin.trainers.store'), [
            'name' => '', 'speciality' => '', 'phone' => str_repeat('1', 21),
        ]));

        $this->assertErrors([
            'name' => ['The name field is required.'],
            'phone' => ['The phone must not be greater than 20 characters.'],
            'speciality' => ['The speciality field is required.'],
        ], $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id, 'name' => '', 'speciality' => '', 'phone' => str_repeat('1', 21),
        ]));
    }

    public function test_admin_course_forms_keep_their_messages(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $trainer = $this->trainer();
        $course = $this->course($trainer, Category::create(['name' => 'Design']));

        $payload = [
            'name' => '', 'price' => '12.5', 'small_desc' => '', 'desc' => '',
            'category_id' => 999, 'trainer_id' => 999, 'language' => 'xx',
        ];

        $this->assertErrors([
            'name' => ['Write the name in Arabic or in English. One of the two is enough.'],
            'price' => ['The price has to be a whole number of dollars, with no cents.'],
            'small_desc' => ['The small description field is required.'],
            'desc' => ['The description field is required.'],
            'category_id' => ['The selected category is invalid.'],
            'trainer_id' => ['The selected trainer is invalid.'],
            'language' => ['The selected language is invalid.'],
            'img' => ['The image field is required.'],
        ], $this->post(route('admin.courses.store'), $payload));

        $this->assertErrors([
            'name' => ['Write the name in Arabic or in English. One of the two is enough.'],
            'price' => ['The price has to be a whole number of dollars, with no cents.'],
            'small_desc' => ['The small description field is required.'],
            'desc' => ['The description field is required.'],
            'category_id' => ['The selected category is invalid.'],
            'trainer_id' => ['The selected trainer is invalid.'],
            'language' => ['The selected language is invalid.'],
        ], $this->post(route('admin.courses.update'), $payload + ['id' => $course->id]));

        // the same form takes a course named in Arabic alone, and fills the
        // plain name from it
        $this->post(route('admin.courses.update'), [
            'id' => $course->id, 'name' => '', 'name_ar' => 'لارافيل بالعربية', 'price' => 10,
            'small_desc' => 'short', 'desc' => 'long', 'category_id' => $course->category_id,
            'trainer_id' => $trainer->id, 'language' => 'en',
        ])->assertSessionHasNoErrors();

        $this->assertSame('لارافيل بالعربية', $course->fresh()->name);

        $this->assertErrors([
            'price' => ['The price cannot be negative.'],
        ], $this->post(route('admin.courses.update'), [
            'id' => $course->id, 'name' => 'Laravel', 'price' => -1, 'small_desc' => 'short', 'desc' => 'long',
            'category_id' => $course->category_id, 'trainer_id' => $trainer->id, 'language' => 'en',
        ]));

        $this->assertErrors([
            'price' => ['The price cannot be more than '.number_format(Course::PRICE_MAX).'.'],
        ], $this->post(route('admin.courses.update'), [
            'id' => $course->id, 'name' => 'Laravel', 'price' => Course::PRICE_MAX + 1, 'small_desc' => 'short',
            'desc' => 'long', 'category_id' => $course->category_id, 'trainer_id' => $trainer->id, 'language' => 'en',
        ]));
    }

    public function test_admin_student_forms_keep_their_messages(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $student = $this->student();

        $this->assertErrors(
            ['email' => ['The email address must be a valid email address.']],
            $this->post(route('admin.students.store'), ['email' => 'not-an-email'])
        );

        $this->assertErrors(
            ['email' => ['The email address field is required.']],
            $this->post(route('admin.students.update'), ['id' => $student->id, 'email' => ''])
        );

        $this->assertErrors(
            ['course_id' => ['The course field is required.']],
            $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => ''])
        );
    }

    public function test_admin_profile_forms_keep_their_messages(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->assertErrors([
            'username' => ['The name field is required.'],
            'email' => ['The email address must be a valid email address.'],
        ], $this->post(route('admin.profile.update'), ['username' => '', 'email' => 'nope']));

        $this->assertErrors([
            'current_password' => ['The current password field is required.'],
            'password' => ['The password confirmation does not match.'],
        ], $this->post(route('admin.profile.password'), ['current_password' => '', 'password' => 'short']));
    }

    public function test_admin_sign_in_form_keeps_its_messages(): void
    {
        $this->assertErrors([
            'email' => ['The email address field is required.'],
            'password' => ['The password field is required.'],
        ], $this->post(route('admin.doLogin'), ['email' => '', 'password' => '']));
    }

    public function test_trainer_sign_in_and_recovery_forms_keep_their_messages(): void
    {
        $this->assertErrors([
            'email' => ['The email address must be a valid email address.'],
            'password' => ['The password field is required.'],
        ], $this->post(route('trainer.login.store'), ['email' => 'bad', 'password' => '']));

        $this->assertErrors(
            ['email' => ['The email address field is required.']],
            $this->post(route('trainer.password.email'), ['email' => ''])
        );

        $this->assertErrors(
            ['email' => ['The email address must be a valid email address.']],
            $this->get(route('trainer.password.reset', ['token' => str_repeat('a', 64)]).'?email=bad')
        );
    }

    public function test_trainer_workspace_forms_keep_their_messages(): void
    {
        $trainer = $this->trainer();
        $course = $this->course($trainer, Category::create(['name' => 'Design']));
        $student = $this->student();

        DB::table('course_student')->insert([
            'course_id' => $course->id, 'student_id' => $student->id, 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post(route('trainer.login.store'), [
            'email' => $trainer->email, 'password' => self::TRAINER_PASSWORD,
        ])->assertRedirect(route('trainer.dashboard'));

        $this->assertErrors([
            'email' => ['The email address field is prohibited.'],
            'name' => ['The name field is required.'],
            'speciality' => ['The speciality field is required.'],
        ], $this->patch(route('trainer.profile.update'), ['name' => '', 'speciality' => '', 'email' => 'x@y.z']));

        $this->assertErrors([
            'current_password' => ['The current password field is required.'],
            'password' => ['The password confirmation does not match.'],
        ], $this->post(route('trainer.profile.password'), ['current_password' => '', 'password' => 'short']));

        $this->assertErrors(
            ['report_note' => ['The report note field is required.']],
            $this->post(route('trainer.requests.report', ['course' => $course->id, 'student' => $student->id]), ['rejection_reason' => '1'])
        );

        $this->assertErrors([
            'course_page' => ['The course page must be at least 1.'],
            'request_page' => ['The request page must be at least 1.'],
        ], $this->get(route('trainer.dashboard').'?course_page=0&request_page=0'));

        $this->assertErrors(
            ['page' => ['The page must be at least 1.']],
            $this->get(route('trainer.courses.show', ['course' => $course->id]).'?page=0')
        );
    }

    public function test_student_sign_in_and_recovery_forms_keep_their_messages(): void
    {
        $this->assertErrors([
            'email' => ['The email address field is required.'],
            'password' => ['The password field is required.'],
        ], $this->post(route('student.doLogin'), ['email' => '', 'password' => '']));

        $this->assertErrors([
            'name' => ['The name field is required.'],
            'email' => ['The email address must be a valid email address.'],
            'phone' => ['The phone field is required.'],
            'password' => ['The password confirmation does not match.'],
        ], $this->post(route('student.doRegister'), ['name' => '', 'email' => 'bad', 'password' => 'short']));

        $this->assertErrors(
            ['email' => ['The email address field is required.']],
            $this->post(route('student.password.email'), ['email' => ''])
        );
    }

    public function test_student_account_forms_keep_their_messages(): void
    {
        $this->actingAs($this->student(), 'student');

        $this->assertErrors([
            'name' => ['The name field is required.'],
            'email' => ['The email address must be a valid email address.'],
        ], $this->post(route('student.profile.update'), ['name' => '', 'email' => 'bad']));

        $this->assertErrors([
            'current_password' => ['The current password field is required.'],
            'password' => ['The password confirmation does not match.'],
        ], $this->post(route('student.profile.password'), ['current_password' => '', 'password' => 'short']));

        $this->assertErrors([
            'email' => ['The email address field is required.'],
            'password' => ['The password field is required.'],
        ], $this->post(route('student.verification.send'), ['email' => '', 'password' => '']));
    }

    public function test_public_forms_keep_their_messages(): void
    {
        $category = Category::create(['name' => 'Design']);

        $this->assertErrors(
            ['email' => ['The email address must be a valid email address.']],
            $this->post(route('front.message.newsletter'), ['email' => 'bad'])
        );

        $this->assertErrors([
            'name' => ['The name field is required.'],
            'email' => ['The email address must be a valid email address.'],
            'message' => ['The message field is required.'],
        ], $this->post(route('front.message.contact'), ['name' => '', 'email' => 'bad']));

        $this->assertErrors([
            'q' => ['The search text must not be greater than 100 characters.'],
            'language' => ['The selected language is invalid.'],
        ], $this->get(route('front.courses.category', $category->id).'?q='.str_repeat('q', 101).'&language=xx'));
    }
}
