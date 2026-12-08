<?php

use App\Support\InAppBrowser;
use App\Support\StoreAppLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/*
 | /get inside social apps' built-in browsers: a page with a button that opens
 | the store app, instead of a redirect to the store's web page. Plain browsers
 | keep the 302 (QrRedirectTest).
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

function assertSelfContainedPage(TestResponse $response): void
{
    $response->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('<meta name="robots" content="noindex">', escape: false);

    $html = (string) $response->getContent();

    expect($response->headers->get('X-Robots-Tag'))->toBe('noindex')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBe([])
        // Nothing loaded from anywhere: no external scripts, styles, fonts or images.
        ->and($html)->not->toMatch('/<(script|img|link)\b/i')
        ->and($html)->not->toMatch('/(src|href)="(https?:)?\/\/(?!apps\.apple\.com|play\.google\.com|jaity\.app)/i');
}

it('gives Instagram on an iPhone a button that opens the App Store app', function () {
    $response = $this->withHeader('User-Agent', INSTAGRAM_IOS_UA)->get('/get?s=ig-bio');

    assertSelfContainedPage($response);
    $response->assertSee('href="itms-apps://apps.apple.com/app/id6800611534"', escape: false)
        ->assertSee('Pobierz z App Store')
        ->assertSee('Otwórz w&nbsp;Safari', escape: false)
        ->assertDontSee('intent://', escape: false);

    expect(inAppQrVisits())->toBe([['source' => 'ig-bio', 'platform' => 'ios', 'target' => 'store', 'in_app' => true]]);
});

it('gives Messenger on Android a Google Play intent with the web listing as fallback', function () {
    $response = $this->withHeader('User-Agent', MESSENGER_ANDROID_UA)->get('/get?s=ulotka');

    assertSelfContainedPage($response);
    $response->assertSee(
        'href="intent://details?id=com.youandmemobile#Intent;scheme=market;package=com.android.vending;'
            .'S.browser_fallback_url=https%3A%2F%2Fplay.google.com%2Fstore%2Fapps%2Fdetails%3Fid%3Dcom.youandmemobile;end"',
        escape: false,
    )
        ->assertSee('Pobierz z Google Play')
        ->assertSee('Otwórz w&nbsp;Chrome', escape: false);

    expect(inAppQrVisits())->toBe([['source' => 'ulotka', 'platform' => 'android', 'target' => 'store', 'in_app' => true]]);
});

it('treats the other social apps the same way', function (string $userAgent, string $platform) {
    $this->withHeader('User-Agent', $userAgent)->get('/get?s=tiktok')
        ->assertOk()
        ->assertSee('data-store="'.$platform.'"', escape: false);

    expect(inAppQrVisits()[0]['in_app'])->toBeTrue();
})->with([
    'Facebook iOS' => [FACEBOOK_IOS_UA, 'ios'],
    'TikTok Android' => [TIKTOK_ANDROID_UA, 'android'],
    'LINE iOS' => [LINE_IOS_UA, 'ios'],
]);

it('still redirects plain browsers and counts them as not in-app', function (string $userAgent, string $location, string $platform, string $target) {
    $this->withHeader('User-Agent', $userAgent)->get('/get?s=naklejka')
        ->assertStatus(302)
        ->assertRedirect($location);

    expect(inAppQrVisits())->toBe([['source' => 'naklejka', 'platform' => $platform, 'target' => $target, 'in_app' => false]]);
})->with([
    'Safari iOS' => [SAFARI_IOS_UA, INAPP_APP_STORE_URL, 'ios', 'store'],
    'Chrome Android' => [CHROME_ANDROID_UA, INAPP_PLAY_URL, 'android', 'store'],
    'desktop' => [CHROME_DESKTOP_UA, '/#pobierz', 'other', 'landing'],
]);

it('redirects an in-app browser to the landing page while its store is not set', function () {
    config(['store.ios_url' => '']);

    $this->withHeader('User-Agent', INSTAGRAM_IOS_UA)->get('/get?s=ig-bio')
        ->assertStatus(302)
        ->assertRedirect('/#pobierz');

    expect(inAppQrVisits())->toBe([['source' => 'ig-bio', 'platform' => 'ios', 'target' => 'landing', 'in_app' => false]]);
});

it('gives an in-app browser the plain redirect on HEAD and does not count it', function () {
    $this->call('HEAD', '/get?s=ig-bio', server: ['HTTP_USER_AGENT' => INSTAGRAM_IOS_UA])
        ->assertStatus(302)
        ->assertRedirect(INAPP_APP_STORE_URL);

    expect(inAppQrVisits())->toBe([]);
});

it('shows the preview card, not the store button, to facebookexternalhit', function () {
    $this->withHeader('User-Agent', 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)')
        ->get('/get?s=ig-bio')
        ->assertOk()
        ->assertSee('<meta property="og:title"', escape: false)
        ->assertDontSee('itms-apps://', escape: false)
        ->assertDontSee('intent://', escape: false);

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

it('builds store app links from the listing URLs, falling back to them', function () {
    expect(StoreAppLink::ios(INAPP_APP_STORE_URL))->toBe('itms-apps://apps.apple.com/app/id6800611534')
        ->and(StoreAppLink::ios('https://apps.apple.com/pl/app/ja-i-ty/id6800611534?l=pl'))->toBe('itms-apps://apps.apple.com/app/id6800611534')
        ->and(StoreAppLink::ios('https://example.com/app'))->toBe('https://example.com/app')
        ->and(StoreAppLink::android('https://play.google.com/store/apps/details?id=com.youandmemobile&hl=pl'))
        ->toBe('intent://details?id=com.youandmemobile#Intent;scheme=market;package=com.android.vending;S.browser_fallback_url='
            .rawurlencode('https://play.google.com/store/apps/details?id=com.youandmemobile&hl=pl').';end')
        ->and(StoreAppLink::android('https://play.google.com/store/apps/details?id=x;end'))->toBe('https://play.google.com/store/apps/details?id=x;end');
});
