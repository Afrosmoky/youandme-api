<?php

/*
 | What a link to jaity.app looks like when pasted into a chat or a post: the
 | og / twitter tags, and the files they point at.
 */

it('carries the share card tags for launch', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="https://jaity.app/images/og-premiera.jpg">', escape: false)
        ->assertSee('<meta property="og:image:width" content="1200">', escape: false)
        ->assertSee('<meta property="og:image:height" content="630">', escape: false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', escape: false)
        ->assertSee('<meta property="og:url" content="https://jaity.app/">', escape: false);
});

it('points only at files that exist in public', function (string $path) {
    $this->get('/')->assertOk()->assertSee($path, escape: false);

    expect(public_path(ltrim($path, '/')))->toBeFile();
})->with([
    '/images/og-premiera.jpg',
    '/apple-touch-icon.png',
]);

it('shows the official store badges once the listings are set', function () {
    config([
        'store.ios_url' => 'https://apps.apple.com/pl/app/id1234567890',
        'store.android_url' => 'https://play.google.com/store/apps/details?id=com.youandmemobile',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('src="/images/badges/app-store-pl.svg"', escape: false)
        ->assertSee('src="/images/badges/google-play-pl.png"', escape: false);

    expect(public_path('images/badges/app-store-pl.svg'))->toBeFile()
        ->and(public_path('images/badges/google-play-pl.png'))->toBeFile();
});

it('no longer shows the old QR picture', function () {
    $this->get('/')->assertOk()->assertDontSee('/images/qr', escape: false);

    expect(public_path('images/qr'))->not->toBeDirectory();
});

it('keeps developer comments out of the served HTML', function () {
    $this->get('/')->assertOk()->assertDontSee('<!-- TODO', escape: false);
});
