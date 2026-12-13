<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Paymob posts its transaction callback here with no session and no
        // token. It is authenticated by the HMAC on its query string instead,
        // which is checked before anything is read out of it.
        'payments/paymob/webhook',
    ];
}
