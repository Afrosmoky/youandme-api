<?php

use Illuminate\Support\Facades\DB;

/*
 | /get tags the store redirect with the source (?s=) so the store consoles show
 | installs per campaign: Google Play through `referrer` (UTM), the App Store
 | through `pt` + `ct` once a provider token is set. A social app's built-in
 | browser takes the source to the landing page as ?s=. HEAD, preview bots and
 | qr_visits stay as they were.
 */

const ATTR_APP_STORE_URL = 'https://apps.apple.com/pl/app/id6800611534';
const ATTR_PLAY_URL = 'https://play.google.com/store/apps/details?id=com.youandmemobile';
const ATTR_TOKEN = '128463927';

const ATTR_SAFARI_IOS_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
const ATTR_CHROME_ANDROID_UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36';
const ATTR_INSTAGRAM_IOS_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/22B83 Instagram 356.0.0.21.107 (iPhone15,2; iOS 18_1; pl_PL; pl; scale=3.00; 1179x2556; 657347367)';
const ATTR_DESKTOP_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';

beforeEach(function () {
    config([
        'store.ios_url' => ATTR_APP_STORE_URL,
        'store.android_url' => ATTR_PLAY_URL,
        'store.ios_provider_token' => ATTR_TOKEN,
    ]);
});

function playReferrer(string $location): array
{
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    parse_str($query['referrer'], $utm);

    return $utm;
}

it('sends Safari on iOS to the App Store with the provider token and campaign', function () {
    $this->withHeader('User-Agent', ATTR_SAFARI_IOS_UA)->get('/get?s=meta-ads')
        ->assertStatus(302)
        ->assertRedirect(ATTR_APP_STORE_URL.'?pt='.ATTR_TOKEN.'&ct=meta-ads&mt=8');
});

it('sends Chrome on Android to Google Play with a correctly encoded referrer', function () {
    $response = $this->withHeader('User-Agent', ATTR_CHROME_ANDROID_UA)->get('/get?s=meta-ads')
        ->assertStatus(302)
        ->assertRedirect(ATTR_PLAY_URL.'&referrer=utm_source%3Dmeta-ads%26utm_medium%3Djaity_get%26utm_campaign%3Dmeta-ads');

    expect(playReferrer($response->headers->get('Location')))
        ->toBe(['utm_source' => 'meta-ads', 'utm_medium' => 'jaity_get', 'utm_campaign' => 'meta-ads']);
});

it('leaves the App Store URL clean without a provider token', function () {
    config(['store.ios_provider_token' => '']);

    $this->withHeader('User-Agent', ATTR_SAFARI_IOS_UA)->get('/get?s=meta-ads')
        ->assertRedirect(ATTR_APP_STORE_URL);
});

it('tags a missing or invalid source as direct', function (string $query) {
    $this->withHeader('User-Agent', ATTR_SAFARI_IOS_UA)->get('/get'.$query)
        ->assertRedirect(ATTR_APP_STORE_URL.'?pt='.ATTR_TOKEN.'&ct=direct&mt=8');

    $response = $this->withHeader('User-Agent', ATTR_CHROME_ANDROID_UA)->get('/get'.$query);

    expect(playReferrer($response->headers->get('Location')))
        ->toBe(['utm_source' => 'direct', 'utm_medium' => 'jaity_get', 'utm_campaign' => 'direct']);
})->with([
    'missing' => [''],
    'upper case' => ['?s=Meta-Ads'],
    'injection attempt' => ['?s=x%26ct%3Dy'],
    '41 characters' => ['?s='.str_repeat('a', 41)],
]);

it('still records the raw source buckets in qr_visits', function () {
    $this->withHeader('User-Agent', ATTR_SAFARI_IOS_UA)->get('/get?s=meta-ads');
    $this->withHeader('User-Agent', ATTR_SAFARI_IOS_UA)->get('/get');
    $this->withHeader('User-Agent', ATTR_SAFARI_IOS_UA)->get('/get?s=Zle');

    expect(DB::table('qr_visits')->orderBy('id')->pluck('source')->all())->toBe(['meta-ads', 'brak', 'nieznane']);
});

it('gives HEAD the plain store URL', function (string $userAgent, string $location) {
    $this->call('HEAD', '/get?s=meta-ads', server: ['HTTP_USER_AGENT' => $userAgent])
        ->assertStatus(302)
        ->assertRedirect($location);
})->with([
    'iOS' => [ATTR_SAFARI_IOS_UA, ATTR_APP_STORE_URL],
    'Android' => [ATTR_CHROME_ANDROID_UA, ATTR_PLAY_URL],
    'Instagram' => [ATTR_INSTAGRAM_IOS_UA, '/#pobierz'],
]);

it('passes the source to the landing page from a built-in browser', function () {
    $this->withHeader('User-Agent', ATTR_INSTAGRAM_IOS_UA)->get('/get?s=meta-ads')
        ->assertStatus(302)
        ->assertRedirect('/?s=meta-ads#pobierz');
});

it('passes no invalid or missing source to the landing page', function (string $query) {
    $this->withHeader('User-Agent', ATTR_INSTAGRAM_IOS_UA)->get('/get'.$query)
        ->assertRedirect('/#pobierz');
})->with([
    'missing' => [''],
    'invalid' => ['?s=%3Cscript%3E'],
]);

it('sends a desktop to the plain landing page', function () {
    $this->withHeader('User-Agent', ATTR_DESKTOP_UA)->get('/get?s=meta-ads')
        ->assertRedirect('/#pobierz');
});
