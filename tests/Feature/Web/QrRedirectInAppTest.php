<?php

use App\Support\InAppBrowser;
use Illuminate\Support\Facades\DB;

/*
 | /get inside social apps' built-in browsers: a redirect to the landing page
 | (whose https store badges reach the store app; itms-apps:// did not, in
 | Messenger on iOS), with the source passed on as ?s=, counted as in_app. Plain browsers: QrRedirectTest.
 */

const INAPP_APP_STORE_URL = 'https://apps.apple.com/pl/app/id6800611534';
const INAPP_PLAY_URL = 'https://play.google.com/store/apps/details?id=com.youandmemobile';

const INSTAGRAM_IOS_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/22B83 Instagram 356.0.0.21.107 (iPhone15,2; iOS 18_1; pl_PL; pl; scale=3.00; 1179x2556; 657347367)';
const MESSENGER_ANDROID_UA = 'Mozilla/5.0 (Linux; Android 14; SM-S911B Build/UP1A.231005.007; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/130.0.6723.102 Mobile Safari/537.36 [FB_IAB/Orca-Android;FBAV/485.0.0.45.110;]';
const FACEBOOK_IOS_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/489.0.0.40.104;FBBV/672165012;FBDV/iPhone15,2;FBMD/iPhone;FBSN/iOS;FBSV/18.1;FBSS/3;FBID/phone;FBLC/pl_PL;FBOP/5]';
const TIKTOK_ANDROID_UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8 Build/AP2A.240905.003; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/130.0.6723.102 Mobile Safari/537.36 trill_370104 BytedanceWebview/d8a21c6';
const LINE_IOS_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Safari Line/14.19.1';
const SAFARI_IOS_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
const CHROME_ANDROID_UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36';
const CHROME_DESKTOP_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';

beforeEach(function () {
    config(['store.ios_url' => INAPP_APP_STORE_URL, 'store.android_url' => INAPP_PLAY_URL]);
});

/**
 * @return list<array{source: string, platform: string, target: string, in_app: bool}>
 */
function inAppQrVisits(): array
{
    return DB::table('qr_visits')->orderBy('id')->get(['source', 'platform', 'target', 'in_app'])
        ->map(fn ($row) => [...(array) $row, 'in_app' => (bool) $row->in_app])->all();
}

it('sends a social app\'s built-in browser to the landing page, marked in-app', function (string $userAgent, string $platform) {
    $this->withHeader('User-Agent', $userAgent)->get('/get?s=ig-bio')
        ->assertStatus(302)
        ->assertRedirect('/?s=ig-bio#pobierz')
        ->assertHeader('Cache-Control', 'no-store, private');

    expect(inAppQrVisits())->toBe([['source' => 'ig-bio', 'platform' => $platform, 'target' => 'landing', 'in_app' => true]]);
})->with([
    'Instagram iOS' => [INSTAGRAM_IOS_UA, 'ios'],
    'Messenger Android' => [MESSENGER_ANDROID_UA, 'android'],
    'Facebook iOS' => [FACEBOOK_IOS_UA, 'ios'],
    'TikTok Android' => [TIKTOK_ANDROID_UA, 'android'],
    'LINE iOS' => [LINE_IOS_UA, 'ios'],
]);

it('marks an in-app visit even while the store listing is not set', function () {
    config(['store.ios_url' => '']);

    $this->withHeader('User-Agent', INSTAGRAM_IOS_UA)->get('/get')
        ->assertStatus(302)
        ->assertRedirect('/#pobierz');

    expect(inAppQrVisits())->toBe([['source' => 'brak', 'platform' => 'ios', 'target' => 'landing', 'in_app' => true]]);
});

it('still redirects plain browsers and counts them as not in-app', function (string $userAgent, string $location, string $platform, string $target) {
    $this->withHeader('User-Agent', $userAgent)->get('/get?s=naklejka')
        ->assertStatus(302)
        ->assertRedirect($location);

    expect(inAppQrVisits())->toBe([['source' => 'naklejka', 'platform' => $platform, 'target' => $target, 'in_app' => false]]);
})->with([
    'Safari iOS' => [SAFARI_IOS_UA, INAPP_APP_STORE_URL, 'ios', 'store'],
    'Chrome Android' => [CHROME_ANDROID_UA, INAPP_PLAY_URL.'&referrer=utm_source%3Dnaklejka%26utm_medium%3Djaity_get%26utm_campaign%3Dnaklejka', 'android', 'store'],
    'desktop' => [CHROME_DESKTOP_UA, '/#pobierz', 'other', 'landing'],
]);

it('gives an in-app browser a plain redirect on HEAD and does not count it', function () {
    $this->call('HEAD', '/get?s=ig-bio', server: ['HTTP_USER_AGENT' => INSTAGRAM_IOS_UA])
        ->assertStatus(302)
        ->assertRedirect('/#pobierz');

    expect(inAppQrVisits())->toBe([]);
});

it('still shows facebookexternalhit the preview card and does not count it', function () {
    $this->withHeader('User-Agent', 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)')
        ->get('/get?s=ig-bio')
        ->assertOk()
        ->assertSee('<meta property="og:title"', escape: false);

    expect(inAppQrVisits())->toBe([]);
});

it('recognises in-app browsers by their User-Agent', function (string $userAgent, bool $expected) {
    expect(InAppBrowser::matches($userAgent))->toBe($expected);
})->with([
    'Instagram' => [INSTAGRAM_IOS_UA, true],
    'Messenger' => [MESSENGER_ANDROID_UA, true],
    'Facebook' => [FACEBOOK_IOS_UA, true],
    'TikTok' => [TIKTOK_ANDROID_UA, true],
    'LINE' => [LINE_IOS_UA, true],
    // "Linux" must not pass for "Line".
    'Chrome Android' => [CHROME_ANDROID_UA, false],
    'Safari iOS' => [SAFARI_IOS_UA, false],
    'desktop' => [CHROME_DESKTOP_UA, false],
    'empty' => ['', false],
]);
