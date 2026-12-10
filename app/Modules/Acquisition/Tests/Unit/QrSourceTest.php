<?php

use App\Modules\Acquisition\Support\QrSource;

it('normalizes the QR source parameter', function (mixed $raw, string $expected) {
    expect(QrSource::normalize($raw))->toBe($expected);
})->with([
    'plain' => ['naklejka', 'naklejka'],
    'with digits and dashes' => ['naklejka-rzeszow-1', 'naklejka-rzeszow-1'],
    'one character' => ['a', 'a'],
    'exactly 40 characters' => [str_repeat('a', 40), str_repeat('a', 40)],
    'missing' => [null, 'brak'],
    'empty' => ['', 'brak'],
    '41 characters' => [str_repeat('a', 41), 'nieznane'],
    'upper case' => ['Naklejka', 'nieznane'],
    'space' => ['ig bio', 'nieznane'],
    'underscore' => ['ig_bio', 'nieznane'],
    'polish letter' => ['ulotka-łódź', 'nieznane'],
    'trailing newline' => ["naklejka\n", 'nieznane'],
    'array (s[]=x)' => [['x'], 'nieznane'],
]);

it('turns the QR source into a store campaign name', function (mixed $raw, string $expected) {
    expect(QrSource::campaign($raw))->toBe($expected);
})->with([
    'plain' => ['meta-ads', 'meta-ads'],
    'exactly 40 characters' => [str_repeat('a', 40), str_repeat('a', 40)],
    'missing' => [null, 'direct'],
    'empty' => ['', 'direct'],
    '41 characters' => [str_repeat('a', 41), 'direct'],
    'upper case' => ['Meta-Ads', 'direct'],
    'ampersand injection' => ['x&ct=y', 'direct'],
    'array (s[]=x)' => [['x'], 'direct'],
]);

it('uses the given fallback for a missing or invalid campaign', function () {
    expect(QrSource::campaign(null, 'landing'))->toBe('landing')
        ->and(QrSource::campaign('Zle', 'landing'))->toBe('landing')
        ->and(QrSource::campaign('ig-bio', 'landing'))->toBe('ig-bio');
});
