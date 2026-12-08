<?php

namespace App\Support;

/**
 * Links that open a store app directly instead of its web page, built from the
 * https listing URLs in config/store.php, so the app id and package live in one
 * place (STORE_URL_*). Used on the page /get shows inside social apps' built-in
 * browsers, where an https store link tends to stay on the web.
 *
 * Both fall back to the https URL itself if it does not have the expected
 * shape: a working web link beats a broken app link.
 */
final readonly class StoreAppLink
{
    /** https://apps.apple.com/pl/app/id123 -> itms-apps://apps.apple.com/app/id123 */
    public static function ios(string $storeUrl): string
    {
        if (preg_match('~/id(\d+)(?:[/?#]|$)~', $storeUrl, $match) !== 1) {
            return $storeUrl;
        }

        return 'itms-apps://apps.apple.com/app/id'.$match[1];
    }

    /**
     * https://play.google.com/store/apps/details?id=pkg -> an Android intent
     * that opens Google Play at the listing, or the https listing in the
     * browser if Play is not there.
     */
    public static function android(string $storeUrl): string
    {
        $query = parse_url($storeUrl, PHP_URL_QUERY);
        parse_str(is_string($query) ? $query : '', $params);
        $package = $params['id'] ?? null;

        if (! is_string($package) || preg_match('/\A[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z0-9_]+)+\z/', $package) !== 1) {
            return $storeUrl;
        }

        return 'intent://details?id='.$package
            .'#Intent;scheme=market;package=com.android.vending;S.browser_fallback_url='
            .rawurlencode($storeUrl).';end';
    }
}
