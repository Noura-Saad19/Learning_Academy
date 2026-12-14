<?php

namespace Tests\Feature\Payments;

use App\Mail\EnrollmentSubmitted;
use App\Models\Admin;
use App\Models\Setting;
use App\Support\PaymentRules;
use Illuminate\Support\Facades\Mail;

/**
 * The payment rules the academy sets on the dashboard.
 *
 * They used to be three values in a configuration file, so changing how long a
 * place is held meant editing the code and deploying it. They are a settings
 * row now, and this proves the row is what the payment page and the seat hold
 * actually use, with the configured values still behind it for a site that has
 * never saved any.
 */
class PaymentRulesSettingsTest extends PaymentScenario
{
    /**
     * Save the three rules the way the settings page does.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function saveRules(array $overrides = []): void
    {
        $settings = Setting::first();

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->post(route('admin.settings.academy.update'), array_merge([
                'name' => $settings->name,
                'city' => $settings->city,
                'address' => $settings->address,
                'phone' => $settings->phone,
                'work_hours' => $settings->work_hours,
                'email' => $settings->email,
                'map' => $settings->map,
                'fb' => $settings->fb,
                'twitter' => $settings->twitter,
                'insta' => $settings->insta,
                'currency' => 'EGP',
                'seat_hold_hours' => 48,
                'link_hours' => 72,
                'lesson_video_max_mb' => 64,
                'lesson_file_max_mb' => 16,
                'lesson_file_extensions' => 'pdf, docx',
            ], $overrides))
            ->assertSessionHasNoErrors();

        auth('admin')->logout();
    }

    /**
     * The window a payment was written with, to the minute: a request made a
     * moment ago has not been alive for a whole number of hours yet, so the
     * hour is compared with the moment it is due rather than counted down.
     */
    private function assertDueInHours(int $hours, $moment): void
    {
        $this->assertNotNull($moment, 'The payment was given no window at all.');

        $due = now()->addHours($hours);

        $this->assertTrue(
            $moment->between($due->copy()->subMinutes(2), $due->copy()->addMinutes(2)),
            'Expected '.$hours.' hours from now, got '.$moment
        );
    }

    public function test_the_rules_saved_here_change_the_payment_page_and_the_hold(): void
    {
        // The message is drawn here rather than caught, so the mailer is the
        // real one: phpunit.xml sends it to the array transport.
        $this->saveRules(['currency' => 'USD', 'seat_hold_hours' => 5, 'link_hours' => 2]);

        $student = $this->student();
        $course = $this->course(['price' => 1500]);
        $payment = $this->requestPlace($student, $course);

        // the windows the request was written with
        $this->assertSame('USD', $payment->currency);
        $this->assertDueInHours(5, $payment->hold_expires_at);
        $this->assertDueInHours(2, $payment->pay_link_expires_at);

        // the payment page reads the currency from the same place
        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('1,500.00 USD')
            ->assertDontSee('EGP');

        // and the email says how long the link it carries keeps working
        $email = (new EnrollmentSubmitted($student, $course, $payment))->render();
        $this->assertStringContainsString(__('emails.submitted.pay_lifetime', ['hours' => 2]), $email);
    }

    public function test_a_row_that_never_saved_a_rule_uses_the_configured_one(): void
    {
        Mail::fake();

        // the seeded row is there, with the three columns empty
        $this->assertNull(Setting::first()->currency);

        config([
            'services.payments.currency' => 'USD',
            'services.payments.seat_hold_hours' => 12,
            'services.payments.link_hours' => 6,
        ]);

        $this->assertSame(
            ['currency' => 'USD', 'seat_hold_hours' => 12, 'link_hours' => 6, 'expiry_cap' => 3],
            PaymentRules::all()
        );

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->assertSame('USD', $payment->currency);
        $this->assertDueInHours(12, $payment->hold_expires_at);
        $this->assertDueInHours(6, $payment->pay_link_expires_at);
    }

    public function test_the_configured_rules_hold_when_the_settings_row_is_missing(): void
    {
        Mail::fake();

        Setting::query()->delete();

        config([
            'services.payments.currency' => 'USD',
            'services.payments.seat_hold_hours' => 9,
            'services.payments.link_hours' => 4,
        ]);

        $this->assertSame(
            ['currency' => 'USD', 'seat_hold_hours' => 9, 'link_hours' => 4, 'expiry_cap' => 3],
            PaymentRules::all()
        );

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->assertSame('USD', $payment->currency);
        $this->assertDueInHours(9, $payment->hold_expires_at);
        $this->assertDueInHours(4, $payment->pay_link_expires_at);
    }

    public function test_no_hold_at_all_is_a_rule_the_page_can_set(): void
    {
        Mail::fake();

        $this->saveRules(['seat_hold_hours' => 0]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->assertNull($payment->hold_expires_at);
        $this->assertFalse($payment->holdIsActive());
    }
}
