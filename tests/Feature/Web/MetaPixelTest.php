<?php

/*
 | Meta Pixel on the landing page. The ID comes from META_PIXEL_ID; unset means
 | no banner and nothing from Meta. Set, the page carries the consent banner
 | and its script, but never fbevents.js itself: that is injected by the
 | script only after the visitor accepts.
 */

it('renders the banner without loading fbevents.js before consent', function () {
    config(['services.meta.pixel_id' => '1234567890']);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('fbevents.js')
        ->and($html)->not->toContain('connect.facebook.net')
        ->and($html)->not->toContain('<noscript')
        ->and($html)->toContain('id="consent-banner"')
        ->and($html)->toContain('data-pixel-id="1234567890"')
        ->and($html)->toContain('data-consent="accept"')
        ->and($html)->toContain('data-consent="reject"')
        ->and($html)->toContain('Ustawienia cookies');
});

it('starts the banner hidden, for the script to show', function () {
    config(['services.meta.pixel_id' => '1234567890']);

    $this->get('/')->assertSee('id="consent-banner" data-pixel-id="1234567890" hidden', escape: false);
});

it('links the built consent script when the pixel is set', function () {
    config(['services.meta.pixel_id' => '1234567890']);

    $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true);
    $js = $manifest['resources/js/consent.js']['file'] ?? null;

    expect($js)->toBeString()
        ->and(public_path('build/'.$js))->toBeFile();

    $this->get('/')->assertSee(url('build/'.$js), escape: false);
});

it('carries no banner, consent script or Meta trace when the pixel is unset', function (?string $id) {
    config(['services.meta.pixel_id' => $id]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('consent-banner')
        ->and($html)->not->toContain('consent-')
        ->and($html)->not->toContain('data-pixel-id')
        ->and($html)->not->toContain('Ustawienia cookies')
        ->and($html)->not->toContain('fbevents.js')
        ->and($html)->not->toContain('facebook');
})->with([
    'null' => [null],
    'empty' => [''],
    'not numeric' => ['12"><script>alert(1)</script>'],
]);

it('keeps the store badges as plain links that the script listens on', function () {
    config([
        'services.meta.pixel_id' => '1234567890',
        'store.ios_url' => 'https://apps.apple.com/app/id1',
        'store.android_url' => 'https://play.google.com/store/apps/details?id=x',
    ]);

    $this->get('/')
        ->assertSee('href="https://apps.apple.com/app/id1" rel="noopener" data-store="ios"', escape: false)
        ->assertSee('data-store="android"', escape: false);
});

it('describes the pixel and how to withdraw consent in the privacy policy', function () {
    $this->get('/privacy')
        ->assertOk()
        ->assertSee('Meta Platforms Ireland Ltd.')
        ->assertSee('art. 6 ust. 1 lit. a RODO')
        ->assertSee('Ustawienia cookies')
        ->assertDontSee('Nie sprzedajemy Waszych danych i nie udostępniamy ich w celach reklamowych.');
});
