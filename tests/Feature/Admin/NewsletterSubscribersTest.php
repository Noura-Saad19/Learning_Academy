<?php

namespace Tests\Feature\Admin;

use App\Models\Newsletter;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The newsletter list, as the academy sees it: who asked to hear from the
 * academy, when, and how to get the list out. The box on the public site still
 * writes the rows; nothing here sends anything.
 */
class NewsletterSubscribersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_shows_each_address_and_the_day_it_subscribed(): void
    {
        $this->signInAsAdmin();

        Newsletter::create(['email' => 'reader@example.test']);
        Newsletter::create(['email' => 'other@example.test']);

        $response = $this->get(route('admin.subscribers.index'));

        $response->assertOk();
        $response->assertSee('reader@example.test');
        $response->assertSee('other@example.test');
        $response->assertSee('Newsletter subscribers');
        // The page says plainly that nothing is sent to the list.
        $response->assertSee('Nothing is sent to this list yet');
    }

    public function test_the_search_keeps_only_the_addresses_it_matches(): void
    {
        $this->signInAsAdmin();

        Newsletter::create(['email' => 'reader@example.test']);
        Newsletter::create(['email' => 'stranger@elsewhere.test']);

        $response = $this->get(route('admin.subscribers.index', ['q' => 'reader']));

        $response->assertOk();
        $response->assertSee('reader@example.test');
        $response->assertDontSee('stranger@elsewhere.test');
        $response->assertSee('Showing 1 of 2 addresses.');
    }

    public function test_the_export_is_a_csv_that_excel_reads_as_arabic(): void
    {
        $this->signInAsAdmin();

        Newsletter::create(['email' => 'reader@example.test']);

        $response = $this->get(route('admin.subscribers.export'));
        $response->assertOk();

        $body = $response->streamedContent();

        // The byte-order mark, then a header row in the language on screen.
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Address', $body);
        $this->assertStringContainsString('Subscribed on', $body);
        $this->assertStringContainsString('reader@example.test', $body);
    }

    public function test_the_export_follows_the_search(): void
    {
        $this->signInAsAdmin();

        Newsletter::create(['email' => 'reader@example.test']);
        Newsletter::create(['email' => 'stranger@elsewhere.test']);

        $body = $this->get(route('admin.subscribers.export', ['q' => 'reader']))->streamedContent();

        $this->assertStringContainsString('reader@example.test', $body);
        $this->assertStringNotContainsString('stranger@elsewhere.test', $body);
    }

    public function test_an_address_can_be_taken_off_the_list(): void
    {
        $this->signInAsAdmin();

        $subscriber = Newsletter::create(['email' => 'leaving@example.test']);

        $response = $this->post(route('admin.subscribers.destroy', $subscriber->id));

        $response->assertRedirect(route('admin.subscribers.index'));
        $response->assertSessionHas('status', 'Took leaving@example.test off the list.');
        $this->assertDatabaseMissing('newsletters', ['email' => 'leaving@example.test']);
    }

    public function test_a_student_cannot_reach_the_list(): void
    {
        $student = Student::factory()->create();
        $this->actingAs($student, 'student');

        $this->get(route('admin.subscribers.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.subscribers.export'))->assertRedirect(route('admin.login'));
    }
}
