<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

/**
 * How money is written on this site.
 *
 * One place decides the currency and the shape of the number. The course fee,
 * the payment amount, the pay button, the emails and both dashboards read from
 * here, so a price cannot be a dollar on the catalogue and a pound on the page
 * that takes the money.
 *
 * The currency itself is the academy's own, set on the dashboard and read
 * through App\Support\PaymentRules, with the configured PAYMENT_CURRENCY
 * behind it. The language files say how each currency is written for a reader,
 * which is how "EGP" becomes "ج.م" on an Arabic page.
 */
class Money
{
    /**
     * The ISO code the site charges in.
     */
    public static function code(): string
    {
        return PaymentRules::currency();
    }

    /**
     * That code as a reader sees it.
     */
    public static function label(): string
    {
        $key = 'payments.currencies.'.self::code();

        return Lang::has($key) ? __($key) : self::code();
    }

    /**
     * An amount in whole units, the way a course fee is stored: 4299 reads as
     * "4,299 EGP".
     *
     * @param  int|float|string|null  $units
     */
    public static function whole($units): string
    {
        return number_format((float) $units, 0).' '.self::label();
    }

    /**
     * An amount in the smallest unit, the way a payment is stored: 429900
     * reads as "4,299.00 EGP".
     *
     * @param  int|float|string|null  $minorUnits
     */
    public static function minor($minorUnits): string
    {
        return number_format(((int) $minorUnits) / 100, 2).' '.self::label();
    }
}
