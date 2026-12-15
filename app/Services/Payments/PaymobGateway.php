<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\Setting;
use App\Exceptions\PaymentRefusedException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The Paymob side of a payment: asking for an intention, sending the student to
 * the hosted checkout, and checking that a callback really came from Paymob.
 *
 * Built against Paymob's current documentation (read December 2026):
 *  - Create Intention: POST {base}/v1/intention/ with "Authorization: Token <secret key>"
 *    https://developers.paymob.com/paymob-docs/intention-apis/create-intention
 *  - Unified Checkout redirect: {checkout}/?publicKey=...&clientSecret=...
 *    https://developers.paymob.com/paymob-docs/developers/checkout-experiences/unified-checkout-redirection
 *  - Transaction processed callback and its HMAC
 *    https://developers.paymob.com/paymob-docs/developers/webhook-callbacks-and-hmac/hmac/hmac-transaction-callback
 *
 * Egypt's base URL is https://accept.paymob.com and the hosted checkout lives
 * at https://eg.checkout.paymob.com. Test and live share the same addresses:
 * which one you are in is decided by the keys and the integration id, not by
 * the host.
 */
class PaymobGateway
{
    /** Test keys and test integration ids: no money moves. */
    public const TEST = 'test';

    /** Live keys and live integration ids. */
    public const LIVE = 'live';

    /**
     * The values Paymob signs on a transaction callback, in the order it signs
     * them. Twenty of them, joined with no separator, HMAC-SHA512 with the
     * account's HMAC secret, hex encoded, sent as ?hmac= on the callback URL.
     *
     * The order is not alphabetical and must not be sorted: changing it breaks
     * every signature. Read from the documentation above, December 2026.
     */
    public const HMAC_FIELDS = [
        'amount_cents',
        'created_at',
        'currency',
        'error_occured',
        'has_parent_transaction',
        'id',
        'integration_id',
        'is_3d_secure',
        'is_auth',
        'is_capture',
        'is_refunded',
        'is_standalone_payment',
        'is_voided',
        'order.id',
        'owner',
        'pending',
        'source_data.pan',
        'source_data.sub_type',
        'source_data.type',
        'success',
    ];

    /**
     * The country Paymob wants in the billing data. The academy is in Egypt.
     */
    private const BILLING_COUNTRY = 'EGY';

    /**
     * Which keys this installation is using. Anything that is not "live" is
     * test: a half-written .env must never be mistaken for a live one.
     */
    public function mode(): string
    {
        return config('services.paymob.mode') === self::LIVE ? self::LIVE : self::TEST;
    }

    public function isTest(): bool
    {
        return $this->mode() === self::TEST;
    }

    public function isLive(): bool
    {
        return $this->mode() === self::LIVE;
    }

    /**
     * Whether there is enough here to talk to Paymob at all. Without the three
     * values the intention cannot be created, so the page says so instead of
     * failing at the gateway.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.paymob.secret_key'))
            && filled(config('services.paymob.public_key'))
            && filled(config('services.paymob.integration_id'));
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.paymob.base_url'), '/');
    }

    /**
     * Ask Paymob for an intention and hand back what the browser needs to be
     * sent to the checkout.
     *
     * The amount comes from the payment row, which was copied from the course
     * when the request was made. Nothing a browser sends is used here.
     *
     * @return array{intention_id: ?string, order_id: ?string, client_secret: string}
     */
    public function createIntention(Payment $payment): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Paymob is not configured: secret key, public key or integration id is missing.');
        }

        $body = [
            // Minor units, which is what the column already holds.
            'amount' => $payment->amountInMinorUnits(),
            'currency' => $payment->currency,
            'payment_methods' => [(int) config('services.paymob.integration_id')],
            'items' => [[
                'name' => $payment->courseName(),
                'amount' => $payment->amountInMinorUnits(),
                'description' => __('payments.item_description', ['course' => $payment->courseName()]),
                'quantity' => 1,
            ]],
            'billing_data' => $this->billingData($payment),
            // What comes back on the callback as merchant_order_id, so a
            // payment can be found even if the order id is not stored yet.
            'special_reference' => $this->specialReference($payment),
            'notification_url' => route('payments.webhook'),
            'redirection_url' => route('payments.return', ['payment' => $payment->id]),
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Token '.config('services.paymob.secret_key'),
            'Content-Type' => 'application/json',
        ])->acceptJson()->timeout(20)->post($this->baseUrl().'/v1/intention/', $body);

        if (! $response->successful()) {
            Log::error('Paymob refused the payment intention', [
                'payment_id' => $payment->id,
                'status' => $response->status(),
                'body' => mb_substr((string) $response->body(), 0, 500),
            ]);

            throw new PaymentRefusedException(
                $this->refusalReason($response->status(), (string) $response->body()),
                'Paymob refused the payment intention (HTTP '.$response->status().').'
            );
        }

        $data = (array) $response->json();
        $secret = $data['client_secret'] ?? null;

        if (! is_string($secret) || $secret === '') {
            Log::error('Paymob answered without a client secret', [
                'payment_id' => $payment->id,
                'keys' => array_keys($data),
            ]);

            throw new RuntimeException('Paymob answered without a client secret.');
        }

        return [
            'intention_id' => isset($data['id']) ? (string) $data['id'] : null,
            'order_id' => isset($data['intention_order_id']) ? (string) $data['intention_order_id'] : null,
            'client_secret' => $secret,
        ];
    }

    /**
     * Where the student finishes paying: Paymob's hosted page. The public key
     * is safe in a browser; the secret key never leaves this server.
     */
    public function checkoutUrl(string $clientSecret): string
    {
        return rtrim((string) config('services.paymob.checkout_url'), '/')
            .'/?publicKey='.rawurlencode((string) config('services.paymob.public_key'))
            .'&clientSecret='.rawurlencode($clientSecret);
    }

    /**
     * The string Paymob signs, built from the callback's transaction object.
     */
    public function signableString(array $transaction): string
    {
        $parts = '';

        foreach (self::HMAC_FIELDS as $field) {
            $parts .= $this->signableValue(data_get($transaction, $field));
        }

        return $parts;
    }

    /**
     * Whether this callback was signed by Paymob with our HMAC secret.
     *
     * A missing secret, a missing signature or a signature of the wrong length
     * is a mismatch, never an exception: an unsigned request must be refused
     * quietly, not crash the endpoint.
     */
    public function verifyTransactionHmac(array $transaction, ?string $hmac): bool
    {
        $secret = (string) config('services.paymob.hmac_secret');
        $given = strtolower(trim((string) $hmac));

        if ($secret === '' || $given === '') {
            return false;
        }

        $expected = hash_hmac('sha512', $this->signableString($transaction), $secret);

        return hash_equals($expected, $given);
    }

    /**
     * How a value is written into the signed string: booleans as the words
     * Paymob sends, everything else as it arrived, and nothing at all for a
     * value the callback did not carry.
     */
    private function signableValue($value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return '';
        }

        return (string) $value;
    }

    /**
     * The reference that comes back as merchant_order_id.
     *
     * Paymob documents it as "a unique reference", and it is the one field that
     * made the second press fail: every attempt sent 'payment-<id>' again, so
     * the gateway saw a second intention for a reference it already had and
     * answered 400. The payment id stays at the front, which is what the
     * callback reads, and the tail makes each attempt its own reference.
     */
    public function specialReference(Payment $payment): string
    {
        return 'payment-'.$payment->id.'-'.Str::lower(Str::random(8));
    }

    /**
     * Why the gateway refused, as far as its own answer says.
     *
     * The three that a person can act on are kept apart: the reference it
     * already has, a payment setup that is wrong on our side, and a gateway
     * that is not answering. Anything else stays the general refusal.
     */
    private function refusalReason(int $status, string $body): string
    {
        $body = Str::lower($body);

        if (Str::contains($body, ['special_reference', 'unique', 'duplicate', 'already exist'])) {
            return PaymentRefusedException::DUPLICATE;
        }

        if ($status === 404 || Str::contains($body, ['integration id', 'integration_id', 'payment_methods'])) {
            return PaymentRefusedException::INTEGRATION;
        }

        if ($status >= 500 || $status === 408 || $status === 429) {
            return PaymentRefusedException::UNAVAILABLE;
        }

        return PaymentRefusedException::REFUSED;
    }

    /**
     * What Paymob calls billing data.
     *
     * Paymob refuses an intention without a phone number. The student's own
     * number is what goes in; an account without one falls back to
     * PAYMOB_BILLING_PHONE, and then to the academy's number in the settings.
     */
    private function billingData(Payment $payment): array
    {
        $student = $payment->student;
        $name = trim((string) optional($student)->name);
        $parts = preg_split('/\s+/', $name) ?: [];
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $first;

        // The student's own number first, then the configured one, then the
        // academy's: an account made before the phone column existed still has
        // to be able to pay.
        $phone = optional($student)->phone;

        if (blank($phone)) {
            $phone = config('services.paymob.billing_phone');
        }

        if (blank($phone)) {
            $phone = optional(Setting::first())->phone;
        }

        return [
            'first_name' => $first === '' ? 'Student' : $first,
            'last_name' => $last === '' ? 'Student' : $last,
            'email' => (string) optional($student)->email,
            'phone_number' => (string) $phone,
            'country' => self::BILLING_COUNTRY,
        ];
    }
}
