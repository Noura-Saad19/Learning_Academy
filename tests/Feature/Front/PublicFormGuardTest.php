<?php

namespace Tests\Feature\Front;

use App\Models\Course;
use App\Models\Newsletter;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The three forms anyone can post to: the enrolment form, the contact form and
 * the newsletter box. Each is counted per connection, the enrolment form also
 * checks that a person filled it in, and a mail outage no longer loses a saved
 * request.
 */
class PublicFormGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_course_page_hands_out_a_form_token_and_a_hidden_field(): void
    {
        $course = Course::factory()->create();

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('name="form_token"', false);
        $response->assertSee('name="website"', false);
    }

    public function test_a_post_that_never_loaded_the_page_is_refused(): void
    {
        $course = Course::factory()->create();

        $response = $this->post(route('front.message.enroll'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
        ]);

        $response->assertSessionHasErrors('enrollment');
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_a_post_that_comes_back_too_soon_is_refused(): void
    {
        $course = Course::factory()->create();

        $this->post(route('front.message.enroll'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
            'form_token' => $this->enrolFormToken(0),
        ])->assertSessionHasErrors('enrollment');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_a_form_that_was_left_open_for_a_day_is_refused(): void
    {
        $course = Course::factory()->create();

        $this->post(route('front.message.enroll'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
            'form_token' => $this->enrolFormToken(60 * 60 * 25),
        ])->assertSessionHasErrors('enrollment');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_a_script_that_fills_the_hidden_field_saves_nothing_but_is_answered(): void
    {
        Mail::fake();
        $course = Course::factory()->create();

        $response = $this->postJson(route('front.message.enroll'), [
            'name' => 'Mona Ibrahim',
            'email' => 'bot@example.com',
            'course_id' => $course->id,
            'website' => 'https://spam.example',
            'form_token' => $this->enrolFormToken(),
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('course_student', 0);
        Mail::assertNothingSent();
    }

    public function test_a_form_filled_in_by_a_person_goes_through(): void
    {
        Mail::fake();
        $course = Course::factory()->create();

        $this->postJson(route('front.message.enroll'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
            'website' => '',
            'form_token' => $this->enrolFormToken(),
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('students', ['email' => 'mona@example.com']);
    }

    public function test_a_mail_outage_does_not_lose_the_request(): void
    {
        Log::spy();
        $this->mailIsDown();
        $course = Course::factory()->create();

        $response = $this->postJson(route('front.message.enroll'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
            'form_token' => $this->enrolFormToken(),
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $this->assertStringContainsString('could not email you a copy', $response->json('message'));

        // the request itself stands
        $student = Student::where('email', 'mona@example.com')->firstOrFail();
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);

        Log::shouldHaveReceived('error')->once();
    }

    public function test_a_mail_outage_tells_a_visitor_without_javascript_that_the_request_was_saved(): void
    {
        $this->mailIsDown();
        $course = Course::factory()->create();

        $response = $this->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('front.message.enroll'), [
                'name' => 'Mona Ibrahim',
                'email' => 'mona@example.com',
                'course_id' => $course->id,
                'form_token' => $this->enrolFormToken(),
            ]);

        $response->assertRedirect(route('front.show', [$course->category_id, $course->id]));
        $this->assertStringContainsString('could not email you a copy', session('status'));
        $this->assertDatabaseHas('students', ['email' => 'mona@example.com']);
    }

    public function test_the_enrolment_form_is_rate_limited_and_says_so(): void
    {
        Mail::fake();
        $course = Course::factory()->create();

        for ($visitor = 0; $visitor < 10; $visitor++) {
            $this->postJson(route('front.message.enroll'), [
                'name' => 'Visitor',
                'email' => 'visitor'.$visitor.'@example.com',
                'course_id' => $course->id,
                'form_token' => $this->enrolFormToken(),
            ])->assertOk();
        }

        $response = $this->postJson(route('front.message.enroll'), [
            'name' => 'Visitor',
            'email' => 'visitor-eleven@example.com',
            'course_id' => $course->id,
            'form_token' => $this->enrolFormToken(),
        ]);

        $response->assertStatus(429);
        $response->assertJson(['ok' => false]);
        $this->assertStringContainsString('Too many requests', $response->json('message'));
        $this->assertDatabaseMissing('students', ['email' => 'visitor-eleven@example.com']);
    }

    public function test_the_contact_form_is_rate_limited_with_a_redirect_and_a_message(): void
    {
        for ($message = 0; $message < 5; $message++) {
            $this->post(route('front.message.contact'), [
                'name' => 'Mona',
                'email' => 'mona@example.com',
                'message' => 'Question '.$message,
            ])->assertRedirect();
        }

        $response = $this->from(route('front.contact'))->post(route('front.message.contact'), [
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'message' => 'One more',
        ]);

        $response->assertRedirect(route('front.contact'));
        $response->assertSessionHasErrors('form');
        $this->assertDatabaseCount('messages', 5);
    }

    public function test_the_newsletter_box_is_rate_limited(): void
    {
        for ($address = 0; $address < 5; $address++) {
            $this->postJson(route('front.message.newsletter'), [
                'email' => 'reader'.$address.'@example.com',
            ])->assertOk();
        }

        $this->postJson(route('front.message.newsletter'), ['email' => 'reader-five@example.com'])
            ->assertStatus(429)
            ->assertJson(['ok' => false]);
    }

    public function test_the_newsletter_stores_an_address_once(): void
    {
        $first = $this->postJson(route('front.message.newsletter'), ['email' => 'mona@example.com']);
        $first->assertOk();
        $first->assertJson(['ok' => true, 'message' => 'Thanks, you are on the list.']);

        // the same address, typed with a capital letter
        $second = $this->postJson(route('front.message.newsletter'), ['email' => 'Mona@Example.com']);
        $second->assertOk();
        $second->assertJson(['ok' => true, 'message' => 'You are already on the list.']);

        $this->assertDatabaseCount('newsletters', 1);
        $this->assertDatabaseHas('newsletters', ['email' => 'mona@example.com']);
    }

    public function test_the_database_refuses_a_second_row_for_the_same_address(): void
    {
        Newsletter::create(['email' => 'mona@example.com']);

        $this->expectException(QueryException::class);

        DB::table('newsletters')->insert(['email' => 'mona@example.com']);
    }

    /**
     * A mail server that is down: every send throws, the way a real outage
     * does once the connection is refused.
     */
    private function mailIsDown(): void
    {
        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andThrow(new \RuntimeException('the mail server is down'));
    }
}
