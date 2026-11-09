<?php

/*
| App store listings that the QR redirect (/get) sends phones to. Each platform
| switches on independently: an empty value means the listing is not live yet,
| and that platform falls back to the download section of the landing page.
| After changing these on a server: php artisan config:cache.
*/

return [

    // e.g. https://apps.apple.com/pl/app/id<APPLE_ID> (pre-order page before launch)
    'ios_url' => env('STORE_URL_IOS', ''),

    // e.g. https://play.google.com/store/apps/details?id=com.youandmemobile
    'android_url' => env('STORE_URL_ANDROID', ''),

];
