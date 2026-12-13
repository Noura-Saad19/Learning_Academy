<?php

namespace App\Support;

/**
 * How long the front of a waiting list keeps a place that opened.
 *
 * One number, read from the configuration, because it is the promise the queue
 * makes to everybody behind the person holding the offer: they will not wait
 * for ever on somebody who is not answering. It is not on the settings page
 * with the payment rules because the academy never asked to change it per
 * site; if it does, this is the one place to read it from.
 */
class WaitingListRules
{
    /**
     * How many hours an offer lasts before it lapses and the place moves on.
     */
    public static function offerHours(): int
    {
        return max(1, (int) config('services.waiting_list.offer_hours', 48));
    }
}
