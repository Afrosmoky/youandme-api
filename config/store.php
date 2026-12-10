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

    // Provider token from App Store Connect (App Analytics > Campaigns), added
    // to App Store links as pt= with the campaign as ct=. Empty = App Store
    // links stay untagged.
    'ios_provider_token' => env('STORE_IOS_PROVIDER_TOKEN', ''),

    /*
    | Built-in browsers of social apps, matched case-sensitively anywhere in the
    | User-Agent. A redirect to the store may not reach the store app from in
    | there, so /get sends these to the landing page (download section), whose
    | store badges do, and counts the visit as in_app.
    | Case matters: "Line/" and not "line", which would match "Linux" in every
    | Android User-Agent.
    */
    'in_app_browsers' => [
        'FBAN',             // Facebook / Messenger, iOS
        'FBAV',             // Facebook / Messenger, both platforms
        'FB_IAB',           // Facebook / Messenger, Android
        'Instagram',
        'Messenger',
        'Line/',            // LINE
        'TikTok',
        'musical_ly',       // TikTok, older builds
        'BytedanceWebview', // TikTok, Android
    ],

];
