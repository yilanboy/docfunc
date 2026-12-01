<?php

namespace Tests;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // tests must never hit the network; Cloudflare Turnstile always passes
        Http::preventStrayRequests();
        Http::fake(['https://challenges.cloudflare.com/*' => Http::response(['success' => true])]);
    }
}
