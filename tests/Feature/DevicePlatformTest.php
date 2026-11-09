<?php

use App\Support\DevicePlatform;

/*
 | User-Agent → platform, on its own. A pure unit test kept in the app-layer
 | Feature suite, like AnniversaryWindowsTest (the app layer has no Unit suite).
 */

it('reads the platform from the user agent', function (?string $userAgent, DevicePlatform $expected) {
    expect(DevicePlatform::fromUserAgent($userAgent))->toBe($expected);
})->with([
    'iPhone Safari' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', DevicePlatform::Ios],
    'iPhone camera / Instagram in-app' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 345.0.0.0', DevicePlatform::Ios],
    'iPad (mobile site)' => ['Mozilla/5.0 (iPad; CPU OS 16_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.6 Mobile/15E148 Safari/604.1', DevicePlatform::Ios],
    'iPod touch' => ['Mozilla/5.0 (iPod touch; CPU iPhone OS 15_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/15.7 Mobile/15E148 Safari/604.1', DevicePlatform::Ios],
    'Android Chrome' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36', DevicePlatform::Android],
    'Android Samsung Internet' => ['Mozilla/5.0 (Linux; Android 13; SM-S911B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/25.0 Chrome/121.0.0.0 Mobile Safari/537.36', DevicePlatform::Android],
    'Android tablet' => ['Mozilla/5.0 (Linux; Android 13; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', DevicePlatform::Android],
    'Windows Chrome' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', DevicePlatform::Other],
    'Mac Safari (and desktop-mode iPad)' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15', DevicePlatform::Other],
    'Linux Firefox' => ['Mozilla/5.0 (X11; Linux x86_64; rv:132.0) Gecko/20100101 Firefox/132.0', DevicePlatform::Other],
    'curl' => ['curl/8.7.1', DevicePlatform::Other],
    'empty' => ['', DevicePlatform::Other],
    'missing' => [null, DevicePlatform::Other],
]);
