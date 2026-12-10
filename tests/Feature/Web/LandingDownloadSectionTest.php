<?php

use App\Http\Controllers\QrRedirectController;
use Illuminate\Support\Facades\DB;

/*
 | The download section (#pobierz) of the landing page: where the QR redirect
 | sends desktops and phones whose store listing is not live yet.
 */

const LANDING_APP_STORE = 'https://apps.apple.com/pl/app/id1234567890';
const LANDING_PLAY = 'https://play.google.com/store/apps/details?id=com.youandmemobile';

it('has the anchor the QR redirect points at', function () {
    expect(QrRedirectController::LANDING_URL)->toBe('/#pobierz');

    $this->get('/')->assertOk()->assertSee('id="pobierz"', escape: false);
});

it('says coming soon and offers no store button before launch', function () {
    config(['store.ios_url' => '', 'store.android_url' => '']);

    $this->get('/')
        ->assertOk()
        ->assertSee('jest już prawie gotowe', escape: false)
        ->assertDontSee('data-store=', escape: false);
});

it('shows both store buttons once both listings are set', function () {
    config(['store.ios_url' => LANDING_APP_STORE, 'store.android_url' => LANDING_PLAY]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Pobierzcie Ja&nbsp;i&nbsp;Ty', escape: false)
        ->assertSee('href="'.LANDING_APP_STORE.'" rel="noopener" data-store="ios"', escape: false)
        ->assertSee('href="'.e(LANDING_PLAY.'&referrer=utm_source%3Dlanding%26utm_medium%3Djaity_get%26utm_campaign%3Dlanding').'" rel="noopener" data-store="android"', escape: false)
        ->assertDontSee('jest już prawie gotowe', escape: false);
});

it('shows only the live store while the other platform is still coming', function () {
    config(['store.ios_url' => '', 'store.android_url' => LANDING_PLAY]);

    $this->get('/')
        ->assertOk()
        ->assertSee('jest już prawie gotowe', escape: false)
        ->assertSee('data-store="android"', escape: false)
        ->assertDontSee('data-store="ios"', escape: false);
});

it('has no placeholder links left in the footer', function () {
    $this->get('/')->assertOk()->assertDontSee('href="#"', escape: false);
});

it('carries nothing left over from the beta signup', function (string $ios, string $android) {
    config(['store.ios_url' => $ios, 'store.android_url' => $android]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toMatch('/beta|tester|premium|kredyt|testflight|docs\.google\.com\/forms|#zapisy/i');
})->with([
    'before launch' => ['', ''],
    'ios only' => [LANDING_APP_STORE, ''],
    'android only' => ['', LANDING_PLAY],
    'both stores' => [LANDING_APP_STORE, LANDING_PLAY],
]);

it('tags the store badges with the landing campaign', function () {
    config([
        'store.ios_url' => LANDING_APP_STORE,
        'store.android_url' => LANDING_PLAY,
        'store.ios_provider_token' => '128463927',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.e(LANDING_APP_STORE.'?pt=128463927&ct=landing&mt=8').'" rel="noopener" data-store="ios"', escape: false)
        ->assertSee('href="'.e(LANDING_PLAY.'&referrer=utm_source%3Dlanding%26utm_medium%3Djaity_get%26utm_campaign%3Dlanding').'" rel="noopener" data-store="android"', escape: false);
});

it('tags the store badges with a valid source passed on by /get', function () {
    config([
        'store.ios_url' => LANDING_APP_STORE,
        'store.android_url' => LANDING_PLAY,
        'store.ios_provider_token' => '128463927',
    ]);

    $this->get('/?s=meta-ads')
        ->assertOk()
        ->assertSee(e('ct=meta-ads&mt=8'), escape: false)
        ->assertSee('utm_source%3Dmeta-ads%26utm_medium%3Djaity_get%26utm_campaign%3Dmeta-ads', escape: false);
});

it('falls back to the landing campaign for an invalid source', function () {
    config([
        'store.ios_url' => LANDING_APP_STORE,
        'store.android_url' => LANDING_PLAY,
        'store.ios_provider_token' => '128463927',
    ]);

    $this->get('/?s=%22%3E%3Cscript%3E')
        ->assertOk()
        ->assertSee(e('ct=landing&mt=8'), escape: false)
        ->assertDontSee('%22%3E%3Cscript', escape: false);
});

it('keeps the canonical and og:url on the bare domain with ?s=', function () {
    $this->get('/?s=meta-ads')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="https://jaity.app/">', escape: false)
        ->assertSee('<meta property="og:url" content="https://jaity.app/">', escape: false);
});

it('does not count landing page visits', function () {
    $this->get('/?s=meta-ads')->assertOk();

    expect(DB::table('qr_visits')->count())->toBe(0);
});
