<?php

use App\Modules\Acquisition\Support\StoreLink;

it('adds a URL-encoded UTM referrer to a Google Play URL', function () {
    expect(StoreLink::android('https://play.google.com/store/apps/details?id=com.youandmemobile', 'meta-ads'))
        ->toBe('https://play.google.com/store/apps/details?id=com.youandmemobile&referrer=utm_source%3Dmeta-ads%26utm_medium%3Djaity_get%26utm_campaign%3Dmeta-ads');
});

it('decodes the Play referrer back into the UTM parameters', function () {
    $url = StoreLink::android('https://play.google.com/store/apps/details?id=com.youandmemobile', 'ulotka');

    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    parse_str($query['referrer'], $utm);

    expect($query['id'])->toBe('com.youandmemobile')
        ->and($utm)->toBe(['utm_source' => 'ulotka', 'utm_medium' => 'jaity_get', 'utm_campaign' => 'ulotka']);
});

it('starts the query string when the URL has none', function () {
    expect(StoreLink::android('https://play.google.com/store/apps', 'direct'))
        ->toStartWith('https://play.google.com/store/apps?referrer=utm_source%3Ddirect');
    expect(StoreLink::ios('https://apps.apple.com/pl/app/id1', '123456', 'direct'))
        ->toBe('https://apps.apple.com/pl/app/id1?pt=123456&ct=direct&mt=8');
});

it('adds the provider token, campaign and mt=8 to an App Store URL', function () {
    expect(StoreLink::ios('https://apps.apple.com/pl/app/id1?l=pl', '123456', 'meta-ads'))
        ->toBe('https://apps.apple.com/pl/app/id1?l=pl&pt=123456&ct=meta-ads&mt=8');
});

it('leaves an App Store URL untouched without a provider token', function () {
    expect(StoreLink::ios('https://apps.apple.com/pl/app/id1', '', 'meta-ads'))
        ->toBe('https://apps.apple.com/pl/app/id1');
});
