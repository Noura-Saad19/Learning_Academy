<?php

namespace Tests\Feature\Front;

use App\Models\Newsletter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The two forms anyone can post to: the contact form and the newsletter box.
 * Each is counted per connection, and the answer to a visitor who has used
 * their allowance up is a message rather than a raw 429 page.
 *
 * The enrolment form used to be the third. A place is asked for from inside a
 * student account now, so the guards that only existed for that form - the
 * sealed timestamp and the hidden field - are gone with it.
 */
class PublicFormGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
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
        $response->assertSessionHasErrorsIn('front', 'form');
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

}
