<?php

namespace App\Support;

/**
 * The payment rules the academy owns: the currency a place is charged in, how
 * long an unpaid request keeps its place, and how long the pay link we email
 * keeps working.
 *
 * They are edited on the dashboard's academy settings page, which writes them
 * to the site's settings row. A value that was never saved there falls back to
 * the configured one in config/services.php, so a fresh install with no
 * settings row behaves exactly as it did before the page existed.
 */
class PaymentRules
{
    /**
     * The ISO code the site charges in.
     */
    public static function currency(): string
    {
        return self::all()['currency'];
    }

    /**
     * How long an unpaid request keeps its place. 0 means no hold at all.
     */
    public static function seatHoldHours(): int
    {
        return self::all()['seat_hold_hours'];
    }

    /**
     * How long the pay link in the email keeps working.
     */
    public static function linkHours(): int
    {
        return self::all()['link_hours'];
    }

    /**
     * How many times one student may lose a place on one course to an expired
     * link before the site stops offering another one. Three unless the academy
     * says otherwise, and the academy can always allow one more by hand.
     */
    public static function expiryCap(): int
    {
        return self::all()['expiry_cap'];
    }

    /**
     * All four at once, from one read of the settings row.
     *
     * @return array{currency: string, seat_hold_hours: int, link_hours: int, expiry_cap: int}
     */
    public static function all(): array
    {
        $settings = Academy::settings();

        $currency = trim((string) $settings->currency);
        $hold = $settings->seat_hold_hours;
        $link = $settings->link_hours;
        $cap = $settings->expiry_cap;

        return [
            'currency' => $currency !== ''
                ? $currency
                : (string) config('services.payments.currency', 'EGP'),
            'seat_hold_hours' => $hold !== null && $hold !== ''
                ? (int) $hold
                : (int) config('services.payments.seat_hold_hours'),
            'link_hours' => $link !== null && $link !== ''
                ? max(1, (int) $link)
                : max(1, (int) config('services.payments.link_hours')),
            'expiry_cap' => $cap !== null && $cap !== ''
                ? max(0, (int) $cap)
                : (int) config('services.payments.expiry_cap', 3),
        ];
    }
}
