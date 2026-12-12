<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The smaller front-end defects the QA pass found: the 404 page, the answer to
 * an expired session, signing out, the course address, and the empty category.
 */
class FrontPageFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_404_page_looks_like_the_rest_of_the_site(): void
    {
        // the debug page is not what a visitor sees
        config(['app.debug' => false]);

        $response = $this->get('/no-such-page');

        $response->assertNotFound();
        $response->assertSee('We could not find that page');
        $response->assertSee('Back to the homepage');

        // the site chrome: the logo in the header, and the menu
        $response->assertSee('/uploads/settings/logo.png', false);
        $response->assertSee('Homepage');
    }

    public function test_a_dashboard_address_that_does_not_exist_stays_in_the_dashboard(): void
    {
        config(['app.debug' => false]);

        $response = $this->get('/dashboard/no-such-page');

        $response->assertNotFound();
        $response->assertSee('Back to the dashboard');
    }

    public function test_an_expired_session_answers_with_words_instead_of_a_token_mismatch(): void
    {
        // the test runner skips the token check; this makes it apply, which is
        // what a visitor whose session has expired runs into
        $this->app['env'] = 'local';

        $response = $this->from(route('front.contact'))->post(route('front.message.contact'), [
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'message' => 'Hello',
        ]);

        $response->assertRedirect(route('front.contact'));
        $response->assertSessionHasErrors('form');
        $this->assertStringContainsString('session expired', session('errors')->first('form'));
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_an_expired_session_answers_the_script_with_json(): void
    {
        $this->app['env'] = 'local';

        $response = $this->postJson(route('front.message.contact'), [
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'message' => 'Hello',
        ]);

        $response->assertStatus(419);
        $response->assertJson(['ok' => false]);
    }

    public function test_signing_out_is_a_post_and_a_get_does_nothing(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->get(route('student.logout'))
            ->assertStatus(405);

        $this->assertAuthenticatedAs($student, 'student');

        $this->actingAs($student, 'student')
            ->post(route('student.logout'))
            ->assertRedirect(route('student.login'));

        $this->assertGuest('student');
    }

    public function test_the_log_out_button_is_a_form_with_the_token(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('action="'.route('student.logout').'"', false);
        $response->assertSee('method="post"', false);
    }

    public function test_the_log_out_button_is_in_the_navbar_once_and_only_for_a_signed_in_student(): void
    {
        $student = $this->student();

        $signedIn = $this->actingAs($student, 'student')->get(route('student.enrollments'))->getContent();
        $this->assertSame(1, substr_count($signedIn, 'action="'.route('student.logout').'"'));
        $this->assertLessThan(strpos($signedIn, '</header>'), strpos($signedIn, route('student.logout')));

        $this->actingAs($student, 'student')->get(route('front.homepage'))
            ->assertSee('action="'.route('student.logout').'"', false);
    }

    public function test_a_visitor_who_is_not_signed_in_sees_no_log_out_button(): void
    {
        $this->get(route('front.homepage'))
            ->assertOk()
            ->assertDontSee(route('student.logout'), false)
            ->assertSee('Student Login');
    }

    public function test_a_course_address_that_names_the_wrong_category_moves_to_the_right_one(): void
    {
        $programming = Category::factory()->create();
        $design = Category::factory()->create();
        $course = Course::factory()->create(['category_id' => $programming->id]);

        $this->get(route('front.show', [$design->id, $course->id]))
            ->assertStatus(301)
            ->assertRedirect(route('front.show', [$programming->id, $course->id]));
    }

    public function test_a_course_address_that_names_its_own_category_is_shown(): void
    {
        $course = Course::factory()->create(['name' => 'PHP Basics']);

        $this->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->assertSee('PHP Basics');
    }

    public function test_an_empty_category_with_no_filters_says_the_true_thing(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.category', $category->id));

        $response->assertOk();
        $response->assertSee('No courses are published in this category yet.');
        $response->assertDontSee('No course matches these filters yet.');
    }

    public function test_an_empty_search_still_says_no_course_matches(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.category', ['id' => $category->id, 'q' => 'cooking']));

        $response->assertOk();
        $response->assertSee('No course matches these filters yet.');
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }
}
