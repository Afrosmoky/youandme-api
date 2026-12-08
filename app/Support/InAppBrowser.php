<?php

namespace App\Support;

/**
 * The built-in browser of a social app (Instagram, Messenger, TikTok...), as
 * far as the User-Agent tells. A redirect to the store may not reach the store
 * app from in there, so the QR redirect sends these visitors to the landing
 * page, whose store badges do.
 *
 * Signatures come from config (store.in_app_browsers) and are matched
 * case-sensitively: the list holds tokens like "Line/", and a case-insensitive
 * "line" would catch "Linux" in every Android User-Agent.
 */
final readonly class InAppBrowser
{
    public static function matches(?string $userAgent): bool
    {
        if ($userAgent === null || $userAgent === '') {
            return false;
        }

        /** @var list<string> $signatures */
        $signatures = config('store.in_app_browsers', []);

        foreach ($signatures as $signature) {
            if ($signature !== '' && str_contains($userAgent, $signature)) {
                return true;
            }
        }

        return false;
    }
}
