<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The gateway refused to start a payment, and the page can say why.
 *
 * The three refusals a student can cause or read are kept apart, because "we
 * could not start the payment just now" tells them nothing: a second attempt at
 * an order the gateway already has, a payment setup the academy got wrong, and
 * a gateway that is not answering are different sentences, and only one of them
 * is worth pressing the button again for.
 */
class PaymentRefusedException extends RuntimeException
{
    public const DUPLICATE = 'duplicate';
    public const INTEGRATION = 'integration';
    public const UNAVAILABLE = 'unavailable';
    public const REFUSED = 'refused';

    public function __construct(private string $reason, string $message = '')
    {
        parent::__construct($message === '' ? 'The gateway refused to start the payment ('.$reason.').' : $message);
    }

    public function reason(): string
    {
        return $this->reason;
    }

    /**
     * The line under the pay button, keyed by what went wrong.
     */
    public function messageKey(): string
    {
        return match ($this->reason) {
            self::DUPLICATE => 'payments.errors.start_duplicate',
            self::INTEGRATION => 'payments.errors.start_integration',
            self::UNAVAILABLE => 'payments.errors.start_unavailable',
            default => 'payments.errors.start_failed',
        };
    }
}
