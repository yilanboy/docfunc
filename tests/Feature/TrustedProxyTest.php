<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_test/proxy-ip', fn (Request $request) => [
        'ip'     => $request->ip(),
        'host'   => $request->getHost(),
        'secure' => $request->isSecure(),
    ])->middleware('web');
});

test('resolves real IPv4 client IP through Cloudflare while ignoring spoofed leftmost X-Forwarded-For', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '172.68.10.20'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.99, 203.0.113.50, 172.68.10.20'])
        ->get('/_test/proxy-ip')
        ->assertOk()
        ->assertJson(['ip' => '203.0.113.50']);
});

test('resolves real IPv6 client IP through Cloudflare', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '2606:4700::1'])
        ->withHeaders(['X-Forwarded-For' => '2001:db8::42'])
        ->get('/_test/proxy-ip')
        ->assertOk()
        ->assertJson(['ip' => '2001:db8::42']);
});

test('ignores X-Forwarded-For from non-Cloudflare IPs', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.50'])
        ->get('/_test/proxy-ip')
        ->assertOk()
        ->assertJson(['ip' => '198.51.100.99']);
});

test('honors X-Forwarded-Proto from Cloudflare while ignoring X-Forwarded-Host', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.68.10.20'])
        ->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host'  => 'evil.example.com',
        ])
        ->get('/_test/proxy-ip')
        ->assertOk()
        ->assertJson(['secure' => true]);

    expect($response->json('host'))->not->toBe('evil.example.com');
});
