<?php

namespace Tests\Feature\Payments;

use App\Models\Student;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * The number Paymob is given.
 *
 * Paymob refuses an intention without a billing phone number. The student's own
 * number is what goes in; an account that has none falls back to the academy's,
 * so an older account can still pay.
 */
class BillingPhoneTest extends PaymentScenario
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paymob.secret_key' => 'sk_test_key',
            'services.paymob.public_key' => 'pk_test_key',
            'services.paymob.integration_id' => '1234',
            'services.paymob.billing_phone' => null,
        ]);

        Http::fake(['accept.paymob.com/*' => Http::response(['id' => 'int_1', 'client_secret' => 'csk'], 201)]);
    }

    public function test_the_intention_uses_the_students_own_number(): void
    {
        Mail::fake();

        $student = $this->student('Mona Ibrahim');
        $student->forceFill(['phone' => '01098765432'])->save();

        $payment = $this->requestPlace($student, $this->course());

        $this->post($this->payPostUrl($payment))->assertRedirect();

        Http::assertSent(function ($request) {
            return $request['billing_data']['phone_number'] === '01098765432';
        });
    }

    public function test_an_account_without_a_number_falls_back_to_the_academy(): void
    {
        Mail::fake();

        $student = Student::factory()->create([
            'name' => 'Old Student',
            'email' => 'old@example.com',
            'phone' => null,
            'email_verified_at' => now(),
        ]);

        $payment = $this->requestPlace($student, $this->course());

        $this->post($this->payPostUrl($payment))->assertRedirect();

        // the academy's number from the settings, which is what a site with no
        // configured billing phone has always used
        Http::assertSent(function ($request) {
            return $request['billing_data']['phone_number'] === '012025325665';
        });
    }

    public function test_the_configured_number_beats_the_academy_number(): void
    {
        Mail::fake();

        config(['services.paymob.billing_phone' => '01000000001']);

        $student = Student::factory()->create(['phone' => null, 'email_verified_at' => now()]);
        $payment = $this->requestPlace($student, $this->course());

        $this->post($this->payPostUrl($payment))->assertRedirect();

        Http::assertSent(function ($request) {
            return $request['billing_data']['phone_number'] === '01000000001';
        });
    }
}
