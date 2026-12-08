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

    /*
    | Built-in browsers of social apps, matched case-sensitively anywhere in the
    | User-Agent. A plain https store link often opens the store's web page in
    | there instead of the store app, so /get shows these a page with an
    | "open the store" button (itms-apps:// / intent://) instead of redirecting.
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
