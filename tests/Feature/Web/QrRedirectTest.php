<?php

use App\Http\Controllers\QrRedirectController;
use App\Support\LinkPreviewBot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

const IPHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
const ANDROID_UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36';
const DESKTOP_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';
const APP_STORE_URL = 'https://apps.apple.com/pl/app/id1234567890';
const PLAY_URL = 'https://play.google.com/store/apps/details?id=com.youandmemobile';

beforeEach(function () {
    config(['store.ios_url' => APP_STORE_URL, 'store.android_url' => PLAY_URL]);
});

/**
 * @return list<array{source: string, platform: string, target: string}>
 */
function qrVisits(): array
{
    return DB::table('qr_visits')->orderBy('id')->get(['source', 'platform', 'target'])
        ->map(fn ($row) => (array) $row)->all();
}

it('sends an iPhone to the App Store', function () {
    $this->withHeader('User-Agent', IPHONE_UA)->get('/get?s=naklejka')
        ->assertStatus(302)
        ->assertRedirect(APP_STORE_URL);

    expect(qrVisits())->toBe([['source' => 'naklejka', 'platform' => 'ios', 'target' => 'store']]);
});

it('sends an Android phone to Google Play', function () {
    $this->withHeader('User-Agent', ANDROID_UA)->get('/get?s=ulotka')
        ->assertStatus(302)
        ->assertRedirect(PLAY_URL.'&referrer=utm_source%3Dulotka%26utm_medium%3Djaity_get%26utm_campaign%3Dulotka');

    expect(qrVisits())->toBe([['source' => 'ulotka', 'platform' => 'android', 'target' => 'store']]);
});

it('sends a phone to the landing page while its store listing is not set', function (string $userAgent, string $platform) {
    config(['store.ios_url' => '', 'store.android_url' => '']);

    $this->withHeader('User-Agent', $userAgent)->get('/get?s=naklejka')
        ->assertStatus(302)
        ->assertRedirect(QrRedirectController::LANDING_URL);

    expect(qrVisits())->toBe([['source' => 'naklejka', 'platform' => $platform, 'target' => 'landing']]);
})->with([
    'iPhone' => [IPHONE_UA, 'ios'],
    'Android' => [ANDROID_UA, 'android'],
]);

it('switches each platform on its own', function () {
    config(['store.ios_url' => '', 'store.android_url' => PLAY_URL]);

    $this->withHeader('User-Agent', ANDROID_UA)->get('/get')
        ->assertRedirect(PLAY_URL.'&referrer=utm_source%3Ddirect%26utm_medium%3Djaity_get%26utm_campaign%3Ddirect');
    $this->withHeader('User-Agent', IPHONE_UA)->get('/get')->assertRedirect(QrRedirectController::LANDING_URL);
});

it('treats a missing store config as not set', function () {
    config(['store.ios_url' => null]);

    $this->withHeader('User-Agent', IPHONE_UA)->get('/get')
        ->assertRedirect(QrRedirectController::LANDING_URL);
});

it('sends a desktop to the landing page even with both stores live', function () {
    $this->withHeader('User-Agent', DESKTOP_UA)->get('/get?s=ig-bio')
        ->assertStatus(302)
        ->assertRedirect(QrRedirectController::LANDING_URL);

    expect(qrVisits())->toBe([['source' => 'ig-bio', 'platform' => 'other', 'target' => 'landing']]);
});

it('records the source as given, brak or nieznane', function (string $query, string $expected) {
    $this->withHeader('User-Agent', DESKTOP_UA)->get('/get'.$query)->assertStatus(302);

    expect(qrVisits()[0]['source'])->toBe($expected);
})->with([
    'valid' => ['?s=naklejka-rzeszow', 'naklejka-rzeszow'],
    'missing' => ['', 'brak'],
    'empty' => ['?s=', 'brak'],
    'upper case' => ['?s=Naklejka', 'nieznane'],
    'too long' => ['?s='.str_repeat('a', 41), 'nieznane'],
    'markup' => ['?s=%3Cscript%3E', 'nieznane'],
    'array' => ['?s[]=naklejka', 'nieznane'],
]);

it('redirects even when the visit cannot be recorded', function () {
    // A real failed insert, not a mock: the table is gone (DDL is transactional
    // in Postgres, so RefreshDatabase brings it back after the test).
    Schema::drop('qr_visits');
    Log::shouldReceive('warning')->once()->withArgs(fn (string $message) => $message === 'QR visit not recorded');

    $this->withHeader('User-Agent', IPHONE_UA)->get('/get?s=naklejka')
        ->assertStatus(302)
        ->assertRedirect(APP_STORE_URL);
});

it('answers 302, never 301, and forbids caching the redirect', function () {
    $response = $this->withHeader('User-Agent', IPHONE_UA)->get('/get?s=naklejka');

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('sets no cookies', function () {
    $response = $this->withHeader('User-Agent', IPHONE_UA)->get('/get?s=naklejka');

    expect($response->headers->getCookies())->toBe([]);
    expect($response->headers->has('Set-Cookie'))->toBeFalse();
});

it('redirects but does not count a HEAD request', function () {
    $this->call('HEAD', '/get?s=naklejka', server: ['HTTP_USER_AGENT' => IPHONE_UA])
        ->assertStatus(302)
        ->assertRedirect(APP_STORE_URL);

    expect(qrVisits())->toBe([]);
});

it('shows a link preview bot the landing share card and does not count it', function (string $userAgent) {
    expect(LinkPreviewBot::matches($userAgent))->toBeTrue();

    $response = $this->withHeader('User-Agent', $userAgent)->get('/get?s=ig-bio')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="https://jaity.app/images/og-premiera.jpg">', escape: false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', escape: false)
        ->assertSee('<meta name="robots" content="noindex">', escape: false);

    expect($response->headers->get('X-Robots-Tag'))->toBe('noindex');
    expect($response->headers->getCookies())->toBe([]);
    expect(qrVisits())->toBe([]);
})->with([
    'Facebook' => ['facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)'],
    'iMessage' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_11_1) AppleWebKit/601.2.4 (KHTML, like Gecko) Version/9.0.1 Safari/601.2.4 facebookexternalhit/1.1 Facebot Twitterbot/1.0'],
    'Twitter' => ['Twitterbot/1.0'],
    'WhatsApp' => ['WhatsApp/2.23.20.0 A'],
    'Slack' => ['Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)'],
    'Telegram' => ['TelegramBot (like TwitterBot)'],
    'Applebot' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Safari/605.1.15 (Applebot/0.1; +http://www.apple.com/go/applebot)'],
]);

it('gives a preview bot the plain redirect on HEAD', function () {
    $this->call('HEAD', '/get?s=ig-bio', server: ['HTTP_USER_AGENT' => 'facebookexternalhit/1.1'])
        ->assertStatus(302)
        ->assertRedirect(QrRedirectController::LANDING_URL);

    expect(qrVisits())->toBe([]);
});

it('does not mistake a phone browser for a preview bot', function (string $userAgent) {
    expect(LinkPreviewBot::matches($userAgent))->toBeFalse();
})->with([IPHONE_UA, ANDROID_UA, DESKTOP_UA, '']);

it('allows 60 scans a minute from one IP, then answers 429 to that IP only', function () {
    $fromIp = fn (string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->withHeader('User-Agent', IPHONE_UA)
        ->get('/get?s=naklejka');

    for ($i = 1; $i <= 60; $i++) {
        $fromIp('203.0.113.10')->assertStatus(302);
    }

    $fromIp('203.0.113.10')->assertStatus(429);
    $fromIp('203.0.113.20')->assertStatus(302);

    // The refused scan is not counted.
    expect(DB::table('qr_visits')->count())->toBe(61);
});
