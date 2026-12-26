<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_generated_urls_use_https_behind_the_proxy(): void
    {
        $this->withHeader('X-Forwarded-Proto', 'https')->get('/up')->assertOk();

        $this->assertStringStartsWith('https://', asset('build/app.js'));
    }
}
