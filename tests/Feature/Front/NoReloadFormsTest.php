<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The search and the forms on the public pages answer in place instead of
 * reloading the page (public/front/js/search-ajax.js and form-ajax.js).
 *
 * The markup these tests read is what those two scripts hook on to: the block a
 * search replaces, the notice that speaks when something fails, and the forms
 * that answer without leaving the page. The scripts themselves are checked in a
 * browser; here the page only has to hand them what they look for.
 */
class NoReloadFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_category_page_hands_the_search_to_the_script(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.category', $category->id));

        $response->assertOk();
        $response->assertSee('front/js/search-ajax.js', false);
        $response->assertSee('id="course-search-form"', false);
        $response->assertSee('data-search-category="'.$category->id.'"', false);
        $response->assertSee('id="course-results"', false);
        $response->assertSee('data-search-ajax', false);
        $response->assertSee('data-search-form="course-search-form"', false);
        $response->assertSee('data-search-input="course-search-input"', false);
        $response->assertSee('data-search-button="course-search-button"', false);
        $response->assertSee('data-search-notice="course-search-notice"', false);
        $response->assertSee('data-search-clear="course-clear-filters"', false);
    }

    public function test_a_search_that_fails_says_so_in_a_polite_live_region(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.category', $category->id));

        $response->assertSee('id="course-search-notice"', false);
        $response->assertSee('role="status"', false);
        $response->assertSee('aria-live="polite"', false);
        $response->assertSee('data-msg-failed="The search didn&#39;t go through. Try again."', false);

        // the notice holds no text until something fails
        $this->assertStringNotContainsString(
            'data-msg-failed="The search didn&#39;t go through. Try again.">The search',
            $response->getContent()
        );
    }

    public function test_the_results_block_holds_what_a_search_replaces(): void
    {
        $category = Category::factory()->create();
        $this->courseIn($category, 'Laravel From Scratch');
        $this->courseIn($category, 'Advanced PHP');

        $response = $this->get(route('front.category', ['id' => $category->id, 'q' => 'laravel']));

        $response->assertOk();

        // the swapped block is the only thing a search sends back, so the course
        // it matched has to be inside it
        $content = $response->getContent();
        $start = strpos($content, 'id="course-results"');

        $this->assertNotFalse($start, 'the results block is missing');
        $this->assertStringContainsString('Laravel From Scratch', substr($content, $start));
        $this->assertStringNotContainsString('Advanced PHP', substr($content, $start));
    }

    public function test_the_clear_link_is_only_offered_while_a_filter_is_on(): void
    {
        $category = Category::factory()->create();

        $plain = $this->get(route('front.category', $category->id))->assertOk();
        $this->assertMatchesRegularExpression('/id="course-clear-filters"\s+hidden/', $plain->getContent());

        $filtered = $this->get(route('front.category', ['id' => $category->id, 'q' => 'laravel']))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/id="course-clear-filters"\s+hidden/', $filtered->getContent());
    }

    public function test_every_form_that_posts_hands_itself_to_the_script(): void
    {
        $category = Category::factory()->create();
        $course = Course::factory()->create(['category_id' => $category->id]);

        $pages = [
            route('front.homepage') => 'newsletter-notice',
            route('front.contact') => 'contact-notice',
            route('front.show', [$course->category_id, $course->id]) => 'enroll-notice',
        ];

        foreach ($pages as $page => $notice) {
            $response = $this->get($page)->assertOk();

            $response->assertSee('front/js/form-ajax.js', false);
            $response->assertSee('data-ajax-form', false);
            $response->assertSee('data-ajax-notice="'.$notice.'"', false);
            $response->assertSee('id="'.$notice.'"', false);
            $response->assertSee('role="status"', false);
            $response->assertSee('aria-live="polite"', false);
        }
    }

    public function test_a_contact_message_asked_for_with_json_answers_with_json(): void
    {
        $response = $this->postJson(route('front.message.contact'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'subject' => 'Course question',
            'message' => 'Is the PHP course still open?',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $this->assertDatabaseHas('messages', ['email' => 'mona@example.com']);
    }

    public function test_a_newsletter_subscription_asked_for_with_json_answers_with_json(): void
    {
        $response = $this->postJson(route('front.message.newsletter'), ['email' => 'mona@example.com']);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $this->assertDatabaseHas('newsletters', ['email' => 'mona@example.com']);
    }

    public function test_a_refused_post_answers_with_the_field_errors(): void
    {
        $response = $this->postJson(route('front.message.newsletter'), ['email' => 'not-an-email']);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('newsletters', 0);
    }

    public function test_an_enrolment_asked_for_with_json_answers_with_json(): void
    {
        $course = Course::factory()->create();

        $response = $this->postJson(route('front.message.enroll'), [
            'form_token' => $this->enrolFormToken(),
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'course_id' => $course->id,
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $this->assertDatabaseHas('course_student', ['course_id' => $course->id]);
    }

    public function test_cancelling_a_request_asked_for_with_json_answers_with_json(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')
            ->postJson(route('student.enrollments.cancel', $course->id));

        $response->assertOk();
        $response->assertJson([
            'ok' => true,
            'message' => 'Your request for Laravel From Scratch was cancelled.',
        ]);
        $this->assertDatabaseMissing('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_a_refused_cancel_answers_with_json_instead_of_a_redirect(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->actingAs($student, 'student')
            ->postJson(route('student.enrollments.cancel', $course->id));

        $response->assertStatus(422);
        $response->assertJson(['ok' => false]);
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_the_cancel_button_still_confirms_without_javascript(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee("onsubmit=\"return confirm('Cancel this request?');\"", false);
        $response->assertSee('data-ajax-remove="tr"', false);
        $response->assertSee('id="enrollment-notice"', false);
        $response->assertSee('id="enrollments-empty"', false);
    }

    public function test_the_contact_form_labels_every_field_and_marks_the_required_ones(): void
    {
        $response = $this->get(route('front.contact'))->assertOk();
        $content = $response->getContent();

        // a label above every field, in the order name, email, subject, message
        $positions = [];

        foreach (['name', 'email', 'subject', 'message'] as $field) {
            $positions[$field] = strpos($content, '<label for="'.$field.'">');
            $this->assertNotFalse($positions[$field], 'no label for the '.$field.' field');
        }

        $this->assertTrue($positions['name'] < $positions['email'], 'name should come before email');
        $this->assertTrue($positions['email'] < $positions['subject'], 'email should come before subject');
        $this->assertTrue($positions['subject'] < $positions['message'], 'subject should come before message');

        // the three the server requires carry a star, and the one it does not
        // says so rather than looking required
        $response->assertSee('<label for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>', false);
        $response->assertSee('<label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>', false);
        $response->assertSee('<label for="message">Message <span class="text-danger" aria-hidden="true">*</span></label>', false);
        $response->assertSee('Subject <span class="text-muted">(optional)</span>', false);
        $response->assertSee('Fields marked <span class="text-danger" aria-hidden="true">*</span> are required.', false);

        // a placeholder is no longer standing in for a label
        $response->assertDontSee('placeholder = \'Enter your name\'', false);
    }

    public function test_each_contact_field_has_somewhere_for_its_own_error(): void
    {
        $response = $this->get(route('front.contact'))->assertOk();

        foreach (['name', 'email', 'subject', 'message'] as $field) {
            $response->assertSee('id="'.$field.'-error"', false);
            $response->assertSee('data-error-for="'.$field.'"', false);
            $response->assertSee('aria-describedby="'.$field.'-error"', false);
        }

        $response->assertSee('data-msg-invalid="Please check the fields marked in red."', false);
    }

    public function test_a_refused_contact_message_keeps_what_was_typed_and_points_at_the_field(): void
    {
        $page = $this->followingRedirects()->from(route('front.contact'))->post(route('front.message.contact'), [
            'name' => 'Mona Ibrahim',
            'email' => 'not-an-email',
            'message' => 'Hello',
        ]);

        $page->assertOk();

        // what was typed is still there, and the field that is wrong is marked
        $page->assertSee('value="Mona Ibrahim"', false);
        $page->assertSee('is-invalid', false);

        // the message sits in that field's own box, not in a list on top
        $this->assertMatchesRegularExpression('/id="email-error" data-error-for="email">[^<]+</', $page->getContent());
    }

    private function courseIn(Category $category, string $name): Course
    {
        return Course::factory()->create([
            'category_id' => $category->id,
            'name' => $name,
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
}
