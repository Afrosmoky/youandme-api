<?php

/*
 | The landing page's styles and fonts come from this server: the Tailwind
 | build committed in public/build and the woff2 files in public/fonts. Opening
 | the page asks no third party (Google Fonts, the Tailwind CDN) for anything.
 */

it('loads nothing from Google Fonts or the Tailwind CDN', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('fonts.googleapis.com')
        ->and($html)->not->toContain('fonts.gstatic.com')
        ->and($html)->not->toContain('cdn.tailwindcss.com')
        ->and($html)->not->toContain('tailwind.config');
});

it('links the committed build of its stylesheet', function () {
    $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true);
    $css = $manifest['resources/css/landing.css']['file'] ?? null;

    expect($css)->toBeString()
        ->and(public_path('build/'.$css))->toBeFile();

    $this->get('/')->assertOk()->assertSee('href="'.url('build/'.$css).'"', escape: false);
});

it('points every font face and preload at a file in public/fonts', function () {
    $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true);
    $css = (string) file_get_contents(public_path('build/'.$manifest['resources/css/landing.css']['file']));

    preg_match_all('~url\((/fonts/[^)]+\.woff2)\)~', $css, $faces);
    preg_match_all('~<link rel="preload" href="(/fonts/[^"]+)"~', (string) $this->get('/')->getContent(), $preloads);

    expect($faces[1])->toHaveCount(6)
        ->and($preloads[1])->toHaveCount(2)
        ->and(array_diff($preloads[1], $faces[1]))->toBe([]);

    foreach ([...$faces[1], ...$preloads[1]] as $path) {
        expect(public_path(ltrim($path, '/')))->toBeFile();
    }
});

it('ships the font licences with the fonts', function (string $licence) {
    expect(public_path('fonts/'.$licence))->toBeFile();
})->with(['OFL-alegreya.txt', 'OFL-belleza.txt']);
