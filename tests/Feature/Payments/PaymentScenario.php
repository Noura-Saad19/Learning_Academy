<?php

namespace Tests\Feature\Payments;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The ground the payment tests stand on: a course, a student, a request, and
 * the addresses that are only ever reached through a signed link.
 *
 * The gateway's secret is set here rather than in phpunit.xml, so a test can
 * sign a callback exactly the way Paymob says it does and prove that the
 * application checks it.
 */
abstract class PaymentScenario extends TestCase
{
    use RefreshDatabase;

    protected const HMAC_SECRET = 'test-hmac-secret';

    protected const PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();

        // A test says what the gateway is, so the suite answers the same on a
        // laptop with test keys in .env and on a fresh clone with none: the
        // empty .env is what a checkout looks like before anybody configures
        // Paymob, and a test that quietly needs keys is red there and green
        // here for no reason a reader can see.
        config([
            'services.paymob.mode' => 'test',
            'services.paymob.hmac_secret' => self::HMAC_SECRET,
            'services.paymob.secret_key' => 'sk_test_scenario',
            'services.paymob.public_key' => 'pk_test_scenario',
            'services.paymob.integration_id' => '1234',
            'services.paymob.billing_phone' => null,
        ]);
    }

    /**
     * A student who has proved their address, so they can ask for a place.
     */
    protected function student(string $name = 'Mona Ibrahim', string $email = 'mona@example.com'): Student
    {
        return Student::create([
            'name' => $name,
            'email' => $email,
            'speciality' => 'Backend',
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
        ]);
    }

    protected function course(array $attributes = []): Course
    {
        return Course::factory()->create(array_merge(['name' => 'Laravel From Scratch', 'price' => 1500], $attributes));
    }

    /**
     * Ask for a place the way a signed-in student does, and hand back the
     * payment that request created.
     */
    protected function requestPlace(Student $student, Course $course): Payment
    {
        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasNoErrors();

        $payment = Payment::where('student_id', $student->id)->where('course_id', $course->id)->first();

        $this->assertNotNull($payment, 'The request did not create a payment row.');

        return $payment;
    }

    protected function admin(): Admin
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    protected function enrollmentId(Student $student, Course $course): ?int
    {
        $id = DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    protected function requestStatus(Student $student, Course $course): ?string
    {
        return DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->value('status');
    }

    /**
     * The link the student gets in the email: signed, and expiring when the
     * payment row says it does.
     */
    protected function payUrl(Payment $payment): string
    {
        return URL::temporarySignedRoute('payments.show', $payment->pay_link_expires_at, ['payment' => $payment->id]);
    }

    protected function payPostUrl(Payment $payment): string
    {
        return URL::temporarySignedRoute('payments.pay', $payment->pay_link_expires_at, ['payment' => $payment->id]);
    }

    protected function simulateUrl(Payment $payment): string
    {
        return URL::temporarySignedRoute('payments.simulate', $payment->pay_link_expires_at, ['payment' => $payment->id]);
    }

    protected function couponUrl(Payment $payment): string
    {
        return URL::temporarySignedRoute('payments.coupon.apply', $payment->pay_link_expires_at, ['payment' => $payment->id]);
    }

    protected function couponRemoveUrl(Payment $payment): string
    {
        return URL::temporarySignedRoute('payments.coupon.remove', $payment->pay_link_expires_at, ['payment' => $payment->id]);
    }

    /**
     * A transaction callback body, shaped the way Paymob sends one.
     */
    protected function transaction(array $overrides = []): array
    {
        return array_merge([
            'id' => 987654,
            'amount_cents' => 150000,
            'created_at' => '2026-12-13T10:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => false,
            'has_parent_transaction' => false,
            'integration_id' => 1234,
            'is_3d_secure' => true,
            'is_auth' => false,
            'is_capture' => false,
            'is_refunded' => false,
            'is_standalone_payment' => true,
            'is_voided' => false,
            'order' => ['id' => 555, 'merchant_order_id' => 'payment-1'],
            'owner' => 42,
            'pending' => false,
            'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
            'success' => true,
        ], $overrides);
    }

    /**
     * The string Paymob signs, written out here field by field in the order the
     * documentation gives them. It is deliberately not read from the gateway
     * class: a test that asked the code what order it uses would agree with the
     * code whatever the code did.
     *
     * https://developers.paymob.com/paymob-docs/developers/webhook-callbacks-and-hmac/hmac/hmac-transaction-callback
     */
    protected function signable(array $obj): string
    {
        $values = [
            $obj['amount_cents'],
            $obj['created_at'],
            $obj['currency'],
            $this->signed($obj['error_occured']),
            $this->signed($obj['has_parent_transaction']),
            $obj['id'],
            $obj['integration_id'],
            $this->signed($obj['is_3d_secure']),
            $this->signed($obj['is_auth']),
            $this->signed($obj['is_capture']),
            $this->signed($obj['is_refunded']),
            $this->signed($obj['is_standalone_payment']),
            $this->signed($obj['is_voided']),
            $obj['order']['id'],
            $obj['owner'],
            $this->signed($obj['pending']),
            $obj['source_data']['pan'],
            $obj['source_data']['sub_type'],
            $obj['source_data']['type'],
            $this->signed($obj['success']),
        ];

        return implode('', array_map(fn ($value) => (string) $value, $values));
    }

    protected function signature(array $obj, string $secret = self::HMAC_SECRET): string
    {
        return hash_hmac('sha512', $this->signable($obj), $secret);
    }

    /**
     * Post a callback the way Paymob does: the transaction as JSON, the
     * signature on the query string.
     */
    protected function sendCallback(array $obj, ?string $hmac = null, ?string $url = null)
    {
        $url = $url ?: route('payments.webhook');
        $query = $hmac === null ? '' : '?hmac='.$hmac;

        return $this->postJson($url.$query, ['type' => 'TRANSACTION', 'obj' => $obj]);
    }

    private function signed($value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
