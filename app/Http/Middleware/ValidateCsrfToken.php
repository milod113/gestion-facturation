<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Middleware;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Same CSRF protection as Laravel, with a cookie name of our own.
 *
 * Browsers do not separate cookies by port: with the inventory app on 127.0.0.1:8000 and this one on
 * 127.0.0.1:8001, both would overwrite the same "XSRF-TOKEN" cookie and every form would end in a
 * "419 Page Expired". The front end reads this name too (resources/js/bootstrap.js).
 */
class ValidateCsrfToken extends Middleware
{
    public const COOKIE = 'XSRF-TOKEN-FACTURATION';

    protected function newCookie($request, $config)
    {
        return new Cookie(
            self::COOKIE,
            $request->session()->token(),
            $this->availableAt(60 * $config['lifetime']),
            $config['path'],
            $config['domain'],
            $config['secure'],
            false,
            false,
            $config['same_site'] ?? null,
            $config['partitioned'] ?? false
        );
    }

    public static function serialized()
    {
        return EncryptCookies::serialized(self::COOKIE);
    }
}
