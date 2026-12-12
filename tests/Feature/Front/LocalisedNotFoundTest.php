<?php

namespace Tests\Feature\Front;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalisedNotFoundTest extends TestCase
{
    use RefreshDatabase;

    /**
     * An address that matches no route never starts a session, so the language
     * the visitor chose is only on the browser. The 404 has to read it there
     * and answer in that language instead of the default one.
     */
    public function test_an_unknown_address_answers_in_the_language_the_visitor_chose(): void
    {
        $this->withUnencryptedCookie('locale', 'ar')
            ->get('/no-such-address')
            ->assertNotFound()
            ->assertSee('لم نتمكن من العثور على تلك الصفحة');
    }

    public function test_an_unknown_address_stays_in_english_without_a_choice(): void
    {
        $this->get('/no-such-address')
            ->assertNotFound()
            ->assertSee('We could not find that page');
    }
}
