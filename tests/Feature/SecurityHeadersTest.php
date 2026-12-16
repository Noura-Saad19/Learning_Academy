<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The headers every answer carries, and the cookie the session rides on.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_every_page_carries_the_security_headers(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $policy = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);
        $this->assertStringContainsString("form-action 'self'", $policy);
        // Nothing in the policy is a wildcard.
        $this->assertStringNotContainsString('*', $policy);
    }

    public function test_an_error_page_carries_them_too(): void
    {
        $this->get('/a-page-that-does-not-exist')
            ->assertNotFound()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_the_session_cookie_is_secure_http_only_and_lax(): void
    {
        $response = $this->get('/')->assertOk();

        $name = config('session.cookie');
        $cookie = null;

        foreach ($response->headers->getCookies() as $candidate) {
            if ($candidate->getName() === $name) {
                $cookie = $candidate;
            }
        }

        $this->assertNotNull($cookie, 'the session cookie was set');
        $this->assertTrue($cookie->isSecure(), 'the session cookie is Secure');
        $this->assertTrue($cookie->isHttpOnly(), 'the session cookie is HttpOnly');
        $this->assertSame('lax', $cookie->getSameSite());
    }
}
