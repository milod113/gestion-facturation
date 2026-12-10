<?php

namespace Tests\Feature;

use App\Http\Middleware\ValidateCsrfToken;
use Tests\TestCase;

class CookieCsrfTest extends TestCase
{
    public function test_the_csrf_cookie_does_not_clash_with_the_inventory_app(): void
    {
        $response = $this->get(route('login'));

        $names = collect($response->headers->getCookies())->map->getName();
        $this->assertContains(ValidateCsrfToken::COOKIE, $names);
        $this->assertNotContains('XSRF-TOKEN', $names);
        $this->assertNotSame('g-inventaire-session', config('session.cookie'));
    }
}
