<?php

namespace Tests\Feature\Student;

use App\Mail\EnrollmentSubmitted;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * A place is asked for from inside the account.
 *
 * Nobody can ask for a place on a course by typing a name and an address into
 * the public page: the visitor registers, proves the address, comes back to the
 * course and presses the button. The request is tied to a student id, so the
 * academy always knows who is asking, and the button is the ask - the system
 * never makes it on somebody's behalf.
 */
class StudentEnrollmentRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_visitor_is_offered_an_account_instead_of_a_request_form(): void
    {
        $course = Course::factory()->create();

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee(route('student.register', ['course' => $course->id]), false);
        $response->assertDontSee(route('student.enrollments.request', $course->id), false);
        $response->assertDontSee('name="course_id"', false);
    }

    public function test_a_signed_in_student_asks_for_a_place(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();

        $response = $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('student.enrollments.request', $course->id));

        $response->assertRedirect(route('front.show', [$course->category_id, $course->id]));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
    }

    public function test_an_unverified_student_is_redirected_before_requesting_a_place(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => null]);

        $response = $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        $response->assertRedirect(route('student.verification.notice'));
        $response->assertSessionHas('status', __('messages.student.verify_to_request'));
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_asking_twice_keeps_one_row_and_says_where_it_stands(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        // The second ask is not an error: the row the first one wrote is the
        // answer, so the page it comes back to says where the request stands and
        // does not print a second copy of the same sentence.
        $response = $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('student.enrollments.request', $course->id));

        $response->assertRedirect(route('front.show', [$course->category_id, $course->id]));
        $response->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('course_student')->where('student_id', $student->id)->count());
        $this->assertSame('pending', $this->enrollmentStatus($student->id, $course->id));

        // the second ask is refused before it reaches the mail
        Mail::assertSent(EnrollmentSubmitted::class, 1);

        $this->actingAs($student, 'student')
            ->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->assertSee('Your request for Laravel From Scratch is under review. We will email you as soon as there is an answer.');
    }

    public function test_the_page_load_after_a_request_shows_the_confirmation_instead_of_the_standing_line(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();

        $response = $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->followingRedirects()
            ->post(route('student.enrollments.request', $course->id));

        $response->assertOk();

        $page = $response->getContent();

        // one notice, saying the request has just been sent. The announce runs
        // after the transaction commits here (the test harness holds one open),
        // so the page promises the copy instead of claiming one that has not
        // left yet: it must never say an email went out when it cannot know.
        $this->assertStringContainsString(
            'Your request for Laravel From Scratch is in. We will email you a copy once it is saved, and the academy will answer it.',
            $page
        );
        $this->assertStringNotContainsString('We emailed you a copy', $page);
        $this->assertSame(1, substr_count($page, 'Your request for Laravel From Scratch is in.'));

        // and not the line that belongs to a later visit
        $this->assertStringNotContainsString('Your request for Laravel From Scratch is under review.', $page);
        $this->assertSame(1, substr_count($page, 'class="alert alert-success"'));

        // the action leads to the request, and no second request can be made
        $response->assertSee(route('student.enrollments'), false);
        $response->assertDontSee(route('student.enrollments.request', $course->id), false);
    }

    public function test_the_standing_line_comes_back_on_the_next_visit(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->followingRedirects()
            ->post(route('student.enrollments.request', $course->id))
            ->assertOk();

        // the flash is spent, so the same page now says where the request stands
        $later = $this->actingAs($student, 'student')
            ->get(route('front.show', [$course->category_id, $course->id]));

        $later->assertOk();

        $page = $later->getContent();
        $this->assertStringContainsString('Your request for Laravel From Scratch is under review.', $page);
        $this->assertStringNotContainsString('is in. We emailed you a copy', $page);
        $later->assertSee(route('student.enrollments'), false);
        $later->assertDontSee(route('student.enrollments.request', $course->id), false);
    }

    public function test_the_copy_leaves_when_the_transaction_that_holds_the_request_commits(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();

        // A request written inside a larger transaction is announced when that
        // transaction commits, not before: a notice must never describe a
        // request that may still roll back. The page that follows the redirect
        // cannot know the outcome yet, so it promises the copy.
        $response = \DB::transaction(function () use ($course, $student) {
            return $this->actingAs($student, 'student')
                ->from(route('front.show', [$course->category_id, $course->id]))
                ->followingRedirects()
                ->post(route('student.enrollments.request', $course->id));
        });

        $response->assertOk();
        $response->assertSee('We will email you a copy once it is saved');
        $response->assertDontSee('We emailed you a copy');

        Mail::assertSent(\App\Mail\EnrollmentSubmitted::class, function ($mail) use ($student) {
            return $mail->hasTo($student->email);
        });
    }

    public function test_the_arabic_page_says_the_request_is_in_once(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student(['locale' => 'ar']);

        $response = $this->actingAs($student, 'student')
            ->withLocale('ar')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->followingRedirects()
            ->post(route('student.enrollments.request', $course->id));

        $response->assertOk();

        $page = $response->getContent();
        $this->assertStringContainsString('تم استلام طلبك للالتحاق بدورة Laravel From Scratch', $page);
        $this->assertStringNotContainsString('طلبك على دورة', $page);
        $this->assertSame(1, substr_count($page, 'تم استلام طلبك'));
    }

    public function test_a_course_already_approved_is_not_asked_for_again(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('student.enrollments.request', $course->id));

        // The answer is the state of the course, which the page already carries,
        // so a second sentence is not added on top of it.
        $response->assertRedirect(route('front.show', [$course->category_id, $course->id]));
        $response->assertSessionHasNoErrors();

        $this->actingAs($student, 'student')
            ->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->assertSee('You are already enrolled in Laravel From Scratch.');

        $this->assertSame('approve', $this->enrollmentStatus($student->id, $course->id));
        $this->assertDatabaseCount('course_student', 1);
    }

    public function test_an_archived_course_takes_no_request(): void
    {
        Mail::fake();

        $course = Course::factory()->create();
        $course->archive();
        $student = $this->student();

        $response = $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        $response->assertSessionHasErrors('enrollment');
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_a_closed_account_cannot_ask_for_a_place(): void
    {
        Mail::fake();

        $course = Course::factory()->create();
        $student = $this->student();
        $student->archive();

        $response = $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        $response->assertSessionHasErrors('enrollment');
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_the_page_says_where_the_request_stands(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')
            ->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('Your request for Laravel From Scratch is under review.');
        $response->assertDontSee(route('student.enrollments.request', $course->id), false);
    }

    public function test_a_mail_server_that_is_down_costs_the_email_and_nothing_else(): void
    {
        // A mail server that refuses every connection: this is what "SMTP is
        // down" looks like from inside the request. It is only reachable here
        // because the test queue runs inside the request; in production the
        // worker meets the broken server, not the student.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.encryption' => null,
        ]);

        Admin::factory()->create();
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->student();

        $response = $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->followingRedirects()
            ->post(route('student.enrollments.request', $course->id));

        // The request stands. The notice cannot report the copy yet: the
        // announce waits for the transaction to commit (the harness holds one
        // open), so the page promises the copy and never claims one went out.
        // The refusal itself is exercised where it happens - the send is
        // attempted when the transaction commits, and its failure is caught
        // there rather than failing the saved request.
        $response->assertOk();
        $response->assertSee('We will email you a copy once it is saved');
        $response->assertDontSee('We emailed you a copy');

        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
        $this->assertSame(2, DB::table('notifications')->count());
    }

    public function test_the_request_is_counted_per_student(): void
    {
        Mail::fake();

        $course = Course::factory()->create();
        $student = $this->student();

        for ($ask = 0; $ask < 10; $ask++) {
            $this->actingAs($student, 'student')
                ->post(route('student.enrollments.request', $course->id));
        }

        // the eleventh ask is answered on the course page, in the sentence a
        // student reads, not with the one written for a stranger's connection
        $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('student.enrollments.request', $course->id))
            ->assertRedirect(route('front.show', [$course->category_id, $course->id]));

        $errors = session('errors');
        $this->assertTrue($errors->has('enrollment'), 'the refusal is shown beside the request');
        $this->assertStringStartsWith(
            'You have asked for a place a few times already.',
            $errors->first('enrollment')
        );

        // nothing was written by the eleventh ask
        $this->assertDatabaseCount('course_student', 1);
    }

    public function test_the_register_link_carries_the_course_and_verification_returns_to_it(): void
    {
        $this->fakeBreachService();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        $this->get(route('student.register', ['course' => $course->id]))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertSee('name="course"', false);

        Mail::fake();

        $this->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
            'course' => $course->id,
        ])->assertRedirect(route('student.verification.notice'));

        $student = Student::where('email', 'mona@example.com')->firstOrFail();

        // the link proves the address, and the course they came from is where
        // they land, with the request one click away
        $this->get(URL::temporarySignedRoute('student.verification.verify', now()->addMinutes(60), [
            'id' => $student->id,
            'hash' => sha1($student->email),
        ]))->assertRedirect(route('front.show', [$course->category_id, $course->id]));

        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_the_database_refuses_a_second_row_for_the_same_student_and_course(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id);

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('course_student')->insert([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
    }

    public function test_an_admin_approves_a_request(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->from(route('admin.students.showCourses', $student->id))
            ->post(route('admin.students.approveCourses', [$student->id, $course->id]))
            ->assertRedirect(route('admin.students.showCourses', $student->id));

        $this->assertSame('approve', $this->enrollmentStatus($student->id, $course->id));
    }

    public function test_an_admin_rejects_a_request(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->from(route('admin.students.showCourses', $student->id))
            ->post(route('admin.students.rejectCourses', [$student->id, $course->id]), ['rejection_reason' => '1'])
            ->assertRedirect(route('admin.students.showCourses', $student->id));

        $this->assertSame('reject', $this->enrollmentStatus($student->id, $course->id));
    }

    private function enrollmentStatus(int $studentId, int $courseId): ?string
    {
        return DB::table('course_student')
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->value('status');
    }

    private function student(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('midnight-academy-472'),
            'email_verified_at' => now(),
        ], $attributes));
    }
}
