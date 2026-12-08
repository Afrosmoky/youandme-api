<?php

use App\Http\Controllers\QrRedirectController;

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
        ->assertSee('href="'.e(LANDING_PLAY).'" rel="noopener" data-store="android"', escape: false)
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
