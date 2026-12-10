<?php

namespace App\Modules\Acquisition\Support;

/**
 * A store listing URL tagged with where the visitor came from, so the store
 * consoles can show installs per campaign. Used by the QR redirect (/get) and
 * by the landing page's store badges.
 *
 * Google Play reads the `referrer` parameter (one URL-encoded UTM string) into
 * its acquisition reports. The App Store reads `pt` (provider token) and `ct`
 * (campaign); without a provider token a campaign means nothing there, so the
 * URL is left untouched. `mt=8` follows Apple's own campaign link format.
 *
 * The campaign is expected already validated (QrSource::campaign).
 */
final readonly class StoreLink
{
    public const string ANDROID_MEDIUM = 'jaity_get';

    /** Campaign of the landing page's store badges when no valid ?s= came. */
    public const string LANDING_CAMPAIGN = 'landing';

    public static function android(string $url, string $campaign): string
    {
        $referrer = http_build_query([
            'utm_source' => $campaign,
            'utm_medium' => self::ANDROID_MEDIUM,
            'utm_campaign' => $campaign,
        ]);

        return self::append($url, 'referrer='.rawurlencode($referrer));
    }

    public static function ios(string $url, string $providerToken, string $campaign): string
    {
        if ($providerToken === '') {
            return $url;
        }

        return self::append($url, http_build_query([
            'pt' => $providerToken,
            'ct' => $campaign,
            'mt' => '8',
        ]));
    }

    private static function append(string $url, string $query): string
    {
        return $url.(str_contains($url, '?') ? '&' : '?').$query;
    }
}
