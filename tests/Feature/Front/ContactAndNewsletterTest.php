<?php

namespace Tests\Feature\Front;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactAndNewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_visitor_sends_a_contact_message(): void
    {
        $response = $this->from(route('front.contact'))->post(route('front.message.contact'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'subject' => 'Course question',
            'message' => 'Is the PHP course still open?',
        ]);

        $response->assertRedirect(route('front.contact'));
        $this->assertDatabaseHas('messages', [
            'email' => 'mona@example.com',
            'subject' => 'Course question',
        ]);
    }

    public function test_a_contact_message_needs_a_name_an_email_and_a_body(): void
    {
        $response = $this->post(route('front.message.contact'), [
            'name' => '',
            'email' => 'not-an-email',
            'message' => '',
        ]);

        $response->assertSessionHasErrorsIn('front', ['name', 'email', 'message']);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_a_contact_subject_is_optional(): void
    {
        $this->post(route('front.message.contact'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'message' => 'Just saying hello.',
        ]);

        $this->assertDatabaseHas('messages', ['email' => 'mona@example.com', 'subject' => null]);
    }

    public function test_a_visitor_subscribes_to_the_newsletter(): void
    {
        $response = $this->from(route('front.homepage'))
            ->post(route('front.message.newsletter'), ['email' => 'mona@example.com']);

        $response->assertRedirect(route('front.homepage'));
        $this->assertDatabaseHas('newsletters', ['email' => 'mona@example.com']);
    }

    public function test_a_newsletter_subscription_needs_a_valid_email(): void
    {
        $response = $this->post(route('front.message.newsletter'), ['email' => 'not-an-email']);

        $response->assertSessionHasErrorsIn('front', 'email');
        $this->assertDatabaseCount('newsletters', 0);
    }
}
