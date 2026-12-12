<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     *
     * @var array<int, string>
     */
    protected $except = [
        // The language the visitor picked. It is not a secret, and it has to be
        // readable on a request that matches no route, where this middleware
        // never runs and so could not decrypt it.
        'locale',
    ];
}
