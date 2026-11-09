<?php

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Youandme\Auth\Events\EmailVerificationRequested;
use Youandme\Auth\Events\PasswordResetRequested;
use Youandme\Auth\Models\User;

/*
 | jaity.app is behind Cloudflare: X-Forwarded-* is believed only from its ranges
 | (config/trustedproxy.php), so per-IP limits see the client, not the edge node,
 | and nobody outside Cloudflare can pick their own IP with a forged header.
 */

const CLOUDFLARE_NODE_V4 = '173.245.48.17';
const CLOUDFLARE_NODE_V6 = '2606:4700::6810:84e5';
const DIRECT_CALLER = '203.0.113.9';

beforeEach(function () {
    Route::get('/_test/client', fn (Request $request) => [
        'ip' => $request->ip(),
        'secure' => $request->isSecure(),
        'host' => $request->getHost(),
    ]);
});

afterEach(function () {
    // Symfony keeps trusted host patterns in a static; don't leak them.
    Request::setTrustedHosts([]);
});

/**
 * Laravel skips TrustHosts in tests (and locally); switch it on the way it runs
 * in production, for APP_URL https://jaity.app.
 */
function enforceTrustedHosts(): void
{
    config(['app.url' => 'https://jaity.app']);

    app()->bind(TrustHosts::class, fn (Application $app) => new class($app) extends TrustHosts
    {
        protected function shouldSpecifyTrustedHosts(): bool
        {
            return true;
        }
    });
}

/**
 * A request the way Cloudflare delivers it to the origin: from one of its nodes,
 * plain http, original Host kept, the client's address and scheme forwarded.
 * Plus whatever the client itself managed to smuggle along.
 *
 * @param  array<string, string>  $smuggled
 */
function viaCloudflare(TestCase $test, array $smuggled = []): TestCase
{
    return $test->withServerVariables(['REMOTE_ADDR' => CLOUDFLARE_NODE_V4])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.7', 'X-Forwarded-Proto' => 'https'] + $smuggled);
}

it('sees the client behind a Cloudflare node', function (string $node) {
    $this->withServerVariables(['REMOTE_ADDR' => $node])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.7', 'X-Forwarded-Proto' => 'https'])
        ->getJson('/_test/client')
        ->assertJson(['ip' => '198.51.100.7', 'secure' => true]);
})->with([
    'IPv4 node' => [CLOUDFLARE_NODE_V4],
    'IPv6 node' => [CLOUDFLARE_NODE_V6],
]);

it('takes the address Cloudflare appended, not one the client sent along', function () {
    // A client may send its own X-Forwarded-For; Cloudflare appends the real
    // address after it. The rightmost untrusted hop wins.
    $this->withServerVariables(['REMOTE_ADDR' => CLOUDFLARE_NODE_V4])
        ->withHeaders(['X-Forwarded-For' => '1.2.3.4, 198.51.100.7'])
        ->getJson('/_test/client')
        ->assertJsonPath('ip', '198.51.100.7');
});

it('ignores forwarded headers from a caller outside Cloudflare', function () {
    $this->withServerVariables(['REMOTE_ADDR' => DIRECT_CALLER])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.7', 'X-Forwarded-Proto' => 'https'])
        ->getJson('/_test/client')
        ->assertJson(['ip' => DIRECT_CALLER, 'secure' => false]);
});

it('throttles /get per client, not per Cloudflare node', function () {
    $scan = fn (string $client) => $this->withServerVariables(['REMOTE_ADDR' => CLOUDFLARE_NODE_V4])
        ->withHeaders([
            'X-Forwarded-For' => $client,
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        ])
        ->get('/get?s=naklejka');

    for ($i = 1; $i <= 60; $i++) {
        $scan('198.51.100.7')->assertStatus(302);
    }

    $scan('198.51.100.7')->assertStatus(429);
    // Same Cloudflare node, different person: their own budget.
    $scan('198.51.100.8')->assertStatus(302);
});

it('does not let a forwarded host or port from Cloudflare replace the Host', function () {
    viaCloudflare($this, ['X-Forwarded-Host' => 'evil.example', 'X-Forwarded-Port' => '8443'])
        ->getJson('http://jaity.app/_test/client')
        ->assertJson(['host' => 'jaity.app', 'secure' => true]);
});

it('builds the password reset link for jaity.app over https, whatever host is forwarded', function () {
    Event::fake([PasswordResetRequested::class]);
    $user = User::factory()->create(['email' => 'ola@example.com']);

    viaCloudflare($this, ['X-Forwarded-Host' => 'evil.example', 'X-Forwarded-Port' => '8443'])
        ->postJson('http://jaity.app/api/v1/auth/password/forgot', ['email' => $user->email])
        ->assertOk();

    Event::assertDispatched(PasswordResetRequested::class, function (PasswordResetRequested $event) {
        expect(parse_url($event->resetUrl, PHP_URL_SCHEME))->toBe('https');
        expect(parse_url($event->resetUrl, PHP_URL_HOST))->toBe('jaity.app');
        expect(parse_url($event->resetUrl, PHP_URL_PORT))->toBeNull();

        return true;
    });
});

it('builds the verification link for jaity.app over https', function () {
    Event::fake([EmailVerificationRequested::class]);

    viaCloudflare($this, ['X-Forwarded-Host' => 'evil.example'])
        ->postJson('http://jaity.app/api/v1/auth/register', [
            'email' => 'ola@example.com',
            'password' => 'tajne-haslo-123',
            'nickname' => 'ola_test',
        ])
        ->assertCreated();

    Event::assertDispatched(EmailVerificationRequested::class, function (EmailVerificationRequested $event) {
        expect(parse_url($event->verificationUrl, PHP_URL_SCHEME))->toBe('https');
        expect(parse_url($event->verificationUrl, PHP_URL_HOST))->toBe('jaity.app');

        return true;
    });
});

it('refuses a foreign Host and sends no mail', function () {
    enforceTrustedHosts();
    Mail::fake();
    $user = User::factory()->create(['email' => 'ola@example.com']);

    // Straight to the server's IP with a made-up Host, past Cloudflare.
    $this->withServerVariables(['REMOTE_ADDR' => DIRECT_CALLER])
        ->postJson('http://evil.example/api/v1/auth/password/forgot', ['email' => $user->email])
        ->assertBadRequest();

    Mail::assertNothingSent();
    Mail::assertNothingQueued();
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

it('lets the real domain through with the host check on', function (string $method, string $path, int $status) {
    enforceTrustedHosts();

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
        ->json($method, 'http://jaity.app'.$path)
        ->assertStatus($status);
})->with([
    'landing' => ['GET', '/', 200],
    'health' => ['GET', '/up', 200],
    'QR redirect' => ['GET', '/get?s=naklejka', 302],
    'API, public' => ['GET', '/api/v1/categories', 401],
    'API, auth' => ['POST', '/api/v1/auth/login', 422],
]);

it('lets subdomains of the app domain through', function () {
    enforceTrustedHosts();

    $this->getJson('http://www.jaity.app/_test/client')->assertOk()->assertJson(['host' => 'www.jaity.app']);
});
